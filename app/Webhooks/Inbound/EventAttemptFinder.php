<?php

declare(strict_types=1);

namespace App\Webhooks\Inbound;

use App\Models\PaymentAttempt;
use App\Models\ProviderEvent;

/** Works out which attempt a stored provider event is about, or null when it is not about one of ours. */
final class EventAttemptFinder
{
    public function find(ProviderEvent $event): ?PaymentAttempt
    {
        return match ($event->provider) {
            'paystack' => $this->paystack($event),
            'daraja_stk' => $this->daraja($event),
            default => null,
        };
    }

    private function paystack(ProviderEvent $event): ?PaymentAttempt
    {
        $payload = json_decode($event->raw_body, true);
        $reference = is_array($payload) && is_array($payload['data'] ?? null) ? ($payload['data']['reference'] ?? null) : null;
        if (! is_string($reference) || ($payload['event'] ?? null) !== 'charge.success') {
            return null;
        }

        return PaymentAttempt::query()->where('provider_connection_id', $event->provider_connection_id)->where('provider_reference', $reference)->first();
    }

    private function daraja(ProviderEvent $event): ?PaymentAttempt
    {
        $publicId = $event->headers['attempt'] ?? null;

        return is_string($publicId)
            ? PaymentAttempt::query()->where('provider_connection_id', $event->provider_connection_id)->where('public_id', $publicId)->first()
            : null;
    }
}
