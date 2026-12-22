<?php

use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Gateways\Paystack\PaystackStatusMapper as M;

function verifyData(string $status, array $over = []): array
{
    return $over + [
        'id' => 4099260516, 'status' => $status, 'reference' => 'att_abc', 'amount' => 150000, 'currency' => 'kes',
        'channel' => 'mobile_money', 'gateway_response' => 'Successful',
        'customer' => ['email' => 'private@example.com'], 'authorization' => ['card_type' => 'visa'],
    ];
}

it('maps success with amount, currency and reference', function () {
    $r = M::fromVerify(verifyData('success'));
    expect($r->status)->toBe(A::Succeeded);
    expect($r->amountMinor)->toBe(150000);
    expect($r->currency)->toBe('KES');
    expect($r->providerReference)->toBe('att_abc');
});

it('applies the amount factor and surfaces a missing or odd amount as null', function () {
    expect(M::fromVerify(verifyData('success', ['amount' => 15000000]), 100)->amountMinor)->toBe(150000);
    expect(M::fromVerify(verifyData('success', ['amount' => 15000050]), 100)->amountMinor)->toBeNull();
    expect(M::fromVerify(['status' => 'success', 'reference' => 'x'])->amountMinor)->toBeNull();
});

it('maps failed', function () {
    expect(M::fromVerify(verifyData('failed'))->status)->toBe(A::Failed);
});

it('treats abandoned, ongoing, pending and queued as still waiting, never as failure', function () {
    foreach (['abandoned', 'ongoing', 'pending', 'queued', 'ABANDONED'] as $status) {
        expect(M::fromVerify(verifyData($status))->status)->toBe(A::PendingPayer);
    }
});

it('sends a reversed transaction to review', function () {
    $r = M::fromVerify(verifyData('reversed'));
    expect($r->status)->toBe(A::Review);
    expect($r->raw['reason'])->toBe('provider_reversed');
});

it('never concludes from an unknown status', function () {
    $r = M::fromVerify(verifyData('something_new'));
    expect($r->status)->toBe(A::PendingPayer);
    expect($r->raw['unmapped_status'])->toBe('something_new');
    expect(M::fromVerify([])->status)->toBe(A::PendingPayer);
});

it('keeps personal data out of the stored result', function () {
    $raw = M::fromVerify(verifyData('success'))->raw;
    expect(array_key_exists('customer', $raw))->toBeFalse();
    expect(array_key_exists('authorization', $raw))->toBeFalse();
    expect($raw['channel'])->toBe('mobile_money');
});
