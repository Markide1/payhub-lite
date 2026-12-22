<?php

use App\Models\Payment;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Make;
use Tests\Support\PaystackFixtures as F;

uses(RefreshDatabase::class);

function fakeInitialize(string $url = 'https://checkout.paystack.com/abc123'): void
{
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => [
        'authorization_url' => $url, 'access_code' => 'abc123', 'reference' => 'x',
    ]], 200)]);
}

it('shows a pay button for a payable Paystack payment', function () {
    $p = F::payment();

    $this->get('/pay/'.$p->public_id)->assertOk()->assertSee('Pay securely')->assertDontSee('name="email"', false);
});

it('asks for an email when the payment has none', function () {
    $p = F::payment(null, ['payer_email' => null]);

    $this->get('/pay/'.$p->public_id)->assertOk()->assertSee('name="email"', false);
});

it('starts checkout, redirects to Paystack and moves the payment to pending', function () {
    fakeInitialize();
    $p = F::payment(null, ['payer_email' => null]);

    $this->post('/pay/'.$p->public_id.'/checkout', ['email' => 'buyer@example.test'])
        ->assertStatus(303)->assertRedirect('https://checkout.paystack.com/abc123');

    $attempt = $p->attempts()->firstOrFail();
    expect($attempt->status)->toBe(A::PendingPayer);
    expect($attempt->provider_reference)->toBe($attempt->public_id);
    expect($attempt->raw_response['authorization_url'])->toBe('https://checkout.paystack.com/abc123');
    expect($p->refresh()->status)->toBe(S::Pending);
    expect($p->payer_email)->toBe('buyer@example.test');
});

it('reuses an open checkout instead of creating another attempt', function () {
    fakeInitialize();
    $p = F::payment();

    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(303);
    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(303)->assertRedirect('https://checkout.paystack.com/abc123');

    expect($p->attempts()->count())->toBe(1);
    Http::assertSentCount(1);
});

it('refuses a missing or invalid email', function () {
    Http::fake();
    $p = F::payment(null, ['payer_email' => null]);

    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(422)->assertSee('Enter an email address');
    $this->post('/pay/'.$p->public_id.'/checkout', ['email' => 'not-an-email'])->assertStatus(422);
    Http::assertNothingSent();
    expect($p->attempts()->count())->toBe(0);
});

it('refuses payments that are closed, expired or not Paystack', function () {
    Http::fake();
    $done = F::openAttempt()->payment;
    Payment::whereKey($done->id)->update(['status' => S::Succeeded->value]);
    $expired = F::payment(null, ['expires_at' => now()->subMinute()]);
    $till = Make::payment(Make::connection(Make::merchant()), ['payer_email' => 'a@example.test']);

    $this->post('/pay/'.$done->public_id.'/checkout')->assertStatus(409)->assertSee('can no longer be paid');
    $this->post('/pay/'.$expired->public_id.'/checkout')->assertStatus(409);
    $this->post('/pay/'.$till->public_id.'/checkout')->assertStatus(422);
    Http::assertNothingSent();
});

it('tells the payer when the provider is down and leaves the payment retryable', function () {
    Http::fake(['*' => Http::response('down', 503)]);
    $p = F::payment();

    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(503)->assertSee('not reachable');

    expect($p->attempts()->firstOrFail()->status)->toBe(A::Failed);
    expect($p->refresh()->status)->toBe(S::Created);
});

it('reports a provider rejection as a bad gateway', function () {
    Http::fake(['*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
    $p = F::payment();

    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(502);

    expect($p->attempts()->firstOrFail()->status)->toBe(A::Failed);
});

it('lets a failed payment try again, but only three times', function () {
    fakeInitialize();
    $p = F::payment();
    foreach (range(1, 3) as $i) {
        Make::attempt($p, ['status' => A::Failed]);
    }
    Payment::whereKey($p->id)->update(['status' => S::Failed->value]);

    $this->post('/pay/'.$p->public_id.'/checkout')->assertStatus(429);
    Http::assertNothingSent();

    $other = F::payment();
    Make::attempt($other, ['status' => A::Failed]);
    Payment::whereKey($other->id)->update(['status' => S::Failed->value]);
    $this->post('/pay/'.$other->public_id.'/checkout')->assertStatus(303);
    expect($other->refresh()->status)->toBe(S::Pending);
});

it('confirms the payment with Paystack when the payer returns, ignoring the query string', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'success');

    $this->get('/pay/'.$attempt->payment->public_id.'/return?status=failed&reference=forged')
        ->assertOk()->assertSee('Payment received');

    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
});

it('keeps refreshing the return page while the payment is still pending', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'abandoned');

    $this->get('/pay/'.$attempt->payment->public_id.'/return')
        ->assertOk()->assertSee('Confirming your payment')->assertSee('http-equiv="refresh"', false);
});
