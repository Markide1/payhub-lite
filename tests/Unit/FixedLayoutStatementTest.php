<?php

use App\Payments\Gateways\TillManual\StatementParser as P;

// The export layout with "Money In (KES)", separate date and time columns, and 9 character receipt codes.
function fixedStatement(): string
{
    return file_get_contents(__DIR__.'/../fixtures/till/fixed-layout-statement.csv');
}

it('reads the money-in rows and skips money going out', function () {
    $parsed = P::parse(fixedStatement(), 'Africa/Nairobi');

    expect(count($parsed->rows))->toBe(8);
    expect($parsed->skipped)->toBe(2);   // the PayBill and the bank sweep
    expect($parsed->errors)->toBe([]);
});

it('uses the money-in column, not the signed amount column', function () {
    $first = P::parse(fixedStatement(), 'Africa/Nairobi')->rows[0];

    expect($first->receipt)->toBe('TXN900001');
    expect($first->amountMinor)->toBe(145000);
});

it('combines the separate date and time into one moment, in UTC', function () {
    $first = P::parse(fixedStatement(), 'Africa/Nairobi')->rows[0];

    // 07:42:15 East Africa Time on 25 November 2026 is 04:42:15 UTC.
    expect($first->paidAtUtc->format('Y-m-d H:i:s'))->toBe('2026-11-25 04:42:15');
});
