<?php

namespace Tests\Support;

use App\Models\Merchant;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\ProviderConnection;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use App\Payments\Enums\Provider;
use Illuminate\Support\Facades\Http;

final class PaystackFixtures
{
    public const SECRET = 'sk_test_abc123';

    public const SIGNING = 'whsec_test_signing';

    public static function connection(?Merchant $m = null, array $o = []): ProviderConnection
    {
        return Make::connection($m ?? Make::merchant(), $o + [
            'provider' => Provider::Paystack, 'status' => 'verified',
            'credentials' => ['secret_key' => self::SECRET, 'webhook_signing_secret' => self::SIGNING],
        ]);
    }

    public static function payment(?ProviderConnection $c = null, array $o = []): Payment
    {
        return Make::payment($c ?? self::connection(), $o + ['payer_email' => 'payer@example.test']);
    }

    /** A payment moved to PENDING with a Paystack checkout attempt the payer has not finished. */
    public static function openAttempt(?Payment $p = null): PaymentAttempt
    {
        $attempt = Make::pendingAttempt($p ?? self::payment());
        $attempt->update(['channel' => Channel::PaystackCheckout, 'provider_reference' => $attempt->public_id, 'status' => AttemptStatus::PendingPayer]);

        return $attempt->refresh();
    }

    /** @return array<string, mixed> */
    public static function verifyBody(string $status, PaymentAttempt $a, ?int $amount = null, string $currency = 'KES'): array
    {
        return ['status' => true, 'message' => 'Verification successful', 'data' => [
            'id' => 4099260516, 'status' => $status, 'reference' => $a->public_id, 'amount' => $amount ?? (int) $a->amount_minor,
            'currency' => $currency, 'channel' => 'mobile_money', 'gateway_response' => 'Successful',
        ]];
    }

    public static function fakeVerify(PaymentAttempt $a, string $status, ?int $amount = null, string $currency = 'KES'): void
    {
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(self::verifyBody($status, $a, $amount, $currency), 200)]);
    }

    /** @return array<string, mixed> */
    public static function chargeSuccess(PaymentAttempt $a): array
    {
        return ['event' => 'charge.success', 'data' => ['id' => 4099260516, 'reference' => $a->public_id, 'status' => 'success', 'amount' => (int) $a->amount_minor, 'currency' => 'KES']];
    }

    public static function sign(string $raw, string $secret = self::SECRET): string
    {
        return hash_hmac('sha512', $raw, $secret);
    }
}
