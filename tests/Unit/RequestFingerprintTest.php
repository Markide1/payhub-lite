<?php

use App\Payments\Services\RequestFingerprint as F;

it('ignores key order and treats null like absent', function () {
    $a = ['amount' => 100, 'payer' => ['name' => 'A', 'phone' => null], 'x' => null];
    $b = ['payer' => ['name' => 'A'], 'amount' => 100];
    expect(F::of($a))->toBe(F::of($b));
});

it('changes when a value changes', function () {
    expect(F::of(['amount' => 100]))->not->toBe(F::of(['amount' => 101]));
    expect(F::of(['amount' => 100]))->not->toBe(F::of(['amount' => '100']));
});

it('keeps list order significant', function () {
    expect(F::of(['tags' => ['a', 'b']]))->not->toBe(F::of(['tags' => ['b', 'a']]));
});

it('produces a 64 character hex hash', function () {
    expect(F::of(['a' => 1]))->toMatch('/^[0-9a-f]{64}$/');
});
