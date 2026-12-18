<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum ApplyOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case StillPending = 'still_pending';
    case SentToReview = 'sent_to_review';
    case Duplicate = 'duplicate';
    case AlreadyFinal = 'already_final';
}
