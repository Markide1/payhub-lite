<?php

use App\Payments\Gateways\TillManual\StatementFormatException;
use App\Payments\Gateways\TillManual\StatementParser as P;

function sampleStatement(): string
{
    return file_get_contents(__DIR__.'/../fixtures/till/sample-statement.csv');
}

it('skips the title block, finds the header and keeps only customer payments and reversals', function () {
    $parsed = P::parse(sampleStatement());

    expect(array_map(fn ($r) => $r->receipt, $parsed->rows))->toBe(['RLK1AB2CD3', 'RLK2EF4GH5', 'RLK5QR0ST1']);
    expect($parsed->errors)->toBe([]);
    expect($parsed->skipped)->toBe(2);   // the withdrawal and the failed payment; the Total line is not a transaction
});

it('reads amounts with thousands separators into minor units', function () {
    $rows = P::parse(sampleStatement())->rows;

    expect($rows[0]->amountMinor)->toBe(150000);
    expect($rows[1]->amountMinor)->toBe(200000);
});

it('converts East Africa Time to UTC', function () {
    $row = P::parse(sampleStatement())->rows[0];

    expect($row->paidAtUtc->format('Y-m-d H:i:s'))->toBe('2026-12-20 11:03:11');
    expect($row->paidAtUtc->getTimezone()->getName())->toBe('UTC');
});

it('separates full and masked phone numbers and never keeps a full one in the raw row', function () {
    $rows = P::parse(sampleStatement())->rows;

    expect($rows[0]->phone)->toBe('254712345678');
    expect($rows[0]->phoneMasked)->toBeNull();
    expect($rows[0]->partyName)->toBe('JANE DOE');
    expect($rows[0]->raw['party'])->toBe('2547*****678 - JANE DOE');
    expect($rows[1]->phone)->toBeNull();
    expect($rows[1]->phoneMasked)->toBe('2547*****901');
});

it('flags a reversal and links it to the original receipt', function () {
    $reversal = P::parse(sampleStatement())->rows[2];

    expect($reversal->reversal)->toBeTrue();
    expect($reversal->linkedReceipt)->toBe('RLK2EF4GH5');
    expect($reversal->amountMinor)->toBe(200000);
    expect(P::parse(sampleStatement())->rows[0]->reversal)->toBeFalse();
});

it('finds the linked receipt from the details text when there is no linked column', function () {
    $csv = "Receipt No,Completion Time,Details,Paid In,Withdrawn\nAAA1111111,2026-12-21 10:00:00,Reversal of transaction BBB2222222,,100.00\n";

    expect(P::parse($csv)->rows[0]->linkedReceipt)->toBe('BBB2222222');
});

it('copes with a byte order mark, semicolons and day-first dates', function () {
    $csv = "\xEF\xBB\xBFReceipt No;Completion Time;Paid In\nAAA1111111;20/12/2026 14:03:11;50.00\n";
    $row = P::parse($csv)->rows[0];

    expect($row->amountMinor)->toBe(5000);
    expect($row->paidAtUtc->format('Y-m-d H:i'))->toBe('2026-12-20 11:03');
});

it('reports unreadable rows and keeps going', function () {
    $csv = "Receipt No,Completion Time,Paid In\nAAA1111111,not a date,10.00\nBBB2222222,2026-12-20 10:00:00,12.345\nCCC3333333,2026-12-20 10:00:00,7.00\n";
    $parsed = P::parse($csv);

    expect(array_map(fn ($r) => $r->receipt, $parsed->rows))->toBe(['CCC3333333']);
    expect(count($parsed->errors))->toBe(2);
});

it('refuses a file that has no recognisable header and says what it saw', function () {
    expect(fn () => P::parse("Hello,World\n1,2\n"))->toThrow(StatementFormatException::class);
    try {
        P::parse("Foo,Bar\n1,2\n");
    } catch (StatementFormatException $e) {
        expect(str_contains($e->getMessage(), 'Foo | Bar'))->toBeTrue();
    }
});
