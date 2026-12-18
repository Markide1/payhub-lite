<?php

use App\Payments\Services\Money;

it('parses decimal strings into minor units without floats', function () {
    expect(Money::parse('1500')->minor)->toBe(150000);
    expect(Money::parse('1500.5')->minor)->toBe(150050);
    expect(Money::parse('1500.50')->minor)->toBe(150050);
    expect(Money::parse('0.05')->minor)->toBe(5);
});

it('rejects malformed amounts', function () {
    foreach (['12.345', '-5', 'abc', '1,500', '', '1.'] as $bad) {
        expect(fn () => Money::parse($bad))->toThrow(InvalidArgumentException::class);
    }
});

it('rejects negative minor units', function () {
    expect(fn () => Money::minor(-1))->toThrow(InvalidArgumentException::class);
});

it('detects whole shillings for M-PESA channels', function () {
    expect(Money::minor(150000)->isWholeUnits())->toBeTrue();
    expect(Money::minor(150050)->isWholeUnits())->toBeFalse();
});

it('formats for display', function () {
    expect(Money::minor(150050)->format())->toBe('KES 1,500.50');
    expect(Money::minor(5)->format())->toBe('KES 0.05');
    expect(Money::minor(10000000)->format())->toBe('KES 100,000.00');
});

it('compares by amount and currency', function () {
    expect(Money::minor(100)->equals(Money::minor(100)))->toBeTrue();
    expect(Money::minor(100)->equals(Money::minor(200)))->toBeFalse();
    expect(Money::minor(100)->equals(Money::minor(100, 'USD')))->toBeFalse();
});
