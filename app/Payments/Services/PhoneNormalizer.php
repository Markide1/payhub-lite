<?php

declare(strict_types=1);

namespace App\Payments\Services;

final class PhoneNormalizer
{
    /** Returns 2547XXXXXXXX or 2541XXXXXXXX, or null when the input is not a Kenyan mobile number. */
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', $raw) ?? '';
        $digits = ltrim($digits, '+');
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if ($digits === '' || ! ctype_digit($digits)) {
            return null;
        }
        foreach (['/^0([71]\d{8})$/', '/^([71]\d{8})$/', '/^254([71]\d{8})$/'] as $pattern) {
            if (preg_match($pattern, $digits, $m)) {
                return '254'.$m[1];
            }
        }

        return null;
    }

    public static function mask(string $normalized): string
    {
        return substr($normalized, 0, 4).str_repeat('*', max(0, strlen($normalized) - 7)).substr($normalized, -3);
    }
}
