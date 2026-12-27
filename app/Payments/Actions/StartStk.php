<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\GatewayFactory;
use App\Payments\Services\PhoneHasher;
use App\Payments\Services\PhoneNormalizer;
use App\Payments\Services\StateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Sends an M-PESA prompt to the payer's phone and returns the attempt that is waiting for the answer. */
final class StartStk
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly ApplyProviderResult $apply,
        private readonly StateMachine $machine,
    ) {}

    public function handle(Payment $payment, string $phoneInput): PaymentAttempt
    {
        if ($payment->connection->provider !== Provider::DarajaStk) {
            throw new RuleViolation('method_unavailable', 'This payment method is not available.', 422);
        }
        $phone = PhoneNormalizer::normalize($phoneInput)
            ?? throw ValidationException::withMessages(['phone' => ['Enter a valid Kenyan mobile number, for example 0712 345 678.']]);
        $limiter = 'stk-phone:'.app(PhoneHasher::class)->hash($phone);
        if (RateLimiter::tooManyAttempts($limiter, 3)) {
            throw new RuleViolation('too_many_requests', 'Too many prompts were sent to this number. Please wait a few minutes.', 429);
        }
        [$attempt, $reused] = $this->prepare($payment->id, $phone);
        if ($reused) {
            return $attempt;
        }
        RateLimiter::hit($limiter, 600);
        try {
            $result = $this->gateways->for($payment->connection)->initiate($attempt);
        } catch (ProviderUnavailable) {
            // The prompt may have gone out, so the attempt stays open: a callback or a later check can still settle it.
            throw new RuleViolation('provider_unavailable', 'We could not confirm that the prompt was sent. Check your phone, and wait a minute before trying again.', 503);
        }
        $this->apply->handle($attempt, $result);
        if ($result->status === AttemptStatus::Failed) {
            throw new RuleViolation('provider_declined', 'M-PESA could not send the prompt. Please check the number and try again.', 502);
        }

        return $attempt->refresh();
    }

    /** @return array{0: PaymentAttempt, 1: bool} the attempt, and whether a prompt sent a moment ago was reused */
    private function prepare(int $paymentId, string $phone): array
    {
        return DB::transaction(function () use ($paymentId, $phone): array {
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);
            /** @var S $status */
            $status = $payment->status;
            if (! in_array($status, [S::Created, S::Failed, S::Pending], true) || $payment->expires_at->isPast()) {
                throw new RuleViolation('payment_not_payable', 'This payment can no longer be paid.', 409);
            }
            $recent = $payment->attempts()->where('channel', Channel::DarajaStk->value)->whereNotNull('provider_reference')
                ->whereIn('status', [AttemptStatus::Initiated->value, AttemptStatus::PendingPayer->value])
                ->where('created_at', '>', now()->subMinutes(2))->latest('id')->first();
            if ($recent !== null) {
                return [$recent, true];
            }
            if ($payment->attempts()->count() >= self::MAX_ATTEMPTS) {
                throw new RuleViolation('too_many_attempts', 'Too many attempts for this payment.', 429);
            }
            if ($status === S::Failed) {
                $this->machine->transition($payment, S::Pending, TransitionContext::system('new attempt'));
            }
            if ($payment->payer_phone === null) {
                $payment->forceFill(['payer_phone' => $phone, 'payer_phone_hash' => app(PhoneHasher::class)->hash($phone)])->save();
            }

            return [PaymentAttempt::create([
                'payment_id' => $payment->id, 'provider_connection_id' => $payment->provider_connection_id,
                'channel' => Channel::DarajaStk, 'amount_minor' => $payment->amount_minor, 'phone' => $phone,
                'callback_token' => bin2hex(random_bytes(20)), 'initiated_at' => now(),
            ])->refresh(), false];
        });
    }
}
