<?php

use App\Payments\Gateways\Paystack\PaystackAmount as P;

it('converts to the provider amount with the configured factor', function () {
    expect(P::toProvider(150000))->toBe(150000);
    expect(P::toProvider(150000, 100))->toBe(15000000);
});

it('converts back and rejects anything that is not a clean multiple', function () {
    expect(P::fromProvider(150000))->toBe(150000);
    expect(P::fromProvider('150000'))->toBe(150000);
    expect(P::fromProvider(15000000, 100))->toBe(150000);
    expect(P::fromProvider(15000050, 100))->toBeNull();
    expect(P::fromProvider(1500.5))->toBeNull();
    expect(P::fromProvider(null))->toBeNull();
    expect(P::fromProvider('abc'))->toBeNull();
});
