<?php

declare(strict_types=1);

namespace App\Accounts\Enums;

enum UserRole: string
{
    /** The Payhub team. Sees every merchant and can change everything. */
    case Operator = 'operator';

    /** Works for one merchant. Sees and edits only that merchant. */
    case Merchant = 'merchant';
}
