<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ReasonRequired;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\StateMachine;
use Illuminate\Support\Facades\DB;

/** A human closes a payment that automation sent to review. Always with a name and a written reason. */
final class ResolveReview
{
    public function __construct(private readonly StateMachine $machine) {}

    public function handle(Payment $payment, S $outcome, int $userId, string $reason, ?PaymentAttempt $evidence = null): Payment
    {
        if (trim($reason) === '') {
            throw new ReasonRequired('A written reason is required.');
        }
        if (! in_array($outcome, [S::Succeeded, S::Failed, S::Cancelled], true)) {
            throw new RuleViolation('invalid_state', 'A review can end as succeeded, failed or cancelled.', 422);
        }

        return DB::transaction(function () use ($payment, $outcome, $userId, $reason, $evidence): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== S::RequiresReview) {
                throw new RuleViolation('invalid_state', 'Only payments under review can be resolved.', 409);
            }
            if ($outcome === S::Succeeded) {
                $this->attachSuccess($locked, $evidence);
            }
            AuditLog::create([
                'actor_id' => $userId, 'action' => 'payment.review_resolved', 'subject_type' => 'payment', 'subject_id' => $locked->id,
                'data' => ['outcome' => $outcome->value, 'reason' => $reason],
            ]);

            return $this->machine->transition($locked, $outcome, TransitionContext::operator($userId, $reason));
        });
    }

    /** A succeeded payment must always have exactly one succeeded attempt holding the lock. */
    private function attachSuccess(Payment $payment, ?PaymentAttempt $evidence): void
    {
        $attempt = $evidence ?? $payment->attempts()
            ->whereIn('status', [AttemptStatus::Review->value, AttemptStatus::Claimed->value, AttemptStatus::PendingPayer->value])
            ->latest('id')->first();
        if ($attempt === null || (int) $attempt->payment_id !== (int) $payment->id) {
            throw new RuleViolation('no_evidence', 'There is no attempt to attach the success to.', 422);
        }
        $attempt->update(['completed_at' => now(), 'verified_at' => now(), 'status' => AttemptStatus::Succeeded, 'success_lock' => $payment->id]);
    }
}
