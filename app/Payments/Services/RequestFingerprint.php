<?php

declare(strict_types=1);

namespace App\Payments\Services;

/** Stable hash of a request body, so the same Idempotency-Key can be checked against what was sent. */
final class RequestFingerprint
{
    /** @param array<string, mixed> $data */
    public static function of(array $data): string
    {
        return hash('sha256', json_encode(self::normalise($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** Sort object keys, keep list order, drop nulls and empty arrays so "absent" equals "null". */
    private static function normalise(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $isList = array_is_list($value);
        $out = [];
        foreach ($value as $k => $v) {
            $v = self::normalise($v);
            if ($v === null || $v === []) {
                continue;
            }
            $isList ? $out[] = $v : $out[$k] = $v;
        }
        if (! $isList) {
            ksort($out);
        }

        return $out;
    }
}
