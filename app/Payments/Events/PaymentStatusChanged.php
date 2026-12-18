<?php

declare(strict_types=1);

namespace App\Payments\Events;

use App\Models\Payment;
use App\Payments\Enums\PaymentStatus;

/** Fired inside the same database transaction as the status change. */
final readonly class PaymentStatusChanged
{
    public function __construct(
        public Payment $payment,
        public PaymentStatus $from,
        public PaymentStatus $to,
    ) {}
}
