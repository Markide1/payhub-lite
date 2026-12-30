<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

/** Turns CSV text into rows of cells and locates the header row and its columns. */
final class StatementReader
{
    /** Each list is in priority order: the first alias found in the header wins. */
    public const ALIASES = [
        'receipt' => ['receipt no', 'receipt', 'receipt number', 'transaction id', 'trans id', 'transaction code'],
        'time' => ['completion time', 'paid time', 'transaction time', 'time'],
        'date' => ['completion date', 'transaction date', 'date'],
        'in' => ['money in', 'paid in', 'amount in', 'credit'],
        'out' => ['money out', 'withdrawn', 'amount out', 'debit'],
        'status' => ['transaction status', 'status'],
        'details' => ['transaction details', 'details', 'description', 'narrative'],
        'party' => ['other party info', 'other party', 'party', 'msisdn', 'phone number', 'phone', 'customer'],
        'linked' => ['linked transaction id', 'original transaction id', 'linked receipt'],
    ];

    /** @return list<list<string>> */
    public static function table(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $first = strtok($csv, "\n") ?: '';
        $delimiter = collect([',', ';', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
        $handle = fopen('php://memory', 'r+') ?: throw new StatementFormatException('Could not read the file.');
        fwrite($handle, $csv);
        rewind($handle);
        $table = [];
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $table[] = array_map(fn ($c) => trim((string) $c), $cells);
        }
        fclose($handle);

        return $table;
    }

    /**
     * @param  list<list<string>>  $table
     * @return array{0: int, 1: array<string, int>}
     */
    public static function findHeader(array $table): array
    {
        foreach (array_slice($table, 0, 40, true) as $at => $cells) {
            // Lower case, units such as "(KES)" removed, so "Money In (KES)" matches "money in".
            $names = array_map(fn ($c) => rtrim(trim((string) preg_replace('/\s*\([^)]*\)\s*/', ' ', strtolower($c))), '. '), $cells);
            $names = array_map(fn ($n) => trim((string) preg_replace('/\s+/', ' ', $n)), $names);
            $cols = [];
            foreach (self::ALIASES as $key => $aliases) {
                foreach ($aliases as $alias) {
                    $index = array_search($alias, $names, true);
                    if ($index !== false) {
                        $cols[$key] = $index;
                        break;
                    }
                }
            }
            if (isset($cols['receipt'], $cols['in']) && (isset($cols['time']) || isset($cols['date']))) {
                return [$at, $cols];
            }
        }
        $seen = array_map(fn ($r) => implode(' | ', $r), array_slice(array_filter($table, fn ($r) => implode('', $r) !== ''), 0, 3));
        throw new StatementFormatException('No header row with a receipt, a date or time, and a money-in column was found in the first 40 lines. First lines: '.implode(' // ', $seen));
    }
}
