<?php

use App\Payments\Gateways\Paystack\PaystackSignature as Sig;

it('verifies the legacy HMAC-SHA512 header', function () {
    $body = '{"event":"charge.success"}';
    $good = hash_hmac('sha512', $body, 'sk_test_secret');
    expect(Sig::verifyLegacy($body, $good, 'sk_test_secret'))->toBeTrue();
    expect(Sig::verifyLegacy($body, strtoupper($good), 'sk_test_secret'))->toBeTrue();
    expect(Sig::verifyLegacy($body.' ', $good, 'sk_test_secret'))->toBeFalse();
    expect(Sig::verifyLegacy($body, $good, 'other'))->toBeFalse();
    expect(Sig::verifyLegacy($body, null, 'sk_test_secret'))->toBeFalse();
    expect(Sig::verifyLegacy($body, '', 'sk_test_secret'))->toBeFalse();
});

it('verifies the assumed timestamped header within tolerance', function () {
    $body = '{"event":"charge.success"}';
    $now = 1_800_000_000;
    $header = fn (int $t, string $secret) => "t={$t},v1=".hash_hmac('sha512', $t.'.'.$body, $secret);

    expect(Sig::verifyTimestamped($body, $header($now, 'whsec_x'), 'whsec_x', $now))->toBeTrue();
    expect(Sig::verifyTimestamped($body, $header($now - 299, 'whsec_x'), 'whsec_x', $now))->toBeTrue();
    expect(Sig::verifyTimestamped($body, $header($now - 301, 'whsec_x'), 'whsec_x', $now))->toBeFalse();
    expect(Sig::verifyTimestamped($body, $header($now, 'wrong'), 'whsec_x', $now))->toBeFalse();
    expect(Sig::verifyTimestamped($body, null, 'whsec_x', $now))->toBeFalse();
    expect(Sig::verifyTimestamped($body, 'garbage', 'whsec_x', $now))->toBeFalse();
});

it('accepts any matching v1 value to allow secret rotation', function () {
    $body = 'x';
    $now = 1_800_000_000;
    $good = hash_hmac('sha512', $now.'.'.$body, 'new');
    $header = "t={$now},v1=deadbeef,v1={$good}";
    expect(Sig::verifyTimestamped($body, $header, 'new', $now))->toBeTrue();
});
