<?php

use App\Payments\Enums\Mode;
use App\Payments\Services\ApiKeyGenerator;

it('generates mode-prefixed keys and stores only a hash', function () {
    $k = ApiKeyGenerator::generate(Mode::Test);
    expect($k['key'])->toMatch('/^phk_test_[0-9a-f]{40}$/');
    expect($k['prefix'])->toBe(substr($k['key'], 0, 13));
    expect($k['hash'])->toBe(hash('sha256', $k['key']));
    expect($k['hash'])->not->toBe($k['key']);
});

it('generates unique keys', function () {
    expect(ApiKeyGenerator::generate(Mode::Live)['key'])->not->toBe(ApiKeyGenerator::generate(Mode::Live)['key']);
});

it('parses valid keys and rejects invalid ones', function () {
    $k = ApiKeyGenerator::generate(Mode::Live);
    $parsed = ApiKeyGenerator::parse($k['key']);
    expect($parsed['mode'])->toBe(Mode::Live);
    expect($parsed['prefix'])->toBe($k['prefix']);
    foreach (['', 'phk_prod_'.str_repeat('a', 40), 'phk_test_short', 'sk_test_'.str_repeat('a', 40)] as $bad) {
        expect(ApiKeyGenerator::parse($bad))->toBeNull();
    }
});
