<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Payments\Enums\MerchantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<string>|null $allowed_return_hosts
 * @property MerchantStatus $status
 */
class Merchant extends Model
{
    use HasPublicId;

    protected $guarded = ['public_id'];

    protected function casts(): array
    {
        return [
            'allowed_return_hosts' => 'array',
            'status' => MerchantStatus::class,
        ];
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
