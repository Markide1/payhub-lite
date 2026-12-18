<?php

use App\Webhooks\Outbound\UnsafeUrl;
use App\Webhooks\Outbound\UrlGuard;

function guardResolving(array $ips): UrlGuard
{
    return new UrlGuard(fn (string $host) => $ips);
}

it('accepts a public https host and pins the first address', function () {
    $pin = guardResolving(['93.184.216.34'])->assertSafe('https://hooks.example.com/payhub');
    expect($pin)->toBe(['host' => 'hooks.example.com', 'port' => 443, 'ip' => '93.184.216.34']);
});

it('allows port 8443 but no other custom port', function () {
    expect(guardResolving(['93.184.216.34'])->assertSafe('https://h.example.com:8443/x')['port'])->toBe(8443);
    expect(fn () => guardResolving(['93.184.216.34'])->assertSafe('https://h.example.com:8080/x'))->toThrow(UnsafeUrl::class);
});

it('rejects the wrong scheme, credentials, IP literals and localhost', function () {
    $g = guardResolving(['93.184.216.34']);
    foreach (['http://h.example.com/x', 'ftp://h.example.com/x', 'https://user:pw@h.example.com/x',
        'https://93.184.216.34/x', 'https://localhost/x', 'not a url', 'https:///x'] as $bad) {
        expect(fn () => $g->assertSafe($bad))->toThrow(UnsafeUrl::class);
    }
});

it('rejects hosts that resolve to private, loopback, link-local or metadata addresses', function () {
    foreach (['127.0.0.1', '10.1.2.3', '172.16.0.9', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '224.0.0.1', '255.255.255.255'] as $ip) {
        expect(fn () => guardResolving([$ip])->assertSafe('https://h.example.com/x'))->toThrow(UnsafeUrl::class);
    }
});

it('rejects a host when any one of its addresses is private (DNS rebinding trick)', function () {
    expect(fn () => guardResolving(['93.184.216.34', '10.0.0.5'])->assertSafe('https://h.example.com/x'))->toThrow(UnsafeUrl::class);
});

it('rejects hosts that do not resolve', function () {
    expect(fn () => (new UrlGuard(fn () => false))->assertSafe('https://h.example.com/x'))->toThrow(UnsafeUrl::class);
    expect(fn () => guardResolving([])->assertSafe('https://h.example.com/x'))->toThrow(UnsafeUrl::class);
});

it('classifies addresses correctly', function () {
    expect(UrlGuard::isPublicIp('8.8.8.8'))->toBeTrue();
    expect(UrlGuard::isPublicIp('172.32.0.1'))->toBeTrue();
    expect(UrlGuard::isPublicIp('172.31.255.255'))->toBeFalse();
    expect(UrlGuard::isPublicIp('::1'))->toBeFalse();
    expect(UrlGuard::isPublicIp('nonsense'))->toBeFalse();
});
