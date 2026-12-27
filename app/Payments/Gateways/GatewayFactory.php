<?php

declare(strict_types=1);

namespace App\Payments\Gateways;

use App\Models\ProviderConnection;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\Daraja\DarajaClient;
use App\Payments\Gateways\Daraja\DarajaStkGateway;
use App\Payments\Gateways\Paystack\PaystackClient;
use App\Payments\Gateways\Paystack\PaystackGateway;

final class GatewayFactory
{
    public function for(ProviderConnection $connection): PaymentGateway
    {
        return match ($connection->provider) {
            Provider::Paystack => new PaystackGateway(PaystackClient::for($connection)),
            Provider::DarajaStk => new DarajaStkGateway(DarajaClient::for($connection), $connection),
            default => throw new RuleViolation('method_unavailable', 'This payment method is not available yet.', 422),
        };
    }
}
