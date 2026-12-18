<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum AttemptStatus: string
{
    case Initiated = 'INITIATED';
    case PendingPayer = 'PENDING_PAYER';
    case Succeeded = 'SUCCEEDED';
    case Failed = 'FAILED';
    case TimedOut = 'TIMED_OUT';
    case CancelledByPayer = 'CANCELLED_BY_PAYER';
    case Claimed = 'CLAIMED';
    case Matched = 'MATCHED';

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Succeeded, self::Failed, self::TimedOut, self::CancelledByPayer, self::Matched,
        ], true);
    }
}
