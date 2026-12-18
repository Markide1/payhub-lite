<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum Provider: string
{
    case Paystack = 'paystack';
    case DarajaStk = 'daraja_stk';
    case TillManual = 'till_manual';
}
