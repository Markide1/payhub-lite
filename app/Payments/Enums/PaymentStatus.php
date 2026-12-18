<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum PaymentStatus: string
{
    case Created = 'CREATED';
    case Pending = 'PENDING';
    case AwaitingReconciliation = 'AWAITING_RECONCILIATION';
    case RequiresReview = 'REQUIRES_REVIEW';
    case Succeeded = 'SUCCEEDED';
    case Failed = 'FAILED';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';

    /** No further movement is possible except the documented late-payment review path. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Succeeded, self::Cancelled, self::Expired], true);
    }
}
