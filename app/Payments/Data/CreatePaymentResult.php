<?php

declare(strict_types=1);

namespace App\Payments\Data;

use App\Models\Payment;

final readonly class CreatePaymentResult
{
    public function __construct(public Payment $payment, public bool $replayed) {}
}
