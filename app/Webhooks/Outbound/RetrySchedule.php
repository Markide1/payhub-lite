<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

/** Delay in seconds before the next delivery attempt. Eight attempts in total, then the delivery is dead. */
final class RetrySchedule
{
    private const DELAYS = [60, 300, 900, 3600, 21600, 86400, 86400];

    /** @param int $attemptsMade attempts already made, including the one that just failed */
    public static function delayAfter(int $attemptsMade, int $maxAttempts = 8): ?int
    {
        if ($attemptsMade >= $maxAttempts || $attemptsMade < 1) {
            return null;
        }

        return self::DELAYS[min($attemptsMade, count(self::DELAYS)) - 1];
    }
}
