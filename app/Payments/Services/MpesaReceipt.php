<?php

declare(strict_types=1);

namespace App\Payments\Services;

final class MpesaReceipt
{
    /** M-PESA receipt codes are ten letters and digits, such as QWE1RTY2UI. */
    public static function normalize(string $raw): ?string
    {
        $code = strtoupper(trim($raw));

        return preg_match('/^[A-Z0-9]{10}$/', $code) === 1 ? $code : null;
    }
}
