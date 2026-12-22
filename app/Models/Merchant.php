<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<string>|null $allowed_return_hosts
 */
class Merchant extends Model
{
    use HasPublicId;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['allowed_return_hosts' => 'array'];
    }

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
