<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Commands\Concerns\NeedsOperator;
use App\Console\Commands\Concerns\NeedsReason;
use App\Models\Payment;
use App\Payments\Actions\ResolveReview;
use App\Payments\Enums\PaymentStatus;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Console\Command;

final class ResolvePayment extends Command
{
    use NeedsOperator, NeedsReason;

    protected $signature = 'payments:resolve {payment : payment public id (pay_...)} {outcome : succeeded, failed or cancelled} {--user= : operator user id} {--reason= : why}';

    protected $description = 'Close a payment that is under review.';

    public function handle(ResolveReview $review): int
    {
        $user = $this->operatorId();
        $reason = $this->reason();
        $outcome = PaymentStatus::tryFrom(strtoupper((string) $this->argument('outcome')));
        $payment = Payment::query()->where('public_id', $this->argument('payment'))->first();
        if ($user === null || $reason === null) {
            return self::FAILURE;
        }
        if ($payment === null || $outcome === null) {
            $this->error('Payment not found, or the outcome is not one of succeeded, failed, cancelled.');

            return self::FAILURE;
        }
        try {
            $review->handle($payment, $outcome, $user, $reason);
        } catch (RuleViolation $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("{$payment->public_id} is now {$outcome->value}.");

        return self::SUCCESS;
    }
}
