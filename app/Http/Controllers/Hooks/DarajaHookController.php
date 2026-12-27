<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Models\PaymentAttempt;
use App\Models\ProviderConnection;
use App\Models\ProviderEvent;
use App\Payments\Enums\Provider;
use App\Payments\Gateways\Daraja\DarajaCallback;
use App\Payments\Services\PhoneNormalizer;
use App\Webhooks\Inbound\ProcessProviderEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Daraja does not sign its callbacks. Trust comes from the secret per-attempt token in the URL (and, if configured,
 * the sender's IP), and from asking Daraja again before anything changes. Always answers "accepted".
 */
final class DarajaHookController
{
    public function __invoke(Request $request, string $connectionId, string $token): JsonResponse
    {
        $ack = response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        $connection = ProviderConnection::query()->where('public_id', $connectionId)->where('provider', Provider::DarajaStk->value)->first();
        $attempt = $connection === null ? null : PaymentAttempt::query()
            ->where('provider_connection_id', $connection->id)->where('callback_token', $token)->first();
        $raw = $request->getContent();
        if ($connection === null || $attempt === null || strlen($raw) > 1_000_000) {
            Log::info('Daraja callback for an unknown connection or attempt', ['ip' => $request->ip()]);

            return $ack;
        }
        $payload = json_decode($raw, true);
        $callback = is_array($payload) ? DarajaCallback::parse($payload) : null;
        $ips = (array) config('payhub.daraja.callback_ips');
        $valid = $callback !== null && ($ips === [] || in_array($request->ip(), $ips, true));
        $key = $valid && $callback !== null
            ? hash('sha256', 'daraja|'.$callback['checkout_request_id'].'|'.$callback['result_code'])
            : hash('sha256', 'invalid:'.Str::uuid());
        try {
            $event = ProviderEvent::create([
                'provider_connection_id' => $connection->id, 'provider' => 'daraja_stk', 'event_type' => 'stk_callback',
                'dedupe_key' => $key, 'signature_valid' => $valid, 'raw_body' => $this->redact($payload, $raw),
                'headers' => ['ip' => $request->ip(), 'attempt' => $attempt->public_id],
                'status' => $valid ? 'received' : 'ignored', 'received_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return $ack;   // the same callback again
        }
        if ($valid) {
            ProcessProviderEvent::dispatch($event->id);
        }

        return $ack;
    }

    /**
     * Full phone numbers are personal data. Keep only the masked form in the stored copy.
     * The body is edited as data, not as text, so it stays valid JSON.
     */
    private function redact(mixed $payload, string $raw): string
    {
        if (! is_array($payload)) {
            return mb_substr($raw, 0, 2000);
        }
        $items = $payload['Body']['stkCallback']['CallbackMetadata']['Item'] ?? null;
        if (is_array($items)) {
            foreach ($items as $i => $item) {
                if (is_array($item) && ($item['Name'] ?? null) === 'PhoneNumber') {
                    $phone = PhoneNormalizer::normalize((string) ($item['Value'] ?? ''));
                    $payload['Body']['stkCallback']['CallbackMetadata']['Item'][$i]['Value'] = $phone === null ? '***' : PhoneNormalizer::mask($phone);
                }
            }
        }

        return (string) json_encode($payload, JSON_UNESCAPED_SLASHES);
    }
}
