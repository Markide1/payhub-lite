<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TillTransaction extends Model
{
    protected $guarded = [];

    protected $hidden = ['raw_row', 'payer_phone_hash'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'raw_row' => 'array', 'decided_at' => 'datetime'];
    }
}
