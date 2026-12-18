<?php

use App\Models\Payment;
use App\Models\WebhookDelivery;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\StateMachine;
use App\Webhooks\Outbound\DeliverWebhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Make;

uses(RefreshDatabase::class);

function paymentExpiring(string $minutesAgo, ?S $status = null): Payment
{
    $p = Make::payment(Make::connection(Make::merchant()));
    if ($status === S::Pending) {
        (new StateMachine)->transition($p, S::Pending, TransitionContext::system());
    }
    Payment::whereKey($p->id)->update(['expires_at' => now()->subMinutes((int) $minutesAgo)]);

    return $p->refresh();
}

it('expires created payments past their expiry', function () {
    $due = paymentExpiring('5');
    $future = paymentExpiring('-5');

    $this->artisan('payments:expire')->assertSuccessful();

    expect($due->refresh()->status)->toBe(S::Expired);
    expect($future->refresh()->status)->toBe(S::Created);
});

it('gives pending payments a grace period before expiring them', function () {
    config(['payhub.expiry_grace_minutes' => 10]);
    $inGrace = paymentExpiring('5', S::Pending);
    $pastGrace = paymentExpiring('15', S::Pending);

    $this->artisan('payments:expire')->assertSuccessful();

    expect($inGrace->refresh()->status)->toBe(S::Pending);
    expect($pastGrace->refresh()->status)->toBe(S::Expired);
});

it('never touches succeeded payments', function () {
    $p = paymentExpiring('30', S::Pending);
    (new StateMachine)->transition($p, S::Succeeded, TransitionContext::provider());

    $this->artisan('payments:expire')->assertSuccessful();

    expect($p->refresh()->status)->toBe(S::Succeeded);
});

it('queues only deliveries that are due', function () {
    Queue::fake();
    $m = Make::merchant();
    $endpoint = Make::endpoint($m);
    $row = fn (string $status, $when) => WebhookDelivery::create([
        'webhook_endpoint_id' => $endpoint->id, 'event_id' => 'evt_'.strtolower(Str::ulid()),
        'event_type' => 'payment.succeeded', 'payload' => [], 'status' => $status, 'next_attempt_at' => $when,
    ]);
    $row('pending', now()->subMinute());
    $row('failed', now()->subSecond());
    $row('failed', now()->addHour());
    $row('delivered', now()->subMinute());
    $row('dead', null);

    $this->artisan('webhooks:dispatch')->assertSuccessful();

    Queue::assertPushed(DeliverWebhook::class, 2);
});
