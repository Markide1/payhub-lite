<?php

use App\Models\ProviderEvent;
use App\Payments\Enums\Mode;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

it('refuses a payment whose connection belongs to another merchant', function () {
    $conn = Make::connection(Make::merchant());
    $other = Make::merchant();

    expect(fn () => Make::payment($conn, ['merchant_id' => $other->id]))->toThrow(QueryException::class);
});

it('refuses a live payment on a test connection', function () {
    $conn = Make::connection(Make::merchant(), ['mode' => Mode::Test]);

    expect(fn () => Make::payment($conn, ['mode' => Mode::Live]))->toThrow(QueryException::class);
});

it('enforces idempotency keys per merchant and mode, and allows many null keys', function () {
    $m = Make::merchant();
    $test = Make::connection($m, ['mode' => Mode::Test]);
    $live = Make::connection($m, ['mode' => Mode::Live]);

    Make::payment($test, ['idempotency_key' => 'key-1']);
    expect(fn () => Make::payment($test, ['idempotency_key' => 'key-1']))->toThrow(QueryException::class);
    expect(Make::payment($live, ['idempotency_key' => 'key-1']))->not->toBeNull();

    Make::payment($test);
    expect(Make::payment($test))->not->toBeNull();
});

it('rejects non-positive amounts at the database level', function () {
    $conn = Make::connection(Make::merchant());

    expect(fn () => Make::payment($conn, ['amount_minor' => 0]))->toThrow(QueryException::class);
});

it('allows only one succeeded attempt per payment', function () {
    $payment = Make::payment(Make::connection(Make::merchant()));

    Make::attempt($payment, ['success_lock' => $payment->id]);
    expect(fn () => Make::attempt($payment, ['success_lock' => $payment->id]))->toThrow(QueryException::class);
    // attempts that did not succeed are unlimited
    Make::attempt($payment);
    expect(Make::attempt($payment))->not->toBeNull();
});

it('rejects a success lock that points at another payment', function () {
    $conn = Make::connection(Make::merchant());
    $one = Make::payment($conn);
    $two = Make::payment($conn);

    expect(fn () => Make::attempt($one, ['success_lock' => $two->id]))->toThrow(QueryException::class);
});

it('keeps provider references unique per connection only', function () {
    $m = Make::merchant();
    $c1 = Make::connection($m);
    $c2 = Make::connection($m);
    $p1 = Make::payment($c1);
    $p2 = Make::payment($c2);

    Make::attempt($p1, ['provider_reference' => 'REF1']);
    expect(fn () => Make::attempt($p1, ['provider_reference' => 'REF1']))->toThrow(QueryException::class);
    expect(Make::attempt($p2, ['provider_reference' => 'REF1']))->not->toBeNull();
});

it('deduplicates inbox events per connection', function () {
    $conn = Make::connection(Make::merchant());
    $row = [
        'provider_connection_id' => $conn->id, 'provider' => 'paystack', 'event_type' => 'charge.success',
        'dedupe_key' => str_repeat('a', 64), 'raw_body' => '{}', 'received_at' => now(),
    ];
    ProviderEvent::create($row);

    expect(fn () => ProviderEvent::create($row))->toThrow(QueryException::class);
});
