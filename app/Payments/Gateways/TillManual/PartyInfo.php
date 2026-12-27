<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

use App\Payments\Services\PhoneNormalizer;

/** Reads the "other party" cell of a statement row: a full or masked phone number and a name. */
final class PartyInfo
{
    /** @return array{0: ?string, 1: ?string} full normalised phone, masked phone */
    public static function phones(string $party): array
    {
        if (preg_match('/\b((?:254|0)[17]\d{8})\b/', $party, $m)) {
            return [PhoneNormalizer::normalize($m[1]), null];
        }
        if (preg_match('/\b((?:254|0)[17][\d*xX]{6,9})\b/', $party, $m) && preg_match('/[*xX]/', $m[1])) {
            return [null, strtoupper(str_replace('x', '*', $m[1]))];
        }

        return [null, null];
    }

    public static function name(string $party): ?string
    {
        $name = trim((string) preg_replace('/^[\d*xX\s]+[-:]?\s*/', '', $party));

        return $name === '' ? null : mb_substr($name, 0, 80);
    }

    public static function redact(string $party): string
    {
        return preg_replace_callback('/\b(?:254|0)[17]\d{8}\b/', function (array $m): string {
            $phone = PhoneNormalizer::normalize($m[0]);

            return $phone === null ? $m[0] : PhoneNormalizer::mask($phone);
        }, $party) ?? $party;
    }
}
