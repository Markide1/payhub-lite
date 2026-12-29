<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\ProviderConnection;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\Daraja\DarajaClient;
use App\Payments\Gateways\Paystack\PaystackClient;
use App\Payments\Services\Audit;

/** Makes one harmless call with the stored credentials, to learn whether they work. */
final class VerifyConnection
{
    /** @return array{ok: bool, message: string} */
    public function handle(ProviderConnection $connection, int $userId): array
    {
        try {
            $result = match ($connection->provider) {
                Provider::Paystack => $this->paystack($connection),
                Provider::DarajaStk => $this->daraja($connection),
                Provider::TillManual => $connection->till_number
                    ? ['ok' => true, 'message' => 'A Till number is set. Matching is checked against statements, not live.']
                    : ['ok' => false, 'message' => 'Set the Till number first.'],
            };
        } catch (RuleViolation $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        } catch (ProviderUnavailable $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }
        if ($result['ok']) {
            $connection->update(['status' => 'verified', 'verified_at' => now()]);
        }
        Audit::record($userId, $result['ok'] ? 'connection.verified' : 'connection.verification_failed', 'provider_connection', $connection->id, ['message' => $result['message']]);

        return $result;
    }

    /** @return array{ok: bool, message: string} */
    private function paystack(ProviderConnection $connection): array
    {
        // A reference that cannot exist: a good key answers "not found", a bad key answers "unauthorised".
        $response = PaystackClient::for($connection)->get('/transaction/verify/payhub-connection-check');
        if (in_array($response['http'], [401, 403], true)) {
            return ['ok' => false, 'message' => 'Paystack rejected the secret key.'];
        }

        return ['ok' => true, 'message' => 'Paystack accepted the secret key.'];
    }

    /** @return array{ok: bool, message: string} */
    private function daraja(ProviderConnection $connection): array
    {
        DarajaClient::for($connection)->checkCredentials();

        return ['ok' => true, 'message' => 'Daraja issued an access token for these credentials.'];
    }
}
