<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Payments\Enums\MerchantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<ApiKey, $this> */
    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    /**
     * Statement rows of this merchant, reached through its connections.
     *
     * @return HasManyThrough<TillTransaction, ProviderConnection, $this>
     */
    public function tillTransactions(): HasManyThrough
    {
        return $this->hasManyThrough(TillTransaction::class, ProviderConnection::class, 'merchant_id', 'provider_connection_id');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
