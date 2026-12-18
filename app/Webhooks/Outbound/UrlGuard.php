<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use Closure;

/** SSRF protection for merchant webhook URLs. Resolve, check every address, then pin the connection to one. */
final class UrlGuard
{
    private const BLOCKED = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
        '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15',
        '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
    ];

    /** @var Closure(string): (list<string>|false) */
    private Closure $resolver;

    /** @param Closure(string): (list<string>|false)|null $resolver */
    public function __construct(?Closure $resolver = null)
    {
        $this->resolver = $resolver ?? fn (string $host) => gethostbynamel($host);
    }

    /** @return array{host: string, port: int, ip: string} */
    public function assertSafe(string $url): array
    {
        $p = parse_url($url);
        if ($p === false || ($p['scheme'] ?? '') !== 'https' || ! isset($p['host'])) {
            throw new UnsafeUrl('Only https URLs are allowed.');
        }
        if (isset($p['user']) || isset($p['pass'])) {
            throw new UnsafeUrl('Credentials in the URL are not allowed.');
        }
        $port = $p['port'] ?? 443;
        if (! in_array($port, [443, 8443], true)) {
            throw new UnsafeUrl('Only ports 443 and 8443 are allowed.');
        }
        $host = strtolower($p['host']);
        if (filter_var($host, FILTER_VALIDATE_IP) !== false || $host === 'localhost') {
            throw new UnsafeUrl('IP addresses and localhost are not allowed.');
        }
        $ips = ($this->resolver)($host);
        if (! is_array($ips) || $ips === []) {
            throw new UnsafeUrl('The host did not resolve.');
        }
        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                throw new UnsafeUrl('The host resolves to a non-public address.');
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    public static function isPublicIp(string $ip): bool
    {
        $long = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false ? ip2long($ip) : false;
        if ($long === false) {
            return false;
        }
        foreach (self::BLOCKED as $cidr) {
            [$net, $bits] = explode('/', $cidr);
            $mask = $bits === '0' ? 0 : (-1 << (32 - (int) $bits)) & 0xFFFFFFFF;
            if (($long & $mask) === (ip2long($net) & $mask)) {
                return false;
            }
        }

        return true;
    }
}
