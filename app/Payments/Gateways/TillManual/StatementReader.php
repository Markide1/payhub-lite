<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

/** Turns CSV text into rows of cells and locates the header row and its columns. */
final class StatementReader
{
    public const ALIASES = [
        'receipt' => ['receipt no', 'receipt', 'receipt number', 'transaction id', 'trans id', 'transaction code'],
        'time' => ['completion time', 'completion date', 'transaction date', 'date', 'paid time', 'time'],
        'in' => ['paid in', 'amount in', 'credit', 'amount', 'transaction amount'],
        'out' => ['withdrawn', 'amount out', 'debit'],
        'status' => ['transaction status', 'status'],
        'details' => ['details', 'description', 'narrative'],
        'party' => ['other party info', 'other party', 'party', 'msisdn', 'phone', 'phone number', 'customer'],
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
            $names = array_map(fn ($c) => rtrim(strtolower(preg_replace('/\s+/', ' ', $c) ?? $c), '. '), $cells);
            $cols = [];
            foreach (self::ALIASES as $key => $aliases) {
                foreach ($names as $i => $name) {
                    if (in_array($name, $aliases, true) && ! isset($cols[$key])) {
                        $cols[$key] = $i;
                    }
                }
            }
            if (isset($cols['receipt'], $cols['in'], $cols['time'])) {
                return [$at, $cols];
            }
        }
        $seen = array_map(fn ($r) => implode(' | ', $r), array_slice(array_filter($table, fn ($r) => implode('', $r) !== ''), 0, 3));
        throw new StatementFormatException('No header row with receipt, time and amount columns was found in the first 40 lines. First lines: '.implode(' // ', $seen));
    }
}
