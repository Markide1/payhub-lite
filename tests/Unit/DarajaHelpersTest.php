<?php

use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Gateways\Daraja\DarajaCallback;
use App\Payments\Gateways\Daraja\DarajaPassword;
use App\Payments\Gateways\Daraja\DarajaStatusMapper as M;

it('builds the password and an East Africa Time timestamp', function () {
    $ts = DarajaPassword::timestamp(new DateTimeImmutable('2026-12-20 11:03:11', new DateTimeZone('UTC')));

    expect($ts)->toBe('20261220140311');
    expect(DarajaPassword::make('174379', 'passkey', $ts))->toBe(base64_encode('174379passkey20261220140311'));
});

function callbackBody(int $code = 0, ?array $items = null): array
{
    $items ??= [
        ['Name' => 'Amount', 'Value' => 1500.0], ['Name' => 'MpesaReceiptNumber', 'Value' => 'rlk1ab2cd3'],
        ['Name' => 'TransactionDate', 'Value' => 20261220140311], ['Name' => 'PhoneNumber', 'Value' => 254712345678],
    ];

    return ['Body' => ['stkCallback' => [
        'MerchantRequestID' => 'm-1', 'CheckoutRequestID' => 'ws_CO_1', 'ResultCode' => $code, 'ResultDesc' => 'The service request is processed successfully.',
        'CallbackMetadata' => ['Item' => $items],
    ]]];
}

it('parses a success callback', function () {
    $c = DarajaCallback::parse(callbackBody());

    expect($c['checkout_request_id'])->toBe('ws_CO_1');
    expect($c['result_code'])->toBe(0);
    expect($c['amount_minor'])->toBe(150000);
    expect($c['receipt'])->toBe('RLK1AB2CD3');
    expect($c['phone'])->toBe('254712345678');
});

it('parses a failure callback that has no metadata', function () {
    $c = DarajaCallback::parse(['Body' => ['stkCallback' => ['CheckoutRequestID' => 'ws_CO_2', 'ResultCode' => 1032, 'ResultDesc' => 'Request cancelled by user']]]);

    expect($c['result_code'])->toBe(1032);
    expect($c['amount_minor'])->toBeNull();
    expect($c['receipt'])->toBeNull();
});

it('reads fractional and string amounts and rejects garbage', function () {
    expect(DarajaCallback::parse(callbackBody(0, [['Name' => 'Amount', 'Value' => 1.5]]))['amount_minor'])->toBe(150);
    expect(DarajaCallback::parse(callbackBody(0, [['Name' => 'Amount', 'Value' => '20']]))['amount_minor'])->toBe(2000);
    expect(DarajaCallback::parse(callbackBody(0, [['Name' => 'Amount', 'Value' => 'lots']]))['amount_minor'])->toBeNull();
    expect(DarajaCallback::parse(['Body' => []]))->toBeNull();
    expect(DarajaCallback::parse([]))->toBeNull();
});

it('maps result codes without concluding from anything unclear', function () {
    $q = fn (array $json, int $http = 200, ?array $cb = null) => M::fromQuery($http, $json, $cb, 150000, 'ws_CO_1');

    expect($q(['ResultCode' => '0'])->status)->toBe(A::Succeeded);
    expect($q(['ResultCode' => '1032'])->status)->toBe(A::CancelledByPayer);
    expect($q(['ResultCode' => '1037'])->status)->toBe(A::TimedOut);
    expect($q(['ResultCode' => '2001'])->status)->toBe(A::Failed);
    expect($q(['ResultCode' => '1'])->status)->toBe(A::Failed);
    expect($q(['ResultCode' => '4999'])->status)->toBe(A::PendingPayer);
    expect($q(['errorCode' => '500.001.1001', 'errorMessage' => 'The transaction is being processed'], 500)->status)->toBe(A::PendingPayer);
    expect($q(['errorMessage' => 'Too many requests'], 429)->status)->toBe(A::PendingPayer);
    expect($q([])->status)->toBe(A::PendingPayer);
});

it('uses the callback amount and receipt for a success, else the amount that was requested', function () {
    $withCallback = M::fromQuery(200, ['ResultCode' => '0'], ['amount_minor' => 140000, 'receipt' => 'RLK1AB2CD3'], 150000, 'ws_CO_1');
    expect($withCallback->amountMinor)->toBe(140000);
    expect($withCallback->receiptReference)->toBe('RLK1AB2CD3');
    expect($withCallback->raw['amount_source'])->toBe('callback');

    $without = M::fromQuery(200, ['ResultCode' => '0'], null, 150000, 'ws_CO_1');
    expect($without->amountMinor)->toBe(150000);
    expect($without->receiptReference)->toBeNull();
    expect($without->raw['amount_source'])->toBe('requested');
    expect($without->currency)->toBe('KES');
});
