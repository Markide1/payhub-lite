<?php

declare(strict_types=1);

namespace App\Payments\Services;

use InvalidArgumentException;

/** Keyed hash so phone numbers can be matched without being stored in a searchable form. */
final class PhoneHasher
{
    public function __construct(private readonly string $key)
    {
        if (strlen($key) < 32) {
            throw new InvalidArgumentException('PAYHUB_PHONE_HASH_KEY must be at least 32 characters.');
        }
    }

    public function hash(string $normalizedPhone): string
    {
        return hash_hmac('sha256', $normalizedPhone, $this->key);
    }
}
