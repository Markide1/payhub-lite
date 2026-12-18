<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum ActorType: string
{
    case System = 'system';
    case Operator = 'operator';
    case Provider = 'provider';
    case MerchantApi = 'merchant_api';
}
