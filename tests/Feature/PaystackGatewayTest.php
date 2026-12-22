<?php

use App\Payments\Data\GatewayResult;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\Paystack\PaystackClient;
use App\Payments\Gateways\Paystack\PaystackGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Support\Make;
use Tests\Support\PaystackFixtures as F;

uses(RefreshDatabase::class);

function gatewayFor($connection): PaystackGateway
{
    return new PaystackGateway(PaystackClient::for($connection));
}

it('initialises a transaction with our reference, amount and return URL', function () {
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => [
        'authorization_url' => 'https://checkout.paystack.com/abc', 'access_code' => 'abc', 'reference' => 'x',
    ]], 200)]);
    $payment = F::payment();
    $attempt = Make::attempt($payment);

    $result = gatewayFor($payment->connection)->initiate($attempt);

    expect($result->status)->toBe(A::PendingPayer);
    expect($result->raw['authorization_url'])->toBe('https://checkout.paystack.com/abc');
    Http::assertSent(function ($request) use ($attempt, $payment) {
        return $request->url() === 'https://api.paystack.co/transaction/initialize'
            && $request->hasHeader('Authorization', 'Bearer '.F::SECRET)
            && $request['reference'] === $attempt->public_id
            && $request['amount'] === 150000
            && $request['currency'] === 'KES'
            && $request['email'] === 'payer@example.test'
            && str_ends_with($request['callback_url'], '/pay/'.$payment->public_id.'/return');
    });
});

it('refuses to initialise without a payer email', function () {
    Http::fake();
    $payment = F::payment(null, ['payer_email' => null]);

    expect(fn () => gatewayFor($payment->connection)->initiate(Make::attempt($payment)))->toThrow(RuleViolation::class);
    Http::assertNothingSent();
});

it('reports a rejected initialise as a failed result', function () {
    Http::fake(['*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
    $payment = F::payment();

    $result = gatewayFor($payment->connection)->initiate(Make::attempt($payment));

    expect($result->status)->toBe(A::Failed);
    expect($result->raw['init_error'])->toBe('Invalid key');
});

it('maps a verified success', function () {
    $attempt = F::openAttempt();
    F::fakeVerify($attempt, 'success');

    $r = gatewayFor($attempt->payment->connection)->verify($attempt);

    expect($r->status)->toBe(A::Succeeded);
    expect($r->amountMinor)->toBe(150000);
});

it('treats an unknown reference as not paid yet, never as failed', function () {
    $attempt = F::openAttempt();
    Http::fake(['*' => Http::response(['status' => false, 'message' => 'Transaction reference not found'], 404)]);

    expect(gatewayFor($attempt->payment->connection)->verify($attempt)->status)->toBe(A::PendingPayer);
});

it('treats a provider 5xx as unknown, never as an outcome', function () {
    $attempt = F::openAttempt();
    Http::fake(['*' => Http::response('boom', 500)]);

    expect(fn () => gatewayFor($attempt->payment->connection)->verify($attempt))->toThrow(ProviderUnavailable::class);
});

it('treats a network failure as unknown, never as an outcome', function () {
    $attempt = F::openAttempt();
    Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

    expect(fn () => gatewayFor($attempt->payment->connection)->verify($attempt))->toThrow(ProviderUnavailable::class);
});

it('needs a secret key on the connection', function () {
    $conn = F::connection(null, ['credentials' => null]);

    expect(fn () => PaystackClient::for($conn))->toThrow(RuleViolation::class);
});

it('uses the configured amount factor', function () {
    config(['payhub.paystack.amount_factor' => 100]);
    Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']], 200)]);
    $payment = F::payment();

    gatewayFor($payment->connection)->initiate(Make::attempt($payment));

    Http::assertSent(fn ($request) => $request['amount'] === 15000000);
    expect(GatewayResult::pending()->status)->toBe(A::PendingPayer);
});
