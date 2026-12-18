<?php

declare(strict_types=1);

namespace App\Payments\Contracts;

use App\Models\PaymentAttempt;
use App\Payments\Data\GatewayResult;

/** One implementation per provider. Gateways talk to the provider only and never touch payment status. */
interface PaymentGateway
{
    public function initiate(PaymentAttempt $attempt): GatewayResult;

    /** Ask the provider for the truth about this attempt. */
    public function verify(PaymentAttempt $attempt): GatewayResult;
}
