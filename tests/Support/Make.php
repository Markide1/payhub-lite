<?php

namespace Tests\Support;

use App\Models\Merchant;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\ProviderConnection;
use App\Payments\Enums\Channel;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;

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
}
