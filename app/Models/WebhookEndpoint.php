<?php

declare(strict_types=1);

namespace App\Models;

use App\Payments\Enums\Mode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Mode $mode
 * @property list<string>|null $events
 */
class WebhookEndpoint extends Model
{
    protected $guarded = [];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['mode' => Mode::class, 'secret' => 'encrypted', 'enabled' => 'boolean', 'events' => 'array'];
    }

    /** @return HasMany<WebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
