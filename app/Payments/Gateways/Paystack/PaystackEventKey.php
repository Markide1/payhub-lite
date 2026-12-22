<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

/** Deduplication key for the inbox. Paystack events carry no event id we can rely on [to confirm in the spike]. */
final class PaystackEventKey
{
    /** @param array<string, mixed>|null $payload */
    public static function from(?array $payload, string $rawBody): string
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $event = $payload['event'] ?? null;
        $reference = $data['reference'] ?? null;
        $status = $data['status'] ?? null;
        if (is_string($event) && is_string($reference) && $reference !== '' && is_string($status)) {
            $id = isset($data['id']) && is_scalar($data['id']) ? (string) $data['id'] : '';

            return hash('sha256', "paystack|{$event}|{$reference}|{$status}|{$id}");
        }

        return hash('sha256', $rawBody);
    }
}
