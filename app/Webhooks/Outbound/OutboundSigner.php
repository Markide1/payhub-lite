<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

/** Payhub-Signature: t=<unix>,v1=HMAC-SHA256(secret, t.body). See docs/07. */
final class OutboundSigner
{
    public static function sign(string $secret, string $body, int $timestamp): string
    {
        return "t={$timestamp},v1=".hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public static function verify(string $secret, string $body, string $header, int $now, int $tolerance = 300): bool
    {
        if (! preg_match('/^t=(\d+),v1=([0-9a-f]{64})$/', $header, $m)) {
            return false;
        }
        if (abs($now - (int) $m[1]) > $tolerance) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $m[1].'.'.$body, $secret), $m[2]);
    }
}
