<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TillStatementImport extends Model
{
    protected $guarded = [];

    /** @return HasMany<TillTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(TillTransaction::class);
    }
}
