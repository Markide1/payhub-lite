<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    use HasPublicId;

    protected $guarded = [];

    protected $hidden = ['callback_token'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => AttemptStatus::class,
            'raw_response' => 'array',
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public static function publicIdPrefix(): string
    {
        return 'att';
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
