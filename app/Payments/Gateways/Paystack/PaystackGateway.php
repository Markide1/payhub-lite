<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

use App\Models\PaymentAttempt;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\GatewayResult;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Exceptions\RuleViolation;

/** Hosted checkout: initialise, send the payer to Paystack, then verify server-side. */
final class PaystackGateway implements PaymentGateway
{
    public function __construct(private readonly PaystackClient $client) {}

    public function initiate(PaymentAttempt $attempt): GatewayResult
    {
        $payment = $attempt->payment;
        $email = $payment->payer_email;
        if ($email === null || $email === '') {
            throw new RuleViolation('payer_email_required', 'An email address is required to pay with Paystack.', 422);
        }
        $response = $this->client->post('/transaction/initialize', [
            'email' => $email,
            'amount' => PaystackAmount::toProvider((int) $attempt->amount_minor, $this->factor()),
            'currency' => $payment->currency,
            'reference' => $attempt->public_id,
            'callback_url' => url('/pay/'.$payment->public_id.'/return'),
            'metadata' => ['payment_id' => $payment->public_id, 'attempt_id' => $attempt->public_id],
        ]);
        $data = $response['json']['data'] ?? null;
        if ($response['http'] >= 400 || ! is_array($data) || ! is_string($data['authorization_url'] ?? null)) {
            return new GatewayResult(AttemptStatus::Failed, raw: ['init_error' => (string) ($response['json']['message'] ?? 'initialize_failed')]);
        }

        return new GatewayResult(AttemptStatus::PendingPayer, providerReference: $attempt->public_id, raw: [
            'authorization_url' => $data['authorization_url'],
            'access_code' => $data['access_code'] ?? null,
        ]);
    }

    public function verify(PaymentAttempt $attempt): GatewayResult
    {
        if ($attempt->provider_reference === null) {
            return GatewayResult::pending();
        }
        $response = $this->client->get('/transaction/verify/'.rawurlencode($attempt->provider_reference));
        $data = $response['json']['data'] ?? null;
        // Unknown reference (404) means the payer never reached Paystack. That is "not yet", never "failed".
        if ($response['http'] === 404 || ! is_array($data)) {
            return GatewayResult::pending();
        }

        return PaystackStatusMapper::fromVerify($data, $this->factor());
    }

    private function factor(): int
    {
        return max(1, (int) config('payhub.paystack.amount_factor', 1));
    }
}
