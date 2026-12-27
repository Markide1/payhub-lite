<?php

declare(strict_types=1);

namespace App\Console\Commands\Concerns;

/** Decisions need a written reason. Needs a --reason option. */
trait NeedsReason
{
    private function reason(): ?string
    {
        $reason = trim((string) $this->option('reason'));
        if ($reason === '') {
            $this->error('Pass --reason="why you are doing this".');

            return null;
        }

        return $reason;
    }
}
