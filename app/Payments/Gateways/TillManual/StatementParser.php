<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

use App\Payments\Services\Money;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Reads a Till (Buy Goods) statement export. The real column layout is not documented by Safaricom, so
 * columns are found by header name (several spellings each) and a title block above the header is skipped.
 * Replace tests/fixtures/till/sample-statement.csv with a sanitised real export once you have one.
 */
final class StatementParser
{
    private const TIME_FORMATS = ['Y-m-d H:i:s', 'd-m-Y H:i:s', 'd/m/Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i', 'd-M-Y H:i:s', 'j/n/Y G:i', 'Y-m-d\TH:i:s'];

    public static function parse(string $csv, string $timezone = 'Africa/Nairobi'): ParsedStatement
    {
        $table = StatementReader::table($csv);
        [$headerAt, $cols] = StatementReader::findHeader($table);
        $rows = [];
        $errors = [];
        $skipped = 0;
        foreach (array_slice($table, $headerAt + 1, null, true) as $n => $cells) {
            $receipt = strtoupper(trim(self::cell($cells, $cols, 'receipt')));
            // Blank lines, and summary lines such as "Total": a real receipt code never has a space in it.
            if ($receipt === '' || str_contains($receipt, ' ') || in_array($receipt, ['TOTAL', 'TOTALS', 'BALANCE'], true)) {
                continue;
            }
            if (preg_match('/^[A-Z0-9]{6,20}$/', $receipt) !== 1) {
                $errors[] = 'Row '.($n + 1).": receipt '{$receipt}' is not a receipt code";

                continue;
            }
            try {
                $row = self::row($cells, $cols, $receipt, $timezone);
            } catch (InvalidArgumentException $e) {
                $errors[] = 'Row '.($n + 1).': '.$e->getMessage();

                continue;
            }
            $row === null ? $skipped++ : $rows[] = $row;
        }

        if ($rows === [] && $errors === []) {
            throw new StatementFormatException('The file has a header, but no transaction rows were found in it.');
        }

        return new ParsedStatement($rows, $errors, $skipped);
    }

    /**
     * @param  list<string>  $cells
     * @param  array<string, int>  $cols
     */
    private static function row(array $cells, array $cols, string $receipt, string $timezone): ?StatementRow
    {
        $status = strtolower(self::cell($cells, $cols, 'status'));
        $details = self::cell($cells, $cols, 'details');
        $reversal = preg_match('/revers/i', $status.' '.$details) === 1;
        $in = self::amount(self::cell($cells, $cols, 'in'));
        // A reversal of a customer payment shows up as money going out. Keep it, so the original can be flagged.
        $amount = $in > 0 ? $in : ($reversal ? self::amount(self::cell($cells, $cols, 'out')) : 0);
        if ($amount === 0 || preg_match('/fail|cancel|declin/', $status) === 1) {
            return null;   // money going out, or nothing moved
        }
        $linked = self::cell($cells, $cols, 'linked');
        if ($linked === '' && preg_match('/revers\w*\s+(?:of\s+)?(?:transaction\s+)?([A-Z0-9]{10})/i', $details, $m)) {
            $linked = $m[1];
        }
        $party = self::cell($cells, $cols, 'party');
        [$phone, $masked] = PartyInfo::phones($party);

        return new StatementRow(
            $receipt, $amount, self::time(self::moment($cells, $cols), $timezone), $phone, $masked,
            PartyInfo::name($party), $reversal, $linked === '' ? null : strtoupper($linked),
            ['receipt' => $receipt, 'details' => $details, 'status' => $status, 'party' => PartyInfo::redact($party), 'linked' => strtoupper($linked)],
        );
    }

    /**
     * "Completion time" holds a date and a clock. Some exports split them: "Transaction Date" plus "Time".
     *
     * @param  list<string>  $cells
     * @param  array<string, int>  $cols
     */
    private static function moment(array $cells, array $cols): string
    {
        $date = self::cell($cells, $cols, 'date');
        $time = self::cell($cells, $cols, 'time');
        if ($date !== '' && $time !== '' && strlen($time) <= 8) {
            return trim($date).' '.trim($time);
        }

        return $time !== '' ? $time : $date;
    }

    /**
     * @param  list<string>  $cells
     * @param  array<string, int>  $cols
     */
    private static function cell(array $cells, array $cols, string $key): string
    {
        return isset($cols[$key]) ? ($cells[$cols[$key]] ?? '') : '';
    }

    private static function amount(string $cell): int
    {
        $clean = preg_replace('/[^\d.]/', '', $cell) ?? '';
        if ($clean === '') {
            return 0;
        }
        try {
            return Money::parse($clean)->minor;
        } catch (InvalidArgumentException) {
            throw new InvalidArgumentException("unreadable amount '{$cell}'");
        }
    }

    private static function time(string $cell, string $timezone): DateTimeImmutable
    {
        $zone = new DateTimeZone($timezone);
        foreach (self::TIME_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $cell, $zone);
            $problems = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($problems === false || ($problems['warning_count'] === 0 && $problems['error_count'] === 0))) {
                return $date->setTimezone(new DateTimeZone('UTC'));
            }
        }
        throw new InvalidArgumentException("unreadable time '{$cell}'");
    }
}
