<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Concerns\NeedsOperator;
use App\Models\ProviderConnection;
use App\Payments\Actions\ImportStatement;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Console\Command;

final class ImportTillStatement extends Command
{
    use NeedsOperator;

    protected $signature = 'till:import {connection : Till connection public id (pcn_...)} {file : CSV exported from the M-PESA portal} {--user= : operator user id}';

    protected $description = 'Import a Till statement export and match it against payer claims.';

    public function handle(ImportStatement $import): int
    {
        $user = $this->operatorId();
        $connection = ProviderConnection::query()->where('public_id', $this->argument('connection'))->first();
        if ($user === null || $connection === null) {
            $connection === null && $this->error('No such connection.');

            return self::FAILURE;
        }
        try {
            $result = $import->handle($connection, (string) $this->argument('file'), $user);
        } catch (RuleViolation $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Imported {$result->rows_new} new row(s) of {$result->rows_total}. Run till:review to see what needs a decision.");

        return self::SUCCESS;
    }
}
