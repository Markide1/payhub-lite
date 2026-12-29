<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Merchant;
use App\Models\ProviderConnection;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Creates or edits a connection from the admin form. Plain fields are saved directly; secret fields go through
 * SaveConnectionCredentials, which keeps them write-only and resets the connection to unverified.
 */
final class SaveConnection
{
    /** @param  array<string, mixed>  $data */
    public function handle(Merchant $merchant, ?ProviderConnection $existing, array $data, int $userId): ProviderConnection
    {
        $provider = Provider::tryFrom((string) ($data['provider'] ?? '')) ?? throw new RuleViolation('invalid_request', 'Choose a provider.', 422);
        $mode = Mode::tryFrom((string) ($data['mode'] ?? '')) ?? throw new RuleViolation('invalid_request', 'Choose a mode.', 422);

        return DB::transaction(function () use ($merchant, $existing, $data, $userId, $provider, $mode): ProviderConnection {
            $plain = [
                'merchant_id' => $merchant->id, 'provider' => $provider, 'mode' => $mode,
                'label' => mb_substr(trim((string) ($data['label'] ?? '')), 0, 80),
                'till_number' => $this->nullable($data['till_number'] ?? null),
                'shortcode' => $this->nullable($data['shortcode'] ?? null),
            ];
            if ($existing === null) {
                $connection = ProviderConnection::create($plain + ['status' => 'draft']);
                Audit::record($userId, 'connection.created', 'provider_connection', $connection->id, ['provider' => $provider->value, 'mode' => $mode->value]);
            } else {
                // Changing the mode or provider of a live connection would silently move its payments: refuse.
                if ($existing->provider !== $provider || $existing->mode !== $mode) {
                    throw new RuleViolation('invalid_request', 'A connection keeps its provider and mode. Create a new connection instead.', 422);
                }
                $existing->update($plain);
                $connection = $existing;
            }

            $secrets = array_intersect_key($data, array_flip(SaveConnectionCredentials::fieldsFor($provider)));
            if ($secrets !== [] && $provider !== Provider::TillManual) {
                app(SaveConnectionCredentials::class)->handle($connection, $secrets, $userId);
            }

            return $connection->refresh();
        });
    }

    private function nullable(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, 20);
    }
}
