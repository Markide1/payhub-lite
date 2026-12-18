<?php

declare(strict_types=1);

namespace App\Http\Api;

use App\Models\Payment;

/** The only place that decides what a payment looks like to a merchant. */
final class PaymentPresenter
{
    /** @return array<string, mixed> */
    public static function toArray(Payment $p): array
    {
        return [
            'id' => $p->public_id,
            'status' => $p->status->value,
            'amount' => $p->amount_minor,
            'currency' => $p->currency,
            'merchant_reference' => $p->merchant_reference,
            'description' => $p->description,
            'connection' => $p->connection->public_id,
            'pay_url' => url('/pay/'.$p->public_id),
            'expires_at' => $p->expires_at->utc()->toIso8601ZuluString(),
            'succeeded_at' => $p->succeeded_at?->utc()->toIso8601ZuluString(),
            'created_at' => $p->created_at?->utc()->toIso8601ZuluString(),
            'metadata' => $p->metadata ?? (object) [],
        ];
    }
}
