<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use LogicException;

/** Append-only rows: updates and deletes are refused at the model level. */
trait Immutable
{
    public static function bootImmutable(): void
    {
        static::updating(fn () => throw new LogicException(static::class.' rows are append-only.'));
        static::deleting(fn () => throw new LogicException(static::class.' rows are append-only.'));
    }
}
