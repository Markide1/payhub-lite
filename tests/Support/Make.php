<?php

namespace Tests\Support;

use App\Models\ApiKey;
use App\Models\Merchant;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\ProviderConnection;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;
use App\Payments\Enums\Mode;
use App\Payments\Enums\PaymentStatus;
use App\Payments\Enums\Provider;
use App\Payments\Services\ApiKeyGenerator;
use App\Payments\Services\StateMachine;

/** Small factory helpers for tests. */
final class Make
{
    private static int $n = 0;

    public static function merchant(array $o = []): Merchant
    {
        self::$n++;

        return Merchant::create($o + ['name' => 'Merchant '.self::$n, 'contact_email' => 'm'.self::$n.'@example.test']);
    }

    public static function connection(Merchant $m, array $o = []): ProviderConnection
    {
        self::$n++;

        return ProviderConnection::create($o + [
            'merchant_id' => $m->id, 'mode' => Mode::Test, 'provider' => Provider::TillManual, 'label' => 'conn '.self::$n,
        ]);
    }

    public static function payment(ProviderConnection $c, array $o = []): Payment
    {
        $p = Payment::create($o + [
            'merchant_id' => $c->merchant_id, 'mode' => $c->mode, 'provider_connection_id' => $c->id,
            'amount_minor' => 150000, 'currency' => 'KES', 'expires_at' => now()->addMinutes(30),
        ]);

        return $p->refresh();
    }

    public static function attempt(Payment $p, array $o = []): PaymentAttempt
    {
        return PaymentAttempt::create($o + [
            'payment_id' => $p->id, 'provider_connection_id' => $p->provider_connection_id,
            'channel' => Channel::TillManual, 'amount_minor' => $p->amount_minor,
        ])->refresh();
    }

    /** A payment already moved to PENDING with one attempt waiting for the payer. */
    public static function pendingAttempt(?Payment $payment = null): PaymentAttempt
    {
        $payment ??= self::payment(self::connection(self::merchant()));
        if ($payment->status === PaymentStatus::Created) {
            (new StateMachine)->transition($payment, PaymentStatus::Pending, TransitionContext::system());
        }

        return self::attempt($payment->refresh(), ['status' => AttemptStatus::PendingPayer]);
    }

    /** Creates an API key and returns the plain key (shown once, as in production). */
    public static function apiKey(Merchant $m, Mode $mode = Mode::Test, ?array $scopes = null): string
    {
        $k = ApiKeyGenerator::generate($mode);
        ApiKey::create([
            'merchant_id' => $m->id, 'mode' => $mode, 'name' => 'test key',
            'prefix' => $k['prefix'], 'key_hash' => $k['hash'], 'scopes' => $scopes,
        ]);

        return $k['key'];
    }

    public static function endpoint(Merchant $m, array $o = []): WebhookEndpoint
    {
        return WebhookEndpoint::create($o + [
            'merchant_id' => $m->id, 'mode' => Mode::Test, 'url' => 'https://hooks.example.test/payhub',
            'secret' => 'whsec_test_secret', 'enabled' => true,
        ]);
    }

    public static function user(): User
    {
        return User::factory()->create();
    }
}
