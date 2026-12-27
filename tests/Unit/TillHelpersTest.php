<?php

use App\Payments\Services\MpesaReceipt;
use App\Payments\Services\PhoneMask;

it('normalises receipt codes', function () {
    expect(MpesaReceipt::normalize(' rlk1ab2cd3 '))->toBe('RLK1AB2CD3');
    foreach (['', 'SHORT', 'RLK1AB2CD3X', 'RLK-1AB2CD', 'RLK1AB2CD 3'] as $bad) {
        expect(MpesaReceipt::normalize($bad))->toBeNull();
    }
});

it('matches a masked number against a full one', function () {
    expect(PhoneMask::matches('2547*****678', '254712345678'))->toBeTrue();
    expect(PhoneMask::matches('2547*****679', '254712345678'))->toBeFalse();
    expect(PhoneMask::matches('2548*****678', '254712345678'))->toBeFalse();
    expect(PhoneMask::matches('0712***678', '254712345678'))->toBeTrue();
    expect(PhoneMask::matches('254 712 *** 678', '254712345678'))->toBeTrue();
    expect(PhoneMask::matches('2547xxxxx678', '254712345678'))->toBeTrue();
});

it('refuses to match when nothing is masked or the lengths differ', function () {
    expect(PhoneMask::matches('254712345678', '254712345678'))->toBeFalse();
    expect(PhoneMask::matches('2547*678', '254712345678'))->toBeFalse();
    expect(PhoneMask::matches('2547*****678', '2547123'))->toBeFalse();
});
