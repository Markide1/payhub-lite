<?php

declare(strict_types=1);

namespace App\Console\Commands\Concerns;

use App\Models\User;

/** Operator actions are always done as a named user, so the audit trail means something. Needs a --user option. */
trait NeedsOperator
{
    private function operatorId(): ?int
    {
        $id = (int) $this->option('user');
        if ($id <= 0 || User::query()->whereKey($id)->doesntExist()) {
            $this->error('Pass --user=<id> of an existing operator (see the users table).');

            return null;
        }

        return $id;
    }
}
