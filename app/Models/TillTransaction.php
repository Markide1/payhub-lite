<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $paid_at
 * @property Carbon|null $decided_at
 */
class TillTransaction extends Model
{
    protected $guarded = [];

    protected $hidden = ['raw_row', 'payer_phone_hash'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'raw_row' => 'array', 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<PaymentAttempt, $this> */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(PaymentAttempt::class, 'matched_attempt_id');
    }
}
