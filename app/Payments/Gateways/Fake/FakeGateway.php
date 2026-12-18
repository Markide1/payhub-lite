<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Fake;

use App\Models\PaymentAttempt;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\GatewayResult;

/** Scripted gateway for tests and local demos. Results are returned in the order they were queued. */
final class FakeGateway implements PaymentGateway
{
    /** @var list<GatewayResult> */
    private array $queue = [];

    public function willReturn(GatewayResult ...$results): self
    {
        array_push($this->queue, ...$results);

        return $this;
    }

    public function initiate(PaymentAttempt $attempt): GatewayResult
    {
        return $this->next();
    }

    public function verify(PaymentAttempt $attempt): GatewayResult
    {
        return $this->next();
    }

    private function next(): GatewayResult
    {
        return array_shift($this->queue) ?? GatewayResult::pending();
    }
}
