<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Models\ProviderConnection;
use App\Models\ProviderEvent;
use App\Payments\Enums\Provider;
use App\Payments\Gateways\Paystack\PaystackEventKey;
use App\Payments\Gateways\Paystack\PaystackSignature;
use App\Webhooks\Inbound\ProcessProviderEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Store first, answer fast, process later. Never act on the body here. */
final class PaystackHookController
{
    public function __invoke(Request $request, string $connectionId): Response
    {
        $connection = ProviderConnection::query()->where('public_id', $connectionId)->where('provider', Provider::Paystack->value)->first();
        if ($connection === null) {
            return response('', 404);
        }
        $raw = $request->getContent();
        if (strlen($raw) > 1_000_000) {
            return response('', 413);
        }
        $valid = $this->signatureValid($request, $connection, $raw);
        $payload = json_decode($raw, true);
        $payload = is_array($payload) ? $payload : null;

        // Forged events get a random key, so they can never block a genuine event with the same content.
        $key = $valid ? PaystackEventKey::from($payload, $raw) : hash('sha256', 'invalid:'.Str::uuid());
        try {
            $event = ProviderEvent::create([
                'provider_connection_id' => $connection->id, 'provider' => 'paystack',
                'event_type' => mb_substr(is_string($payload['event'] ?? null) ? $payload['event'] : 'unknown', 0, 80),
                'dedupe_key' => $key, 'signature_valid' => $valid, 'raw_body' => $raw,
                'headers' => ['ip' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 120)],
                'status' => $valid ? 'received' : 'ignored', 'received_at' => now(),
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return response('', 200);   // already stored: acknowledge so the provider stops retrying
            }
            throw $e;
        }
        if (! $valid) {
            return response('', 401);
        }
        ProcessProviderEvent::dispatch($event->id);

        return response('', 200);
    }

    private function signatureValid(Request $request, ProviderConnection $connection, string $raw): bool
    {
        $credentials = $connection->credentials ?? [];
        $legacy = PaystackSignature::verifyLegacy($raw, $request->header('X-Paystack-Signature'), (string) ($credentials['secret_key'] ?? ''));
        $timestamped = PaystackSignature::verifyTimestamped(
            $raw, $request->header('Paystack-Signature'), (string) ($credentials['webhook_signing_secret'] ?? ''), time(),
        );

        return $legacy || $timestamped;
    }
}
