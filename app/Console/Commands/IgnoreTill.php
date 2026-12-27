<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Concerns\NeedsOperator;
use App\Console\Commands\Concerns\NeedsReason;
use App\Models\TillTransaction;
use App\Payments\Actions\IgnoreTillRow;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Console\Command;

final class IgnoreTill extends Command
{
    use NeedsOperator, NeedsReason;

    protected $signature = 'till:ignore {row : statement row id} {--user= : operator user id} {--reason= : why}';

    protected $description = 'Mark a statement row as not related to any Payhub payment.';

    public function handle(IgnoreTillRow $ignore): int
    {
        $user = $this->operatorId();
        $reason = $this->reason();
        $row = TillTransaction::query()->find($this->argument('row'));
        if ($user === null || $reason === null || $row === null) {
            $row === null && $this->error('Row not found.');

            return self::FAILURE;
        }
        try {
            $ignore->handle($row, $user, $reason);
        } catch (RuleViolation $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Row {$row->id} ignored.");

        return self::SUCCESS;
    }
}
