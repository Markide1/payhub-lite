<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\ProviderConnection;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\Audit;

/** Write-only credentials: blank fields keep what is stored, filled fields replace it. Nothing is ever read back out. */
final class SaveConnectionCredentials
{
    /** @return list<string> the secret fields this provider uses */
    public static function fieldsFor(Provider $provider): array
    {
        return match ($provider) {
            Provider::Paystack => ['secret_key', 'webhook_signing_secret'],
            Provider::DarajaStk => ['consumer_key', 'consumer_secret', 'passkey', 'transaction_type'],
            Provider::TillManual => [],
        };
    }

    /** @param  array<string, mixed>  $input  only the fields the operator filled in */
    public function handle(ProviderConnection $connection, array $input, int $userId): void
    {
        $allowed = self::fieldsFor($connection->provider);
        if ($allowed === []) {
            throw new RuleViolation('no_credentials', 'This kind of connection has no credentials.', 422);
        }
        $changes = [];
        foreach ($allowed as $field) {
            $value = $input[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $changes[$field] = trim($value);
            }
        }
        if ($changes === []) {
            return;
        }
        $connection->update([
            'credentials' => array_merge($connection->credentials ?? [], $changes),
            // New secrets are untrusted until the connection has been checked again.
            'status' => 'draft', 'verified_at' => null,
        ]);
        Audit::record($userId, 'connection.credentials_changed', 'provider_connection', $connection->id, ['fields' => array_keys($changes)]);
    }
}
