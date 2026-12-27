<?php

use App\Models\PaymentAttempt;
use App\Models\ProviderEvent;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\PhoneHasher;
use App\Webhooks\Inbound\ProcessProviderEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\DarajaFixtures as D;
use Tests\Support\Make;
use Tests\Support\TillFixtures;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payhub.phone_hash_key' => str_repeat('k', 64)]);
});

function sendCallback($attempt, string $body, ?string $token = null)
{
    $c = $attempt->payment->connection;

    return test()->call('POST', '/hooks/daraja/'.$c->public_id.'/'.($token ?? $attempt->callback_token).'/stk', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);
}

function startPrompt($payment, string $phone = '0712 345 678')
{
    return test()->post('/pay/'.$payment->public_id.'/stk', ['phone' => $phone]);
}

it('sends the prompt, records the attempt and moves the payment to pending', function () {
    D::fakeApi();
    $payment = D::payment();

    startPrompt($payment)->assertStatus(303)->assertRedirect('/pay/'.$payment->public_id.'/return');

    $attempt = $payment->attempts()->firstOrFail();
    expect($attempt->status)->toBe(A::PendingPayer);
    expect($attempt->provider_reference)->toBe('ws_CO_TEST1');
    expect($attempt->phone)->toBe('254712345678');
    expect($attempt->callback_token)->toMatch('/^[0-9a-f]{40}$/');
    expect($payment->refresh()->status)->toBe(S::Pending);
    expect($payment->payer_phone)->toBe('254712345678');
});

it('does not send a second prompt within two minutes', function () {
    D::fakeApi();
    $payment = D::payment();

    startPrompt($payment)->assertStatus(303);
    startPrompt($payment)->assertStatus(303);

    expect($payment->attempts()->count())->toBe(1);
    Http::assertSentCount(2);   // token and one push
});

it('refuses a bad number, a closed payment and the wrong method', function () {
    D::fakeApi();
    $payment = D::payment();
    startPrompt($payment, '12345')->assertStatus(422)->assertSee('valid Kenyan mobile number');

    $paid = D::payment();
    $paid->update(['status' => S::Succeeded->value]);
    startPrompt($paid)->assertStatus(409);

    $till = TillFixtures::connection();
    startPrompt(Make::payment($till))->assertStatus(422);
    Http::assertNothingSent();
});

it('limits prompts to one phone number', function () {
    D::fakeApi();
    $payment = D::payment();
    $key = 'stk-phone:'.(new PhoneHasher(str_repeat('k', 64)))->hash('254712345678');
    foreach (range(1, 3) as $i) {
        RateLimiter::hit($key, 600);
    }

    startPrompt($payment)->assertStatus(429);
    Http::assertNothingSent();
});

it('keeps the attempt open when Daraja cannot be reached, because the prompt may have gone out', function () {
    D::fakeApi([D::url('/mpesa/stkpush/v1/processrequest') => Http::response('down', 500)]);
    $payment = D::payment();

    startPrompt($payment)->assertStatus(503);

    expect($payment->attempts()->firstOrFail()->status)->toBe(A::Initiated);
    expect($payment->refresh()->status)->toBe(S::Created);
});

it('fails the attempt when Daraja rejects the push', function () {
    D::fakeApi([D::url('/mpesa/stkpush/v1/processrequest') => Http::response(['errorMessage' => 'Bad Request'], 400)]);
    $payment = D::payment();

    startPrompt($payment)->assertStatus(502);

    expect($payment->attempts()->firstOrFail()->status)->toBe(A::Failed);
});

it('settles the payment from a callback after asking Daraja again', function () {
    D::fakeApi();
    $payment = D::payment();
    startPrompt($payment);
    $attempt = $payment->attempts()->firstOrFail();

    sendCallback($attempt, D::callbackJson())->assertOk()->assertJsonPath('ResultCode', 0);

    expect($payment->refresh()->status)->toBe(S::Succeeded);
    $attempt->refresh();
    expect($attempt->status)->toBe(A::Succeeded);
    expect($attempt->receipt_reference)->toBe('RLK1AB2CD3');
    expect($attempt->raw_response['callback']['phone_masked'])->toBe('2547*****678');
    expect($attempt->success_lock)->toBe($attempt->payment_id);
});

it('does not trust a callback that says success when Daraja says otherwise', function () {
    D::fakeApi([D::url('/mpesa/stkpushquery/v1/query') => Http::response(['ResultCode' => '2001', 'ResultDesc' => 'wrong PIN'], 200)]);
    $payment = D::payment();
    startPrompt($payment);

    sendCallback($payment->attempts()->firstOrFail(), D::callbackJson());

    expect($payment->refresh()->status)->toBe(S::Failed);
});

it('sends a callback amount that differs from the payment to review', function () {
    D::fakeApi();
    $payment = D::payment();
    startPrompt($payment);

    sendCallback($payment->attempts()->firstOrFail(), D::callbackJson(amount: 1400));

    expect($payment->refresh()->status)->toBe(S::RequiresReview);
});

it('treats a payer cancelling as a failed attempt that can be retried', function () {
    D::fakeApi([D::url('/mpesa/stkpushquery/v1/query') => Http::response(['ResultCode' => '1032', 'ResultDesc' => 'cancelled'], 200)]);
    $payment = D::payment();
    startPrompt($payment);
    $attempt = $payment->attempts()->firstOrFail();

    sendCallback($attempt, D::callbackJson(code: 1032));

    expect($attempt->refresh()->status)->toBe(A::CancelledByPayer);
    expect($payment->refresh()->status)->toBe(S::Failed);
});

it('settles from the query alone when the callback never arrives', function () {
    D::fakeApi();
    $attempt = D::openAttempt();
    PaymentAttempt::whereKey($attempt->id)->update(['created_at' => now()->subMinutes(5)]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($attempt->refresh()->status)->toBe(A::Succeeded);
    expect($attempt->raw_response['amount_source'])->toBe('requested');   // no callback, so the amount we asked for is used
    expect($attempt->receipt_reference)->toBeNull();                       // and the receipt stays unknown until the statement shows it
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
});

it('acknowledges but ignores callbacks for unknown connections or tokens', function () {
    Queue::fake();
    $attempt = D::openAttempt();

    sendCallback($attempt, D::callbackJson(), str_repeat('0', 40))->assertOk()->assertJsonPath('ResultCode', 0);
    $this->call('POST', '/hooks/daraja/pcn_doesnotexist/'.$attempt->callback_token.'/stk', [], [], [], [], D::callbackJson())->assertOk();

    expect(ProviderEvent::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('stores a valid callback without the full phone number and queues it once', function () {
    Queue::fake();
    $attempt = D::openAttempt();

    sendCallback($attempt, D::callbackJson())->assertOk();
    sendCallback($attempt, D::callbackJson())->assertOk();

    $event = ProviderEvent::firstOrFail();
    expect(ProviderEvent::count())->toBe(1);
    expect($event->signature_valid)->toBeTrue();
    expect($event->headers['attempt'])->toBe($attempt->public_id);
    expect(str_contains($event->raw_body, '254712345678'))->toBeFalse();
    expect(json_decode($event->raw_body, true))->not->toBeNull();
    Queue::assertPushed(ProcessProviderEvent::class, 1);
});

it('ignores malformed bodies and callbacks from addresses that are not allowed', function () {
    Queue::fake();
    $attempt = D::openAttempt();

    sendCallback($attempt, 'not json')->assertOk();
    config(['payhub.daraja.callback_ips' => ['203.0.113.9']]);
    sendCallback($attempt, D::callbackJson())->assertOk();

    expect(ProviderEvent::where('signature_valid', true)->count())->toBe(0);
    Queue::assertNothingPushed();
});
