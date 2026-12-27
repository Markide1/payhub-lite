<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

final readonly class ParsedStatement
{
    /**
     * @param  list<StatementRow>  $rows
     * @param  list<string>  $errors  one line per row that could not be read
     */
    public function __construct(public array $rows, public array $errors, public int $skipped) {}
}
