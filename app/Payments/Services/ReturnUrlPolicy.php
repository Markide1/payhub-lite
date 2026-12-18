<?php

declare(strict_types=1);

namespace App\Payments\Services;

final class ReturnUrlPolicy
{
    /**
     * HTTPS only, no credentials in the URL, host must be on the merchant's allowlist (exact match).
     *
     * @param  list<string>|null  $allowedHosts
     */
    public static function allows(string $url, ?array $allowedHosts): bool
    {
        $parts = parse_url($url);
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $allowed = array_map('strtolower', $allowedHosts ?? []);

        return in_array(strtolower($parts['host']), $allowed, true);
    }
}
