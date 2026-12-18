<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum Channel: string
{
    case PaystackCheckout = 'paystack_checkout';
    case PaystackStk = 'paystack_stk';
    case DarajaStk = 'daraja_stk';
    case TillManual = 'till_manual';
}
