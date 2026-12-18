<?php

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\PaymentEvent;
use App\Models\ProviderConnection;
use App\Models\ProviderEvent;
use App\Models\WebhookEndpoint;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\Mode;
use App\Payments\Services\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Make;

uses(RefreshDatabase::class);

it('stores provider credentials encrypted and hides them from serialisation', function () {
    $conn = Make::connection(Make::merchant(), ['credentials' => ['secret_key' => 'sk_test_abc123']]);

    expect(DB::table('provider_connections')->where('id', $conn->id)->value('credentials'))->not->toContain('sk_test_abc123');
    expect(ProviderConnection::find($conn->id)->credentials['secret_key'])->toBe('sk_test_abc123');
    expect(array_key_exists('credentials', $conn->toArray()))->toBeFalse();
    expect($conn->toJson())->not->toContain('sk_test_abc123');
});

it('encrypts webhook secrets and hides them', function () {
    $m = Make::merchant();
    $e = WebhookEndpoint::create(['merchant_id' => $m->id, 'mode' => Mode::Test, 'url' => 'https://x.test/h', 'secret' => 'whsec_plain']);

    expect(DB::table('webhook_endpoints')->where('id', $e->id)->value('secret'))->not->toContain('whsec_plain');
    expect($e->toJson())->not->toContain('whsec_plain');
});

it('hides api key hashes and raw provider bodies', function () {
    $m = Make::merchant();
    $k = ApiKeyGenerator::generate(Mode::Test);
    $key = ApiKey::create(['merchant_id' => $m->id, 'mode' => Mode::Test, 'name' => 'ci', 'prefix' => $k['prefix'], 'key_hash' => $k['hash']]);
    $ev = ProviderEvent::create([
        'provider_connection_id' => Make::connection($m)->id, 'provider' => 'paystack', 'event_type' => 'x',
        'dedupe_key' => str_repeat('b', 64), 'raw_body' => '{"secret":"body"}', 'received_at' => now(),
    ]);

    expect(array_key_exists('key_hash', $key->toArray()))->toBeFalse();
    expect(array_key_exists('raw_body', $ev->toArray()))->toBeFalse();
});

it('generates prefixed public ids of length 30', function () {
    $m = Make::merchant();
    $conn = Make::connection($m);
    $p = Make::payment($conn);
    $a = Make::attempt($p);

    expect($m->public_id)->toMatch('/^mer_[0-9a-hjkmnp-tv-z]{26}$/');
    expect($conn->public_id)->toMatch('/^pcn_[0-9a-hjkmnp-tv-z]{26}$/');
    expect($p->public_id)->toMatch('/^pay_[0-9a-hjkmnp-tv-z]{26}$/');
    expect($a->public_id)->toMatch('/^att_[0-9a-hjkmnp-tv-z]{26}$/');
});

it('keeps audit rows append-only', function () {
    $p = Make::payment(Make::connection(Make::merchant()));
    $event = PaymentEvent::create(['payment_id' => $p->id, 'type' => 'note', 'actor_type' => ActorType::System]);
    $log = AuditLog::create(['action' => 'test']);

    expect(fn () => $event->update(['type' => 'edited']))->toThrow(LogicException::class);
    expect(fn () => $event->delete())->toThrow(LogicException::class);
    expect(fn () => $log->update(['action' => 'edited']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
});
