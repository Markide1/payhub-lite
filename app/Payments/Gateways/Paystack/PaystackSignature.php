<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

/**
 * Paystack webhook signature checks. Pure functions, no framework code.
 *
 * Legacy scheme [verified in docs]: X-Paystack-Signature = HMAC-SHA512(raw body, secret key).
 * Timestamped scheme: the v2 docs describe a timestamp, signing secrets and a 300 second tolerance.
 * The exact header syntax below (t=<unix>,v1=<hex>) is an ASSUMPTION to be confirmed in milestone M1.
 * Until confirmed, treat verifyTimestamped() as unverified and rely on verifyLegacy() plus provider verify.
 */
final class PaystackSignature
{
    public static function verifyLegacy(string $rawBody, ?string $header, string $secretKey): bool
    {
        if ($header === null || $header === '' || $secretKey === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $rawBody, $secretKey), strtolower(trim($header)));
    }

    public static function verifyTimestamped(
        string $rawBody,
        ?string $header,
        string $signingSecret,
        int $now,
        int $tolerance = 300,
    ): bool {
        if ($header === null || $signingSecret === '') {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $piece) {
            [$k, $v] = array_pad(explode('=', trim($piece), 2), 2, '');
            $parts[$k][] = $v;
        }
        $timestamp = (int) ($parts['t'][0] ?? 0);
        if ($timestamp <= 0 || abs($now - $timestamp) > $tolerance) {
            return false;
        }
        $expected = hash_hmac('sha512', $timestamp.'.'.$rawBody, $signingSecret);
        foreach ($parts['v1'] ?? [] as $candidate) {
            if (hash_equals($expected, strtolower($candidate))) {
                return true;
            }
        }

        return false;
    }
}
