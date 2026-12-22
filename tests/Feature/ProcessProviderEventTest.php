<?php

use App\Models\PaymentEvent;
use App\Models\ProviderEvent;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Webhooks\Inbound\ProcessProviderEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\PaystackFixtures as F;

uses(RefreshDatabase::class);

function storedEvent($attempt, ?array $payload = null, bool $valid = true, string $status = 'received'): ProviderEvent
{
    $payload ??= F::chargeSuccess($attempt);

    return ProviderEvent::create([
        'provider_connection_id' => $attempt->provider_connection_id, 'provider' => 'paystack',
        'event_type' => $payload['event'], 'dedupe_key' => hash('sha256', uniqid('', true)), 'signature_valid' => $valid,
        'raw_body' => json_encode($payload), 'status' => $status, 'received_at' => now(),
    ]);
}

function process(ProviderEvent $e): void
{
    app()->call([new ProcessProviderEvent($e->id), 'handle']);
}

it('verifies with Paystack and settles the payment exactly once', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'success');
    $event = storedEvent($attempt);

    process($event);
    process($event);   // a retry or duplicate dispatch

    expect($event->refresh()->status)->toBe('processed');
    expect($attempt->refresh()->status)->toBe(A::Succeeded);
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
    expect(PaymentEvent::where('to_status', 'SUCCEEDED')->count())->toBe(1);
    Http::assertSentCount(1);
});

it('does not trust the callback: a callback saying success with a failed verification fails the payment', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'failed');

    process(storedEvent($attempt));

    expect($attempt->refresh()->status)->toBe(A::Failed);
    expect($attempt->payment->refresh()->status)->toBe(S::Failed);
});

it('sends a verified amount mismatch to review', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'success', 100000);

    process(storedEvent($attempt));

    expect($attempt->refresh()->status)->toBe(A::Review);
    expect($attempt->payment->refresh()->status)->toBe(S::RequiresReview);
});

it('ignores events for charges we did not start and event types we do not use', function () {
    Http::fake();
    $attempt = F::openAttempt();
    $stranger = F::chargeSuccess($attempt);
    $stranger['data']['reference'] = 'someone-elses-reference';
    $other = ['event' => 'transfer.success', 'data' => ['reference' => $attempt->public_id]];

    foreach ([$stranger, $other] as $payload) {
        $event = storedEvent($attempt, $payload);
        process($event);
        expect($event->refresh()->status)->toBe('ignored');
    }
    Http::assertNothingSent();
    expect($attempt->refresh()->status)->toBe(A::PendingPayer);
});

it('never processes an event whose signature was invalid', function () {
    Http::fake();
    $attempt = F::openAttempt();
    $event = storedEvent($attempt, null, false, 'ignored');

    process($event);

    Http::assertNothingSent();
    expect($attempt->refresh()->status)->toBe(A::PendingPayer);
});

it('keeps the event retryable when Paystack cannot be reached', function () {
    $attempt = F::openAttempt();
    $event = storedEvent($attempt);
    Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()
        ->push('down', 500)
        ->push(F::verifyBody('success', $attempt), 200)]);

    expect(fn () => process($event))->toThrow(ProviderUnavailable::class);
    expect($event->refresh()->status)->toBe('failed');
    expect($attempt->refresh()->status)->toBe(A::PendingPayer);

    process($event);

    expect($event->refresh()->status)->toBe('processed');
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
});
