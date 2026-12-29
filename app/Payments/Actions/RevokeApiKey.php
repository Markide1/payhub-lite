<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\ApiKey;
use App\Payments\Services\Audit;

final class RevokeApiKey
{
    public function handle(ApiKey $key, int $userId): void
    {
        if ($key->revoked_at !== null) {
            return;
        }
        $key->update(['revoked_at' => now()]);
        Audit::record($userId, 'api_key.revoked', 'api_key', $key->id, ['prefix' => $key->prefix]);
    }
}
