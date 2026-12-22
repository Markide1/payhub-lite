<?php

use App\Models\ProviderEvent;
use App\Webhooks\Inbound\ProcessProviderEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Make;
use Tests\Support\PaystackFixtures as F;

uses(RefreshDatabase::class);

function hook(string $connectionId, string $raw, array $server = [])
{
    return test()->call('POST', "/hooks/paystack/{$connectionId}", [], [], [], ['CONTENT_TYPE' => 'application/json'] + $server, $raw);
}

function legacy(string $raw, string $secret = F::SECRET): array
{
    return ['HTTP_X_PAYSTACK_SIGNATURE' => F::sign($raw, $secret)];
}

it('returns 404 for unknown connections and for connections of another provider', function () {
    Queue::fake();
    hook('pcn_doesnotexist', '{}')->assertNotFound();
    $till = Make::connection(Make::merchant());
    hook($till->public_id, '{}', legacy('{}'))->assertNotFound();
    expect(ProviderEvent::count())->toBe(0);
});

it('stores a forged event as ignored, answers 401 and queues nothing', function () {
    Queue::fake();
    $attempt = F::openAttempt();
    $raw = json_encode(F::chargeSuccess($attempt));

    hook($attempt->connection->public_id, $raw, ['HTTP_X_PAYSTACK_SIGNATURE' => 'bad'])->assertStatus(401);

    $event = ProviderEvent::firstOrFail();
    expect($event->signature_valid)->toBeFalse();
    expect($event->status)->toBe('ignored');
    Queue::assertNothingPushed();
});

it('stores a genuine event, answers 200 and queues processing', function () {
    Queue::fake();
    $attempt = F::openAttempt();
    $raw = json_encode(F::chargeSuccess($attempt));

    hook($attempt->connection->public_id, $raw, legacy($raw))->assertOk();

    $event = ProviderEvent::firstOrFail();
    expect($event->signature_valid)->toBeTrue();
    expect($event->event_type)->toBe('charge.success');
    expect($event->status)->toBe('received');
    Queue::assertPushed(ProcessProviderEvent::class, 1);
});

it('accepts the timestamped signature when a signing secret is set', function () {
    Queue::fake();
    $attempt = F::openAttempt();
    $raw = json_encode(F::chargeSuccess($attempt));
    $t = time();
    $sig = "t={$t},v1=".hash_hmac('sha512', $t.'.'.$raw, F::SIGNING);

    hook($attempt->connection->public_id, $raw, ['HTTP_PAYSTACK_SIGNATURE' => $sig])->assertOk();

    Queue::assertPushed(ProcessProviderEvent::class, 1);
});

it('acknowledges a repeated delivery without storing or queuing it twice', function () {
    Queue::fake();
    $attempt = F::openAttempt();
    $raw = json_encode(F::chargeSuccess($attempt));

    hook($attempt->connection->public_id, $raw, legacy($raw))->assertOk();
    hook($attempt->connection->public_id, $raw, legacy($raw))->assertOk();

    expect(ProviderEvent::count())->toBe(1);
    Queue::assertPushed(ProcessProviderEvent::class, 1);
});

it('does not let a forged copy block the genuine event with the same content', function () {
    Queue::fake();
    $attempt = F::openAttempt();
    $raw = json_encode(F::chargeSuccess($attempt));

    hook($attempt->connection->public_id, $raw, ['HTTP_X_PAYSTACK_SIGNATURE' => 'forged'])->assertStatus(401);
    hook($attempt->connection->public_id, $raw, legacy($raw))->assertOk();

    expect(ProviderEvent::count())->toBe(2);
    Queue::assertPushed(ProcessProviderEvent::class, 1);
});

it('rejects oversized bodies', function () {
    Queue::fake();
    $conn = F::connection();

    hook($conn->public_id, str_repeat('a', 1_000_001), legacy('x'))->assertStatus(413);
    expect(ProviderEvent::count())->toBe(0);
});
