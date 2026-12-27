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
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\MpesaReceipt;
use App\Payments\Services\PhoneNormalizer;
use App\Payments\Services\StateMachine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The payer says "I paid, here is my receipt code". A claim is NOT payment: only a matching statement row settles it. */
final class ClaimTillPayment
{
    public const MAX_CLAIMS = 3;

    public function __construct(private readonly StateMachine $machine, private readonly MatchStatement $matcher) {}

    public function handle(Payment $payment, string $receiptInput, string $phoneInput): PaymentAttempt
    {
        if ($payment->connection->provider !== Provider::TillManual) {
            throw new RuleViolation('method_unavailable', 'This payment method is not available.', 422);
        }
        $receipt = MpesaReceipt::normalize($receiptInput)
            ?? throw ValidationException::withMessages(['receipt' => ['Enter the 10 character code from your M-PESA message, for example QWE1RTY2UI.']]);
        $phone = PhoneNormalizer::normalize($phoneInput)
            ?? throw ValidationException::withMessages(['phone' => ['Enter the Kenyan mobile number you paid from.']]);

        $attempt = DB::transaction(function () use ($payment, $receipt, $phone): PaymentAttempt {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== S::Created || $locked->expires_at->isPast()) {
                throw new RuleViolation('payment_not_payable', 'This payment can no longer take a receipt code.', 409);
            }
            if ($locked->attempts()->count() >= self::MAX_CLAIMS) {
                throw new RuleViolation('too_many_attempts', 'Too many attempts for this payment.', 429);
            }
            try {
                $attempt = PaymentAttempt::create([
                    'payment_id' => $locked->id, 'provider_connection_id' => $locked->provider_connection_id,
                    'channel' => Channel::TillManual, 'status' => AttemptStatus::Claimed, 'receipt_reference' => $receipt,
                    'provider_reference' => $receipt, 'phone' => $phone, 'amount_minor' => $locked->amount_minor, 'initiated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new RuleViolation('receipt_already_claimed', 'This receipt code has already been used.', 409);
            }
            $this->machine->transition($locked, S::AwaitingReconciliation, TransitionContext::system('receipt claimed', $attempt->id));

            return $attempt;
        });
        $this->matcher->forAttempt($attempt);   // the statement may already contain this receipt

        return $attempt->refresh();
    }
}
