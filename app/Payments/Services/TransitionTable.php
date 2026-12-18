<?php

declare(strict_types=1);

namespace App\Payments\Services;

use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\InvalidTransition;

/** The single source of truth for allowed payment transitions. Mirrors docs/04. */
final class TransitionTable
{
    /**
     * Evidence of money arriving after a payment was closed (failed, expired, cancelled)
     * always goes to REQUIRES_REVIEW. Nothing closed ever succeeds directly.
     *
     * @return list<S>
     */
    public static function allowedFrom(S $from): array
    {
        return match ($from) {
            S::Created => [S::Pending, S::AwaitingReconciliation, S::Cancelled, S::Expired],
            S::Pending => [S::Succeeded, S::Failed, S::Cancelled, S::Expired, S::RequiresReview],
            S::Failed => [S::Pending, S::Cancelled, S::Expired, S::RequiresReview],
            S::AwaitingReconciliation => [S::Succeeded, S::RequiresReview, S::Expired],
            S::RequiresReview => [S::Succeeded, S::Failed, S::Cancelled],
            S::Expired, S::Cancelled => [S::RequiresReview],
            S::Succeeded => [],
        };
    }

    public static function isAllowed(S $from, S $to): bool
    {
        return in_array($to, self::allowedFrom($from), true);
    }

    public static function assertAllowed(S $from, S $to): void
    {
        if (! self::isAllowed($from, $to)) {
            throw InvalidTransition::between($from, $to);
        }
    }

    /** Leaving review is always a human decision with a written reason. */
    public static function requiresOperator(S $from): bool
    {
        return $from === S::RequiresReview;
    }
}
