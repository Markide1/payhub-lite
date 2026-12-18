<?php

declare(strict_types=1);

namespace App\Payments\Services;

use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\PaymentStatus;
use App\Payments\Events\PaymentStatusChanged;
use App\Payments\Exceptions\ConcurrentTransition;
use App\Payments\Exceptions\ReasonRequired;
use Illuminate\Support\Facades\DB;

/** The only place allowed to change Payment::status. */
final class StateMachine
{
    public function transition(Payment $payment, PaymentStatus $to, TransitionContext $ctx): Payment
    {
        /** @var PaymentStatus $from */
        $from = $payment->status;
        TransitionTable::assertAllowed($from, $to);
        $this->assertActorRules($from, $ctx);

        return DB::transaction(function () use ($payment, $from, $to, $ctx): Payment {
            $values = ['status' => $to->value, 'updated_at' => now()];
            if ($to === PaymentStatus::Succeeded) {
                $values['succeeded_at'] = now();
            }

            // Guarded update: only applies if the status is still what the caller saw.
            $rows = Payment::query()
                ->whereKey($payment->getKey())
                ->where('status', $from->value)
                ->update($values);

            if ($rows !== 1) {
                throw new ConcurrentTransition("Payment {$payment->public_id} is no longer {$from->value}.");
            }

            PaymentEvent::create([
                'payment_id' => $payment->getKey(),
                'attempt_id' => $ctx->attemptId,
                'type' => 'status_changed',
                'from_status' => $from->value,
                'to_status' => $to->value,
                'actor_type' => $ctx->actor,
                'actor_id' => $ctx->actorId,
                'data' => array_filter(['reason' => $ctx->reason] + $ctx->data, fn ($v) => $v !== null),
            ]);

            $payment->refresh();
            // Listeners (merchant webhooks) run inside this transaction, so they commit or roll back with it.
            event(new PaymentStatusChanged($payment, $from, $to));

            return $payment;
        });
    }

    private function assertActorRules(PaymentStatus $from, TransitionContext $ctx): void
    {
        if (! TransitionTable::requiresOperator($from)) {
            return;
        }
        if ($ctx->actor !== ActorType::Operator || $ctx->actorId === null) {
            throw new ReasonRequired('Only an operator can resolve a payment under review.');
        }
        if (trim((string) $ctx->reason) === '') {
            throw new ReasonRequired('A written reason is required to resolve a payment under review.');
        }
    }
}
