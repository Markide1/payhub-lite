<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

/**
 * Converts between Payhub minor units (KES cents) and Paystack's amount field.
 * The factor lives in config('payhub.paystack.amount_factor'), default 1. Confirm it in the spike:
 * if a KES 1,500.00 test payment shows as 15.00 on Paystack, the factor is wrong.
 */
final class PaystackAmount
{
    public static function toProvider(int $minor, int $factor = 1): int
    {
        return $minor * $factor;
    }

    /** Returns null for anything that is not a whole multiple of the factor, so mismatches stay visible. */
    public static function fromProvider(mixed $amount, int $factor = 1): ?int
    {
        if (! is_int($amount) && ! (is_string($amount) && ctype_digit($amount))) {
            return null;
        }
        $amount = (int) $amount;

        return $amount % $factor === 0 ? intdiv($amount, $factor) : null;
    }
}
