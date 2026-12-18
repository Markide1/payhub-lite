<?php

use App\Payments\Services\PhoneHasher;
use App\Payments\Services\PhoneNormalizer;

it('normalises Kenyan mobile numbers', function () {
    $valid = [
        '0712345678' => '254712345678',
        '712345678' => '254712345678',
        '+254712345678' => '254712345678',
        '254712345678' => '254712345678',
        '0712 345 678' => '254712345678',
        '00254712345678' => '254712345678',
        '0112345678' => '254112345678',
        '+254 112 345 678' => '254112345678',
    ];
    foreach ($valid as $input => $expected) {
        expect(PhoneNormalizer::normalize((string) $input))->toBe($expected);
    }
});

it('rejects everything else', function () {
    foreach (['', '12345', '0212345678', '25471234567', '07123456789', 'abc', '+1 555 123 4567'] as $bad) {
        expect(PhoneNormalizer::normalize($bad))->toBeNull();
    }
});

it('masks the middle digits', function () {
    expect(PhoneNormalizer::mask('254712345678'))->toBe('2547*****678');
});

it('hashes deterministically with a key of at least 32 characters', function () {
    $key = str_repeat('k', 32);
    $a = (new PhoneHasher($key))->hash('254712345678');
    expect($a)->toBe((new PhoneHasher($key))->hash('254712345678'));
    expect($a)->not->toBe((new PhoneHasher(str_repeat('j', 32)))->hash('254712345678'));
    expect(strlen($a))->toBe(64);
    expect(fn () => new PhoneHasher('short'))->toThrow(InvalidArgumentException::class);
});
