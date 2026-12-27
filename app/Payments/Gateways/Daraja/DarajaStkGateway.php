<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Daraja;

use App\Models\PaymentAttempt;
use App\Models\ProviderConnection;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Data\GatewayResult;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;

/** M-PESA Express (STK push) to a Till or Paybill. Every assumption about Daraja is documented in docs/06. */
final class DarajaStkGateway implements PaymentGateway
{
    public function __construct(private readonly DarajaClient $client, private readonly ProviderConnection $connection) {}

    public function initiate(PaymentAttempt $attempt): GatewayResult
    {
        if ($attempt->phone === null || (int) $attempt->amount_minor % 100 !== 0) {
            throw new RuleViolation('invalid_request', 'A phone number and a whole-shilling amount are required.', 422);
        }
        $response = $this->client->post('/mpesa/stkpush/v1/processrequest', $this->pushBody($attempt));
        $json = $response['json'];
        if ($response['http'] >= 500 && ! isset($json['ResponseCode'])) {
            // The prompt may or may not have been sent. Do not conclude anything.
            throw new ProviderUnavailable('Daraja answered HTTP '.$response['http'].' to the STK push.');
        }
        if ($response['http'] === 200 && (string) ($json['ResponseCode'] ?? '') === '0' && is_string($json['CheckoutRequestID'] ?? null)) {
            return new GatewayResult(AttemptStatus::PendingPayer, providerReference: $json['CheckoutRequestID'], raw: [
                'checkout_request_id' => $json['CheckoutRequestID'],
                'merchant_request_id' => $json['MerchantRequestID'] ?? null,
            ]);
        }

        return new GatewayResult(AttemptStatus::Failed, raw: ['init_error' => mb_substr((string) ($json['errorMessage'] ?? $json['ResponseDescription'] ?? 'push_rejected'), 0, 160)]);
    }

    public function verify(PaymentAttempt $attempt): GatewayResult
    {
        if ($attempt->provider_reference === null) {
            return GatewayResult::pending();   // no prompt reference yet, so nothing to ask about
        }
        $timestamp = DarajaPassword::timestamp(now());
        $response = $this->client->post('/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $this->connection->shortcode,
            'Password' => DarajaPassword::make((string) $this->connection->shortcode, $this->passkey(), $timestamp),
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $attempt->provider_reference,
        ]);
        $callback = $attempt->raw_response['callback'] ?? null;

        return DarajaStatusMapper::fromQuery(
            $response['http'], $response['json'], is_array($callback) ? $callback : null,
            (int) $attempt->amount_minor, $attempt->provider_reference,
        );
    }

    /** @return array<string, mixed> */
    private function pushBody(PaymentAttempt $attempt): array
    {
        $timestamp = DarajaPassword::timestamp(now());
        $shortcode = (string) $this->connection->shortcode;
        $till = $this->connection->till_number;

        return [
            'BusinessShortCode' => $shortcode,
            'Password' => DarajaPassword::make($shortcode, $this->passkey(), $timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => $this->connection->credentials['transaction_type'] ?? ($till ? 'CustomerBuyGoodsOnline' : 'CustomerPayBillOnline'),
            'Amount' => intdiv((int) $attempt->amount_minor, 100),
            'PartyA' => $attempt->phone,
            'PartyB' => $till ?: $shortcode,
            'PhoneNumber' => $attempt->phone,
            'CallBackURL' => url('/hooks/daraja/'.$this->connection->public_id.'/'.$attempt->callback_token.'/stk'),
            'AccountReference' => substr((string) preg_replace('/[^A-Za-z0-9]/', '', $attempt->payment->public_id), -12),
            'TransactionDesc' => 'Payment',
        ];
    }

    private function passkey(): string
    {
        return (string) ($this->connection->credentials['passkey'] ?? '');
    }
}
