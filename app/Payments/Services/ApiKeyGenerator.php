<?php

declare(strict_types=1);

namespace App\Payments\Services;

use App\Payments\Enums\Mode;

final class ApiKeyGenerator
{
    /** @return array{key: string, prefix: string, hash: string} The plain key is shown once, never stored. */
    public static function generate(Mode $mode): array
    {
        $key = 'phk_'.$mode->value.'_'.bin2hex(random_bytes(20));

        return ['key' => $key, 'prefix' => substr($key, 0, 13), 'hash' => self::hash($key)];
    }

    public static function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    /** @return array{mode: Mode, prefix: string}|null */
    public static function parse(string $key): ?array
    {
        if (! preg_match('/^phk_(test|live)_[0-9a-f]{40}$/', $key, $m)) {
            return null;
        }

        return ['mode' => Mode::from($m[1]), 'prefix' => substr($key, 0, 13)];
    }
}
