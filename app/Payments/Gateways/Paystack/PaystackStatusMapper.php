<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

use App\Payments\Data\GatewayResult;
use App\Payments\Enums\AttemptStatus;

/** Turns the "data" object of a Paystack verify response into a GatewayResult. Pure, no HTTP. */
final class PaystackStatusMapper
{
    /** @param array<string, mixed> $data */
    public static function fromVerify(array $data, int $factor = 1): GatewayResult
    {
        $status = strtolower((string) ($data['status'] ?? ''));
        $raw = array_filter([
            'paystack_status' => $status,
            'paystack_id' => isset($data['id']) ? (string) $data['id'] : null,
            'channel' => $data['channel'] ?? null,
            'gateway_response' => $data['gateway_response'] ?? null,
        ], fn ($v) => $v !== null);
        $reference = isset($data['reference']) ? (string) $data['reference'] : null;

        return match ($status) {
            'success' => new GatewayResult(
                AttemptStatus::Succeeded,
                PaystackAmount::fromProvider($data['amount'] ?? null, $factor),
                strtoupper((string) ($data['currency'] ?? '')),
                $reference,
                null,
                $raw,
            ),
            'failed' => new GatewayResult(AttemptStatus::Failed, providerReference: $reference, raw: $raw),
            // "abandoned" is what a freshly initialised, unpaid checkout reports. It is not a failure.
            'abandoned', 'ongoing', 'pending', 'queued' => new GatewayResult(AttemptStatus::PendingPayer, providerReference: $reference, raw: $raw),
            'reversed' => GatewayResult::review('provider_reversed', $raw),
            // Never conclude from a status we do not know. Keep polling and keep the evidence.
            default => new GatewayResult(AttemptStatus::PendingPayer, providerReference: $reference, raw: $raw + ['unmapped_status' => $status]),
        };
    }
}
