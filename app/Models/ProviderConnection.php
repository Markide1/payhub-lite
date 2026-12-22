<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Mode $mode
 * @property Provider $provider
 * @property array<string, mixed>|null $credentials
 */
class ProviderConnection extends Model
{
    use HasPublicId;

    protected $guarded = [];

    /** Credentials must never leak through toArray(), JSON or logs. */
    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'mode' => Mode::class,
            'provider' => Provider::class,
            'credentials' => 'encrypted:array',
            'verified_at' => 'datetime',
        ];
    }

    public static function publicIdPrefix(): string
    {
        return 'pcn';
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
