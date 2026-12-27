<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\TillTransaction;
use App\Payments\Data\GatewayResult;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\ApplyOutcome;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ReasonRequired;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\StateMachine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** An operator links one statement row to one payment by hand. The amounts must be identical. */
final class ResolveTillMatch
{
    public function __construct(
        private readonly ApplyProviderResult $apply,
        private readonly ResolveReview $review,
        private readonly StateMachine $machine,
    ) {}

    public function handle(TillTransaction $row, Payment $payment, int $userId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new ReasonRequired('A written reason is required.');
        }
        DB::transaction(function () use ($row, $payment, $userId, $reason): void {
            $row = TillTransaction::query()->lockForUpdate()->findOrFail($row->id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $this->assertMatchable($row, $payment);
            $attempt = $this->attemptFor($payment, $row);

            if ($payment->status === S::RequiresReview) {
                $this->review->handle($payment, S::Succeeded, $userId, $reason, $attempt);
            } else {
                if ($payment->status === S::Created) {
                    $this->machine->transition($payment, S::AwaitingReconciliation, TransitionContext::operator($userId, $reason));
                }
                $outcome = $this->apply->handle($attempt, GatewayResult::success((int) $row->amount_minor, $row->receipt_reference, $row->receipt_reference));
                if ($outcome !== ApplyOutcome::Succeeded) {
                    throw new RuleViolation('not_settled', 'The payment could not be settled from this row.', 409);
                }
            }
            $row->update(['match_status' => 'matched', 'matched_attempt_id' => $attempt->id, 'decided_by' => $userId, 'decided_at' => now()]);
            AuditLog::create([
                'actor_id' => $userId, 'action' => 'till.row_matched', 'subject_type' => 'till_transaction', 'subject_id' => $row->id,
                'data' => ['payment' => $payment->public_id, 'receipt' => $row->receipt_reference, 'reason' => $reason],
            ]);
        });
    }

    private function assertMatchable(TillTransaction $row, Payment $payment): void
    {
        if (! in_array($row->match_status, ['unmatched', 'ambiguous'], true) || $row->matched_attempt_id !== null) {
            throw new RuleViolation('invalid_state', 'This statement row is already settled or closed.', 409);
        }
        if ((int) $row->provider_connection_id !== (int) $payment->provider_connection_id) {
            throw new RuleViolation('invalid_state', 'The row and the payment belong to different connections.', 422);
        }
        if ((int) $row->amount_minor !== (int) $payment->amount_minor) {
            throw new RuleViolation('amount_mismatch', 'The amounts differ. Resolve the payment under review instead of matching this row.', 422);
        }
        if (! in_array($payment->status, [S::Created, S::AwaitingReconciliation, S::RequiresReview], true)) {
            throw new RuleViolation('invalid_state', 'This payment is not waiting for money.', 409);
        }
    }

    private function attemptFor(Payment $payment, TillTransaction $row): PaymentAttempt
    {
        $existing = $payment->attempts()->where('receipt_reference', $row->receipt_reference)->first();
        if ($existing !== null) {
            return $existing;
        }
        try {
            return PaymentAttempt::create([
                'payment_id' => $payment->id, 'provider_connection_id' => $payment->provider_connection_id,
                'channel' => Channel::TillManual, 'status' => AttemptStatus::Claimed, 'receipt_reference' => $row->receipt_reference,
                'provider_reference' => $row->receipt_reference, 'amount_minor' => $payment->amount_minor, 'initiated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new RuleViolation('receipt_already_claimed', 'Another payment already uses this receipt code.', 409);
        }
    }
}
