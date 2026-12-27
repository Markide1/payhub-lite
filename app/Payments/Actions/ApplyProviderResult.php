<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PaymentEvent;
use App\Payments\Data\GatewayResult;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\ApplyOutcome;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\StateMachine;
use App\Payments\Services\TransitionTable;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified provider answer into attempt and payment changes.
 * Safe to call any number of times with the same answer: a settled attempt is never touched again.
 */
final class ApplyProviderResult
{
    public function __construct(private readonly StateMachine $machine) {}

    public function handle(PaymentAttempt $attempt, GatewayResult $result): ApplyOutcome
    {
        return DB::transaction(function () use ($attempt, $result): ApplyOutcome {
            $payment = Payment::query()->lockForUpdate()->findOrFail($attempt->payment_id);
            $attempt = PaymentAttempt::query()->lockForUpdate()->findOrFail($attempt->getKey());
            if ($attempt->status->isTerminal()) {
                return ApplyOutcome::AlreadyFinal;
            }

            return match ($result->status) {
                AttemptStatus::Succeeded => $this->success($payment, $attempt, $result),
                AttemptStatus::PendingPayer => $this->pending($payment, $attempt, $result),
                AttemptStatus::Review => $this->review($payment, $attempt, $result, (string) ($result->raw['reason'] ?? 'provider_review')),
                default => $this->failure($payment, $attempt, $result),
            };
        });
    }

    private function success(Payment $payment, PaymentAttempt $attempt, GatewayResult $r): ApplyOutcome
    {
        if ($r->amountMinor !== (int) $payment->amount_minor || $r->currency !== $payment->currency) {
            return $this->review($payment, $attempt, $r, 'amount_mismatch');
        }
        /** @var S $status */
        $status = $payment->status;
        if ($status === S::Succeeded) {
            $this->settle($attempt, AttemptStatus::Review, $r, ['review_reason' => 'duplicate_success']);
            $this->note($payment, $attempt, 'duplicate_success');

            return ApplyOutcome::Duplicate;
        }
        if (in_array($status, [S::Pending, S::AwaitingReconciliation], true)) {
            $this->settle($attempt, AttemptStatus::Succeeded, $r, [], $payment->id);
            $this->machine->transition($payment, S::Succeeded, TransitionContext::provider($attempt->id));

            return ApplyOutcome::Succeeded;
        }

        return $this->review($payment, $attempt, $r, 'late_after_'.strtolower($status->value));
    }

    private function failure(Payment $payment, PaymentAttempt $attempt, GatewayResult $r): ApplyOutcome
    {
        $this->settle($attempt, $r->status, $r);
        $others = $payment->attempts()->whereKeyNot($attempt->id)->get()->contains(fn (PaymentAttempt $a) => ! $a->status->isTerminal());
        if ($payment->status === S::Pending && ! $others) {
            $this->machine->transition($payment, S::Failed, TransitionContext::provider($attempt->id));
        }

        return ApplyOutcome::Failed;
    }

    private function pending(Payment $payment, PaymentAttempt $attempt, GatewayResult $r): ApplyOutcome
    {
        $attempt->update([
            'raw_response' => $this->raw($attempt, $r), 'verified_at' => now(), 'status' => AttemptStatus::PendingPayer,
            'provider_reference' => $r->providerReference ?? $attempt->provider_reference,
        ]);
        if ($payment->status === S::Created) {
            $this->machine->transition($payment, S::Pending, TransitionContext::provider($attempt->id));
        }

        return ApplyOutcome::StillPending;
    }

    private function review(Payment $payment, PaymentAttempt $attempt, GatewayResult $r, string $reason): ApplyOutcome
    {
        $this->settle($attempt, AttemptStatus::Review, $r, ['review_reason' => $reason]);
        /** @var S $status */
        $status = $payment->status;
        if ($status !== S::RequiresReview && TransitionTable::isAllowed($status, S::RequiresReview)) {
            $this->machine->transition($payment, S::RequiresReview, TransitionContext::system($reason, $attempt->id));
        } else {
            $this->note($payment, $attempt, $reason);
        }

        return ApplyOutcome::SentToReview;
    }

    /** @param array<string, mixed> $extra */
    private function settle(PaymentAttempt $attempt, AttemptStatus $to, GatewayResult $r, array $extra = [], ?int $lock = null): void
    {
        $attempt->update([
            'completed_at' => now(), 'verified_at' => now(), 'status' => $to,
            'provider_reference' => $r->providerReference ?? $attempt->provider_reference,
            'receipt_reference' => $r->receiptReference ?? $attempt->receipt_reference,
            'raw_response' => $this->raw($attempt, $r) + $extra, 'success_lock' => $lock,
        ]);
    }

    /** @return array<string, mixed> */
    private function raw(PaymentAttempt $attempt, GatewayResult $r): array
    {
        return array_merge($attempt->raw_response ?? [], $r->raw);
    }

    private function note(Payment $payment, PaymentAttempt $attempt, string $type): void
    {
        PaymentEvent::create(['payment_id' => $payment->id, 'attempt_id' => $attempt->id, 'type' => $type, 'actor_type' => ActorType::Provider]);
    }
}
