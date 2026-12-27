<?php

declare(strict_types=1);

namespace App\Webhooks\Inbound;

use App\Models\PaymentAttempt;
use App\Models\ProviderEvent;
use App\Payments\Gateways\Daraja\DarajaCallback;
use App\Payments\Services\PhoneNormalizer;

/** Keeps what the callback said (amount, receipt) on the attempt, so the later STK Query check can use it. */
final class DarajaCallbackRecorder
{
    public function record(PaymentAttempt $attempt, ProviderEvent $event): void
    {
        $payload = json_decode($event->raw_body, true);
        $callback = is_array($payload) ? DarajaCallback::parse($payload) : null;
        if ($callback === null || $attempt->status->isTerminal()) {
            return;
        }
        $attempt->update([
            // The prompt reference may be unknown if the push answer was lost. The callback supplies it.
            'provider_reference' => $attempt->provider_reference ?? $callback['checkout_request_id'],
            'raw_response' => array_merge($attempt->raw_response ?? [], ['callback' => [
                'result_code' => $callback['result_code'], 'result_desc' => mb_substr($callback['result_desc'], 0, 160),
                'amount_minor' => $callback['amount_minor'], 'receipt' => $callback['receipt'],
                'phone_masked' => $this->masked($callback['phone']),
            ]]),
        ]);
    }

    /** The stored callback already carries a masked number. A full one is masked here as a second line of defence. */
    private function masked(?string $phone): ?string
    {
        if ($phone === null || str_contains($phone, '*')) {
            return $phone;
        }
        $normalized = PhoneNormalizer::normalize($phone);

        return $normalized === null ? null : PhoneNormalizer::mask($normalized);
    }
}
