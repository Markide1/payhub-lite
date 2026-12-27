<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Concerns\NeedsOperator;
use App\Console\Commands\Concerns\NeedsReason;
use App\Models\Payment;
use App\Models\TillTransaction;
use App\Payments\Actions\ResolveTillMatch;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Console\Command;

final class MatchTill extends Command
{
    use NeedsOperator, NeedsReason;

    protected $signature = 'till:match {row : statement row id} {payment : payment public id (pay_...)} {--user= : operator user id} {--reason= : why}';

    protected $description = 'Link a statement row to a payment by hand. The amounts must be identical.';

    public function handle(ResolveTillMatch $match): int
    {
        $user = $this->operatorId();
        $reason = $this->reason();
        $row = TillTransaction::query()->find($this->argument('row'));
        $payment = Payment::query()->where('public_id', $this->argument('payment'))->first();
        if ($user === null || $reason === null || $row === null || $payment === null) {
            ($row === null || $payment === null) && $this->error('Row or payment not found.');

            return self::FAILURE;
        }
        try {
            $match->handle($row, $payment, $user, $reason);
        } catch (RuleViolation $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Row {$row->id} matched to {$payment->public_id}. The payment is now succeeded.");

        return self::SUCCESS;
    }
}
