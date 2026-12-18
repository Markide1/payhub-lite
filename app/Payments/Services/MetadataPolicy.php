<?php

declare(strict_types=1);

namespace App\Payments\Services;

final class MetadataPolicy
{
    public const MAX_KEYS = 20;

    public const MAX_BYTES = 2048;

    /**
     * @param  array<mixed>  $metadata
     * @return list<string> human readable problems, empty when valid
     */
    public static function problems(array $metadata): array
    {
        $problems = [];
        if (count($metadata) > self::MAX_KEYS) {
            $problems[] = 'At most '.self::MAX_KEYS.' keys are allowed.';
        }
        foreach ($metadata as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[A-Za-z0-9_.-]{1,40}$/', $key)) {
                $problems[] = 'Keys must be 1 to 40 characters of letters, digits, underscore, dot or dash.';
                break;
            }
            if (! is_string($value)) {
                $problems[] = 'All metadata values must be strings.';
                break;
            }
        }
        if (strlen((string) json_encode($metadata)) > self::MAX_BYTES) {
            $problems[] = 'Metadata may not exceed '.self::MAX_BYTES.' bytes.';
        }

        return $problems;
    }
}
