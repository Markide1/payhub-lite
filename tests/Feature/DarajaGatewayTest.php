<?php

use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\Daraja\DarajaClient;
use App\Payments\Gateways\Daraja\DarajaStkGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\DarajaFixtures as D;

uses(RefreshDatabase::class);

function darajaGateway($connection): DarajaStkGateway
{
    return new DarajaStkGateway(DarajaClient::for($connection), $connection);
}

it('sends an STK push for a Till with the amount in whole shillings and our own callback URL', function () {
    D::fakeApi();
    $payment = D::payment();
    $attempt = D::openAttempt($payment, ['provider_reference' => null, 'status' => A::Initiated]);

    $result = darajaGateway($payment->connection)->initiate($attempt);

    expect($result->status)->toBe(A::PendingPayer);
    expect($result->providerReference)->toBe('ws_CO_TEST1');
    Http::assertSent(function ($request) use ($attempt, $payment) {
        if (! str_ends_with($request->url(), '/mpesa/stkpush/v1/processrequest')) {
            return false;
        }
        $url = $request['CallBackURL'];

        return $request->hasHeader('Authorization', 'Bearer tok-1')
            && $request['BusinessShortCode'] === '174379'
            && $request['TransactionType'] === 'CustomerBuyGoodsOnline'
            && $request['PartyB'] === '5123456'
            && $request['PartyA'] === '254712345678'
            && $request['PhoneNumber'] === '254712345678'
            && $request['Amount'] === 1500
            && strlen($request['AccountReference']) <= 12
            && preg_match('/^\d{14}$/', $request['Timestamp']) === 1
            && $request['Password'] === base64_encode('174379pk_test'.$request['Timestamp'])
            && str_ends_with($url, '/hooks/daraja/'.$payment->connection->public_id.'/'.$attempt->callback_token.'/stk')
            && ! str_contains(strtolower($url), 'mpesa') && ! str_contains(strtolower($url), 'safaricom');
    });
});

it('uses the Paybill transaction type when the connection has no Till number', function () {
    D::fakeApi();
    $payment = D::payment(D::connection(null, ['till_number' => null]));

    darajaGateway($payment->connection)->initiate(D::openAttempt($payment, ['provider_reference' => null, 'status' => A::Initiated]));

    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'processrequest') && $r['TransactionType'] === 'CustomerPayBillOnline' && $r['PartyB'] === '174379');
});

it('refuses to send without a phone number or with cents', function () {
    D::fakeApi();
    $payment = D::payment();

    expect(fn () => darajaGateway($payment->connection)->initiate(D::openAttempt($payment, ['phone' => null])))->toThrow(RuleViolation::class);

    $cents = D::payment(null, ['amount_minor' => 150050]);
    expect(fn () => darajaGateway($cents->connection)->initiate(D::openAttempt($cents)))->toThrow(RuleViolation::class);
    Http::assertNothingSent();
});

it('reports a rejected push as failed', function () {
    D::fakeApi([D::url('/mpesa/stkpush/v1/processrequest') => Http::response(['errorMessage' => 'Bad Request - Invalid PhoneNumber'], 400)]);
    $payment = D::payment();

    $result = darajaGateway($payment->connection)->initiate(D::openAttempt($payment, ['provider_reference' => null]));

    expect($result->status)->toBe(A::Failed);
    expect($result->raw['init_error'])->toContain('Invalid PhoneNumber');
});

it('treats a Daraja outage on the push as unknown', function () {
    D::fakeApi([D::url('/mpesa/stkpush/v1/processrequest') => Http::response('upstream error', 500)]);
    $payment = D::payment();

    expect(fn () => darajaGateway($payment->connection)->initiate(D::openAttempt($payment, ['provider_reference' => null])))->toThrow(ProviderUnavailable::class);
});

it('fetches the access token once and reuses it', function () {
    D::fakeApi();
    $payment = D::payment();
    $gateway = darajaGateway($payment->connection);

    $gateway->initiate(D::openAttempt($payment, ['provider_reference' => null]));
    $gateway->verify(D::openAttempt($payment));

    Http::assertSentCount(3);   // one token, one push, one query
});

it('fetches a new token once when Daraja says the old one expired', function () {
    Http::fake([
        D::url('/oauth/v1/generate*') => Http::sequence()->push(['access_token' => 'old'], 200)->push(['access_token' => 'new'], 200),
        D::url('/mpesa/stkpushquery/v1/query') => Http::sequence()->push(['errorMessage' => 'Invalid Access Token'], 401)->push(['ResultCode' => '0'], 200),
    ]);
    $attempt = D::openAttempt();

    $result = darajaGateway($attempt->payment->connection)->verify($attempt);

    expect($result->status)->toBe(A::Succeeded);
    Http::assertSent(fn ($r) => str_ends_with($r->url(), 'query') && $r->hasHeader('Authorization', 'Bearer new'));
});

it('has nothing to ask about before the prompt has a reference', function () {
    Http::fake();
    $none = D::openAttempt(null, ['provider_reference' => null]);

    expect(darajaGateway($none->payment->connection)->verify($none)->status)->toBe(A::PendingPayer);
    Http::assertNothingSent();
});

it('treats a payer who is still deciding as not decided yet', function () {
    D::fakeApi([D::url('/mpesa/stkpushquery/v1/query') => Http::response(['errorCode' => '500.001.1001', 'errorMessage' => 'The transaction is being processed'], 500)]);
    $attempt = D::openAttempt();

    expect(darajaGateway($attempt->payment->connection)->verify($attempt)->status)->toBe(A::PendingPayer);
});

it('reads success from the query and prefers the callback amount and receipt', function () {
    D::fakeApi();
    $attempt = D::openAttempt();
    $attempt->update(['raw_response' => ['callback' => ['amount_minor' => 150000, 'receipt' => 'RLK1AB2CD3']]]);

    $result = darajaGateway($attempt->payment->connection)->verify($attempt->refresh());

    expect($result->status)->toBe(A::Succeeded);
    expect($result->amountMinor)->toBe(150000);
    expect($result->receiptReference)->toBe('RLK1AB2CD3');
});

it('needs a complete set of credentials and a shortcode', function () {
    foreach ([['credentials' => ['consumer_key' => 'a', 'consumer_secret' => 'b']], ['shortcode' => null]] as $broken) {
        expect(fn () => DarajaClient::for(D::connection(null, $broken)))->toThrow(RuleViolation::class);
    }
});
