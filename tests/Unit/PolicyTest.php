<?php

use App\Payments\Services\MetadataPolicy;
use App\Payments\Services\ReturnUrlPolicy;

it('allows only https return URLs on an allowlisted host', function () {
    $hosts = ['shop.example.com'];
    expect(ReturnUrlPolicy::allows('https://shop.example.com/thanks?o=1', $hosts))->toBeTrue();
    expect(ReturnUrlPolicy::allows('https://SHOP.example.com/thanks', $hosts))->toBeTrue();
    foreach (['http://shop.example.com/x', 'https://evil.example.com/x', 'https://shop.example.com.evil.com/x',
        'https://u:p@shop.example.com/x', 'javascript:alert(1)', '//shop.example.com/x', 'shop.example.com'] as $bad) {
        expect(ReturnUrlPolicy::allows($bad, $hosts))->toBeFalse();
    }
});

it('rejects every return URL when the merchant has no allowlist', function () {
    expect(ReturnUrlPolicy::allows('https://shop.example.com/x', null))->toBeFalse();
    expect(ReturnUrlPolicy::allows('https://shop.example.com/x', []))->toBeFalse();
});

it('accepts small string metadata', function () {
    expect(MetadataPolicy::problems(['order' => 'A1', 'plan_id' => '7']))->toBe([]);
    expect(MetadataPolicy::problems([]))->toBe([]);
});

it('rejects too many keys, bad keys, non-string values and oversize payloads', function () {
    $many = [];
    for ($i = 0; $i < 21; $i++) {
        $many["k{$i}"] = 'v';
    }
    expect(count(MetadataPolicy::problems($many)) > 0)->toBeTrue();
    expect(count(MetadataPolicy::problems(['bad key!' => 'v'])) > 0)->toBeTrue();
    expect(count(MetadataPolicy::problems(['a' => 5])) > 0)->toBeTrue();
    expect(count(MetadataPolicy::problems(['a' => str_repeat('x', 2100)])) > 0)->toBeTrue();
    expect(count(MetadataPolicy::problems(['one', 'two'])) > 0)->toBeTrue();
});
