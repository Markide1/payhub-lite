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

final class DarajaFixtures
{
    public const BASE = 'sandbox.safaricom.co.ke';

    public static function connection(?Merchant $m = null, array $o = []): ProviderConnection
    {
        return Make::connection($m ?? Make::merchant(), $o + [
            'provider' => Provider::DarajaStk, 'status' => 'verified', 'shortcode' => '174379', 'till_number' => '5123456',
            'credentials' => ['consumer_key' => 'ck_test', 'consumer_secret' => 'cs_test', 'passkey' => 'pk_test'],
        ]);
    }

    public static function payment(?ProviderConnection $c = null, array $o = []): Payment
    {
        return Make::payment($c ?? self::connection(), $o);
    }

    /** An attempt whose prompt has been sent and is waiting for the payer. */
    public static function openAttempt(?Payment $p = null, array $o = []): PaymentAttempt
    {
        $attempt = Make::pendingAttempt($p ?? self::payment());
        $attempt->update($o + [
            'channel' => Channel::DarajaStk, 'phone' => '254712345678', 'callback_token' => bin2hex(random_bytes(20)),
            'provider_reference' => 'ws_CO_TEST1', 'status' => AttemptStatus::PendingPayer,
        ]);

        return $attempt->refresh();
    }

    /** Fakes token, push and query. Pass overrides keyed by URL pattern, for example self::url('/mpesa/stkpushquery/v1/query'). */
    public static function fakeApi(array $override = []): void
    {
        Http::fake($override + [
            self::url('/oauth/v1/generate*') => Http::response(['access_token' => 'tok-1', 'expires_in' => '3599'], 200),
            self::url('/mpesa/stkpush/v1/processrequest') => Http::response([
                'MerchantRequestID' => 'mr-1', 'CheckoutRequestID' => 'ws_CO_TEST1', 'ResponseCode' => '0',
                'ResponseDescription' => 'Success. Request accepted for processing', 'CustomerMessage' => 'Success',
            ], 200),
            self::url('/mpesa/stkpushquery/v1/query') => Http::response(['ResponseCode' => '0', 'ResultCode' => '0', 'ResultDesc' => 'The service request is processed successfully.'], 200),
        ]);
    }

    public static function url(string $path): string
    {
        return self::BASE.$path;
    }

    public static function callbackJson(string $checkoutId = 'ws_CO_TEST1', int $code = 0, int $amount = 1500, string $receipt = 'RLK1AB2CD3'): string
    {
        $items = $code === 0 ? ['CallbackMetadata' => ['Item' => [
            ['Name' => 'Amount', 'Value' => $amount], ['Name' => 'MpesaReceiptNumber', 'Value' => $receipt],
            ['Name' => 'TransactionDate', 'Value' => 20261220140311], ['Name' => 'PhoneNumber', 'Value' => 254712345678],
        ]]] : [];

        return (string) json_encode(['Body' => ['stkCallback' => [
            'MerchantRequestID' => 'mr-1', 'CheckoutRequestID' => $checkoutId, 'ResultCode' => $code,
            'ResultDesc' => $code === 0 ? 'The service request is processed successfully.' : 'Request cancelled by user',
        ] + $items]]);
    }
}
