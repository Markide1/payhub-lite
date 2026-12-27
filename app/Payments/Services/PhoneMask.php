<?php

declare(strict_types=1);

namespace App\Payments\Services;

/** Statements show payer numbers partly hidden, such as 2547*****678. This compares one with a full number. */
final class PhoneMask
{
    public static function matches(string $masked, string $normalizedPhone): bool
    {
        $masked = strtoupper(str_replace([' ', '-'], '', $masked));
        $masked = str_replace('X', '*', $masked);
        if (preg_match('/^0([17][\d*]{8})$/', $masked, $m)) {
            $masked = '254'.$m[1];
        }
        if (strlen($masked) !== 12 || strlen($normalizedPhone) !== 12 || ! str_contains($masked, '*')) {
            return false;
        }
        for ($i = 0; $i < 12; $i++) {
            if ($masked[$i] !== '*' && $masked[$i] !== $normalizedPhone[$i]) {
                return false;
            }
        }

        return true;
    }
}
