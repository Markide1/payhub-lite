<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Payments\Data\GatewayResult;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\GatewayFactory;
use App\Payments\Services\StateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Starts (or resumes) a Paystack hosted checkout and returns the attempt holding the redirect URL. */
final class StartCheckout
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly ApplyProviderResult $apply,
        private readonly StateMachine $machine,
    ) {}

    public function handle(Payment $payment, ?string $email): PaymentAttempt
    {
        if ($payment->connection->provider !== Provider::Paystack) {
            throw new RuleViolation('method_unavailable', 'This payment method is not available.', 422);
        }
        $email = $email ?: $payment->payer_email;
        if ($email === null || $email === '') {
            throw ValidationException::withMessages(['email' => ['Enter an email address for your receipt.']]);
        }
        [$attempt, $reused] = $this->prepare($payment->id, $email);
        if ($reused) {
            return $attempt;
        }
        try {
            $result = $this->gateways->for($payment->connection)->initiate($attempt);
        } catch (ProviderUnavailable) {
            $this->apply->handle($attempt, GatewayResult::failed());
            throw new RuleViolation('provider_unavailable', 'The payment provider is not reachable. Please try again.', 503);
        }
        $this->apply->handle($attempt, $result);
        if ($result->status === AttemptStatus::Failed) {
            throw new RuleViolation('provider_declined', 'The payment provider could not start this payment.', 502);
        }

        return $attempt->refresh();
    }

    /** @return array{0: PaymentAttempt, 1: bool} the attempt, and whether an open checkout was reused */
    private function prepare(int $paymentId, string $email): array
    {
        return DB::transaction(function () use ($paymentId, $email): array {
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);
            /** @var S $status */
            $status = $payment->status;
            if (! in_array($status, [S::Created, S::Failed, S::Pending], true) || $payment->expires_at->isPast()) {
                throw new RuleViolation('payment_not_payable', 'This payment can no longer be paid.', 409);
            }
            if ($payment->payer_email === null) {
                $payment->forceFill(['payer_email' => $email])->save();
            }
            $open = $payment->attempts()->where('channel', Channel::PaystackCheckout->value)
                ->whereIn('status', [AttemptStatus::Initiated->value, AttemptStatus::PendingPayer->value])->latest('id')->first();
            if ($open !== null && isset($open->raw_response['authorization_url'])) {
                return [$open, true];
            }
            if ($payment->attempts()->count() >= self::MAX_ATTEMPTS) {
                throw new RuleViolation('too_many_attempts', 'Too many attempts for this payment.', 429);
            }
            if ($status === S::Failed) {
                $this->machine->transition($payment, S::Pending, TransitionContext::system('new attempt'));
            }
            $attempt = PaymentAttempt::create([
                'payment_id' => $payment->id, 'provider_connection_id' => $payment->provider_connection_id,
                'channel' => Channel::PaystackCheckout, 'amount_minor' => $payment->amount_minor, 'initiated_at' => now(),
            ]);
            $attempt->update(['provider_reference' => $attempt->public_id]);

            return [$attempt->refresh(), false];
        });
    }
}
