<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\PaymentAttempt;
use App\Payments\Enums\ApplyOutcome;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Gateways\GatewayFactory;

/** Ask the provider what really happened to an attempt, then apply the answer. Used by hooks, the return page and the scheduler. */
final class ReconcileAttempt
{
    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly ApplyProviderResult $apply,
    ) {}

    /** Returns null when the provider could not be reached: nothing was concluded and nothing changed. */
    public function handle(PaymentAttempt $attempt): ?ApplyOutcome
    {
        if ($attempt->status->isTerminal()) {
            return ApplyOutcome::AlreadyFinal;
        }
        $gateway = $this->gateways->for($attempt->connection);
        try {
            $result = $gateway->verify($attempt);
        } catch (ProviderUnavailable) {
            return null;
        }

        return $this->apply->handle($attempt, $result);
    }
}
