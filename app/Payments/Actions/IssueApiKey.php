<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\ApiKey;
use App\Models\Merchant;
use App\Payments\Enums\Mode;
use App\Payments\Services\ApiKeyGenerator;
use App\Payments\Services\Audit;

final class IssueApiKey
{
    /**
     * The plain key is returned once. Only its hash is stored, so it can never be shown again.
     *
     * @param  list<string>|null  $scopes  null or empty means every scope
     * @return array{key: ApiKey, plain: string}
     */
    public function handle(Merchant $merchant, Mode $mode, string $name, ?array $scopes, int $userId): array
    {
        $generated = ApiKeyGenerator::generate($mode);
        $key = ApiKey::create([
            'merchant_id' => $merchant->id, 'mode' => $mode, 'name' => mb_substr($name, 0, 80),
            'prefix' => $generated['prefix'], 'key_hash' => $generated['hash'], 'scopes' => $scopes === [] ? null : $scopes,
        ]);
        Audit::record($userId, 'api_key.issued', 'api_key', $key->id, [
            'merchant' => $merchant->public_id, 'mode' => $mode->value, 'prefix' => $key->prefix, 'scopes' => $scopes,
        ]);

        return ['key' => $key, 'plain' => $generated['key']];
    }
}
