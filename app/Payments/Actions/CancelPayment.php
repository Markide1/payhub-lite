<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\PaymentStatus;
use App\Payments\Services\StateMachine;

final class CancelPayment
{
    public function __construct(private readonly StateMachine $machine) {}

    public function handle(Payment $payment, ?string $reason = null): Payment
    {
        return $this->machine->transition(
            $payment,
            PaymentStatus::Cancelled,
            new TransitionContext(ActorType::MerchantApi, null, $reason),
        );
    }
}
