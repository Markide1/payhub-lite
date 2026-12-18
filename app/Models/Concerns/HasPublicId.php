<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Gives a model an unguessable, prefixed public id such as pay_01j.... Length is always 30. */
trait HasPublicId
{
    abstract public static function publicIdPrefix(): string;

    public static function bootHasPublicId(): void
    {
        static::creating(function ($model): void {
            $model->public_id ??= static::publicIdPrefix().'_'.strtolower((string) Str::ulid());
        });
    }
}
