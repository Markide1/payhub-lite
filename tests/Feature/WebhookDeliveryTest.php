<?php

use App\Models\WebhookDelivery;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\Mode;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\StateMachine;
use App\Webhooks\Outbound\DeliverWebhook;
use App\Webhooks\Outbound\OutboundSigner;
use App\Webhooks\Outbound\UrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Never touch real DNS in tests.
    app()->instance(UrlGuard::class, new UrlGuard(fn () => ['93.184.216.34']));
});

function succeedPayment($payment)
{
    $sm = new StateMachine;
    $payment = $sm->transition($payment, S::Pending, TransitionContext::system());

    return $sm->transition($payment, S::Succeeded, TransitionContext::provider());
}

function deliveryFor(array $endpointOver = [], array $deliveryOver = []): WebhookDelivery
{
    Queue::fake();
    $m = Make::merchant();
    Make::endpoint($m, $endpointOver);
    succeedPayment(Make::payment(Make::connection($m)));

    $delivery = WebhookDelivery::firstOrFail();
    $delivery->update($deliveryOver);

    return $delivery->refresh();
}

function run(WebhookDelivery $d): void
{
    (new DeliverWebhook($d->id))->handle(app(UrlGuard::class));
}

it('queues a delivery only for outcomes, enabled endpoints, the same merchant and mode, and subscribed events', function () {
    Queue::fake();
    $m = Make::merchant();
    $other = Make::merchant();
    Make::endpoint($m);
    Make::endpoint($m, ['enabled' => false]);
    Make::endpoint($m, ['mode' => Mode::Live]);
    Make::endpoint($m, ['events' => ['payment.failed']]);
    Make::endpoint($other);

    $payment = Make::payment(Make::connection($m));
    $sm = new StateMachine;
    $payment = $sm->transition($payment, S::Pending, TransitionContext::system());
    expect(WebhookDelivery::count())->toBe(0);   // progress states are silent

    $sm->transition($payment, S::Succeeded, TransitionContext::provider());

    expect(WebhookDelivery::count())->toBe(1);
    $d = WebhookDelivery::first();
    expect($d->event_type)->toBe('payment.succeeded');
    expect($d->event_id)->toMatch('/^evt_/');
    expect($d->payload['data']['payment']['status'])->toBe('SUCCEEDED');
    Queue::assertPushed(DeliverWebhook::class, 1);
});

it('delivers a correctly signed request and marks the delivery delivered', function () {
    Http::fake(['*' => Http::response('ok', 200)]);
    $d = deliveryFor();

    run($d);

    $d->refresh();
    expect($d->status)->toBe('delivered');
    expect($d->attempts)->toBe(1);
    Http::assertSent(function ($request) use ($d) {
        $sig = $request->header('Payhub-Signature')[0] ?? '';

        return $request->url() === 'https://hooks.example.test/payhub'
            && ($request->header('Payhub-Event-Id')[0] ?? null) === $d->event_id
            && OutboundSigner::verify('whsec_test_secret', $request->body(), $sig, time());
    });
});

it('schedules a retry after a failure and goes dead after the eighth attempt', function () {
    Http::fake(['*' => Http::response('nope', 500)]);
    $d = deliveryFor();

    run($d);
    $d->refresh();
    expect($d->status)->toBe('failed');
    expect($d->last_http_status)->toBe(500);
    expect($d->next_attempt_at->between(now()->addSeconds(50), now()->addSeconds(70)))->toBeTrue();

    $d->update(['attempts' => 7, 'next_attempt_at' => now()->subSecond()]);
    run($d->refresh());
    expect($d->refresh()->status)->toBe('dead');
    expect($d->next_attempt_at)->toBeNull();
});

it('does not send before the retry time and never sends the same delivery twice at once', function () {
    Http::fake(['*' => Http::response('nope', 500)]);
    $d = deliveryFor();

    run($d);   // first attempt, fails, retry in 60s
    run($d);   // not due yet
    Http::assertSentCount(1);

    $d->refresh()->update(['next_attempt_at' => now()->subSecond()]);
    run($d);
    Http::assertSentCount(2);
});

it('refuses unsafe destinations without sending anything', function () {
    Http::fake();
    app()->instance(UrlGuard::class, new UrlGuard(fn () => ['169.254.169.254']));
    $d = deliveryFor();

    run($d);

    Http::assertNothingSent();
    expect($d->refresh()->status)->toBe('failed');
    expect($d->last_error)->toContain('non-public');
});

it('marks deliveries to a disabled endpoint dead', function () {
    Http::fake();
    $d = deliveryFor();
    $d->endpoint->update(['enabled' => false]);

    run($d);

    Http::assertNothingSent();
    expect($d->refresh()->status)->toBe('dead');
});
