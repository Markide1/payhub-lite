<?php

use App\Models\ApiKey;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payhub.phone_hash_key' => str_repeat('k', 64), 'payhub.live_mode_enabled' => false]);
});

function setup3(array $merchant = [], array $connection = []): array
{
    $m = Make::merchant($merchant);
    $c = Make::connection($m, $connection);

    return [$m, $c, Make::apiKey($m)];
}

function body(string $connection, array $over = []): array
{
    return $over + ['amount' => 150000, 'currency' => 'KES', 'connection' => $connection, 'merchant_reference' => 'INV-1'];
}

function headers(string $key, string $idem = 'idem-key-0000000001'): array
{
    return ['Authorization' => 'Bearer '.$key, 'Idempotency-Key' => $idem];
}

it('rejects missing, malformed, unknown and revoked keys', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id))->assertStatus(401)->assertJsonPath('error.code', 'unauthenticated');
    $this->postJson('/api/v1/payments', body($c->public_id), headers('phk_test_'.str_repeat('a', 40)))->assertStatus(401);
    $this->postJson('/api/v1/payments', body($c->public_id), headers('garbage'))->assertStatus(401);

    ApiKey::query()->update(['revoked_at' => now()]);
    $this->postJson('/api/v1/payments', body($c->public_id), headers($key))->assertStatus(401);
});

it('blocks suspended merchants and keys without the scope', function () {
    [$m, $c, $key] = setup3();
    $readOnly = Make::apiKey($m, Mode::Test, ['payments:read']);
    $this->postJson('/api/v1/payments', body($c->public_id), headers($readOnly))->assertStatus(403);
    $this->getJson('/api/v1/payments', ['Authorization' => 'Bearer '.$readOnly])->assertOk();

    $m->update(['status' => 'suspended']);
    $this->postJson('/api/v1/payments', body($c->public_id), headers($key))->assertStatus(403);
});

it('creates a payment and returns the documented shape', function () {
    [$m, $c, $key] = setup3();
    $res = $this->postJson('/api/v1/payments', body($c->public_id, ['description' => 'Jan hosting']), headers($key));

    $res->assertCreated()
        ->assertJsonPath('data.status', 'CREATED')
        ->assertJsonPath('data.amount', 150000)
        ->assertJsonPath('data.currency', 'KES')
        ->assertJsonPath('data.merchant_reference', 'INV-1')
        ->assertJsonPath('data.connection', $c->public_id);
    expect($res->json('data.id'))->toMatch('/^pay_/');
    expect($res->json('data.pay_url'))->toContain('/pay/'.$res->json('data.id'));
    expect(PaymentEvent::where('type', 'created')->count())->toBe(1);
});

it('requires an Idempotency-Key header', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id), ['Authorization' => 'Bearer '.$key])
        ->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');
    $this->postJson('/api/v1/payments', body($c->public_id), headers($key, 'short'))->assertStatus(422);
});

it('replays an identical request and creates only one payment', function () {
    [$m, $c, $key] = setup3();
    $first = $this->postJson('/api/v1/payments', body($c->public_id), headers($key))->assertCreated();
    $second = $this->postJson('/api/v1/payments', body($c->public_id), headers($key))->assertOk()
        ->assertHeader('Idempotent-Replay', 'true');

    expect($second->json('data.id'))->toBe($first->json('data.id'));
    expect(Payment::count())->toBe(1);
});

it('refuses the same key with a different body', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id), headers($key))->assertCreated();
    $this->postJson('/api/v1/payments', body($c->public_id, ['amount' => 200000]), headers($key))
        ->assertStatus(409)->assertJsonPath('error.code', 'idempotency_conflict');
    expect(Payment::count())->toBe(1);
});

it('validates input with field errors', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id, ['amount' => 50, 'currency' => 'USD']), headers($key))
        ->assertStatus(422)->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => ['amount', 'currency']]]);
});

it('only accepts whole shillings on M-PESA connections but allows cents on Paystack', function () {
    [$m, $till, $key] = setup3();
    $this->postJson('/api/v1/payments', body($till->public_id, ['amount' => 150050]), headers($key))
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['amount']]]);

    $paystack = Make::connection($m, ['provider' => Provider::Paystack]);
    $this->postJson('/api/v1/payments', body($paystack->public_id, ['amount' => 150050]), headers($key, 'idem-key-0000000002'))->assertCreated();
});

it('enforces the maximum amount', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id, ['amount' => 15000100]), headers($key))->assertStatus(422);
});

it('keeps live mode closed until it is enabled and the connection is verified', function () {
    $m = Make::merchant();
    $live = Make::connection($m, ['mode' => Mode::Live, 'status' => 'verified']);
    $draft = Make::connection($m, ['mode' => Mode::Live]);
    $key = Make::apiKey($m, Mode::Live);

    $this->postJson('/api/v1/payments', body($live->public_id), headers($key))
        ->assertStatus(403)->assertJsonPath('error.code', 'live_mode_disabled');

    config(['payhub.live_mode_enabled' => true]);
    $this->postJson('/api/v1/payments', body($draft->public_id), headers($key, 'idem-key-0000000002'))->assertStatus(422);
    $this->postJson('/api/v1/payments', body($live->public_id), headers($key, 'idem-key-0000000003'))->assertCreated();
});

it('never lets a key use another merchant or another mode connection', function () {
    [$m, $c, $key] = setup3();
    $other = Make::connection(Make::merchant());
    $live = Make::connection($m, ['mode' => Mode::Live]);

    $this->postJson('/api/v1/payments', body($other->public_id), headers($key))->assertStatus(404)->assertJsonPath('error.code', 'connection_not_found');
    $this->postJson('/api/v1/payments', body($live->public_id), headers($key, 'idem-key-0000000002'))->assertStatus(404);
});

it('applies the return URL allowlist', function () {
    [$m, $c, $key] = setup3(['allowed_return_hosts' => ['shop.example.com']]);
    $this->postJson('/api/v1/payments', body($c->public_id, ['return_url' => 'https://evil.example.com/x']), headers($key))
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['return_url']]]);
    $this->postJson('/api/v1/payments', body($c->public_id, ['return_url' => 'https://shop.example.com/thanks']), headers($key, 'idem-key-0000000002'))->assertCreated();
});

it('rejects bad metadata and bad phone numbers, and stores a normalised phone with a hash', function () {
    [$m, $c, $key] = setup3();
    $this->postJson('/api/v1/payments', body($c->public_id, ['metadata' => ['n' => 5]]), headers($key))->assertStatus(422);
    $this->postJson('/api/v1/payments', body($c->public_id, ['payer' => ['phone' => '12345']]), headers($key, 'idem-key-0000000002'))->assertStatus(422);

    $this->postJson('/api/v1/payments', body($c->public_id, ['payer' => ['phone' => '0712 345 678']]), headers($key, 'idem-key-0000000003'))->assertCreated();
    $p = Payment::latest('id')->first();
    expect($p->payer_phone)->toBe('254712345678');
    expect($p->payer_phone_hash)->toMatch('/^[0-9a-f]{64}$/');
});

it('shows, lists and filters only the key\'s own merchant and mode', function () {
    [$m, $c, $key] = setup3();
    $mine = Make::payment($c, ['merchant_reference' => 'MINE']);
    Make::payment($c, ['merchant_reference' => 'MINE-2']);
    $theirs = Make::payment(Make::connection(Make::merchant()));
    $live = Make::payment(Make::connection($m, ['mode' => Mode::Live]));
    $h = ['Authorization' => 'Bearer '.$key];

    $this->getJson('/api/v1/payments/'.$mine->public_id, $h)->assertOk()->assertJsonPath('data.id', $mine->public_id);
    $this->getJson('/api/v1/payments/'.$theirs->public_id, $h)->assertStatus(404);
    $this->getJson('/api/v1/payments/'.$live->public_id, $h)->assertStatus(404);
    $this->getJson('/api/v1/payments', $h)->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/payments?merchant_reference=MINE', $h)->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/payments?status=succeeded', $h)->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/payments?status=nonsense', $h)->assertStatus(422);
});

it('cancels an open payment once and refuses a second cancel', function () {
    [$m, $c, $key] = setup3();
    $p = Make::payment($c);
    $h = ['Authorization' => 'Bearer '.$key];

    $this->postJson("/api/v1/payments/{$p->public_id}/cancel", [], $h)->assertOk()->assertJsonPath('data.status', 'CANCELLED');
    $this->postJson("/api/v1/payments/{$p->public_id}/cancel", [], $h)->assertStatus(409)->assertJsonPath('error.code', 'invalid_state');
});
