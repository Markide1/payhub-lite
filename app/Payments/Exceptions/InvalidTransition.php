<?php

declare(strict_types=1);

namespace App\Payments\Exceptions;

use App\Payments\Enums\PaymentStatus;
use DomainException;

final class InvalidTransition extends DomainException
{
    public static function between(PaymentStatus $from, PaymentStatus $to): self
    {
        return new self("Transition {$from->value} -> {$to->value} is not allowed.");
    }
}
