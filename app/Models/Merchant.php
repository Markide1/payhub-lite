<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    use HasPublicId;

    protected $guarded = [];

    public static function publicIdPrefix(): string
    {
        return 'mer';
    }

    /** @return HasMany<ProviderConnection, $this> */
    public function connections(): HasMany
    {
        return $this->hasMany(ProviderConnection::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
