<?php

use App\Payments\Gateways\Paystack\PaystackEventKey as K;

function chargeEvent(array $over = []): array
{
    return ['event' => 'charge.success', 'data' => $over + ['id' => 99, 'reference' => 'att_1', 'status' => 'success']];
}

it('is stable for the same event and ignores key order and unrelated fields', function () {
    $a = chargeEvent();
    $b = ['data' => ['status' => 'success', 'reference' => 'att_1', 'id' => 99, 'noise' => 'x'], 'event' => 'charge.success'];
    expect(K::from($a, json_encode($a)))->toBe(K::from($b, json_encode($b)));
});

it('differs when the event, reference, status or id differ', function () {
    $base = K::from(chargeEvent(), 'x');
    expect(K::from(chargeEvent(['reference' => 'att_2']), 'x'))->not->toBe($base);
    expect(K::from(chargeEvent(['status' => 'failed']), 'x'))->not->toBe($base);
    expect(K::from(chargeEvent(['id' => 100]), 'x'))->not->toBe($base);
    expect(K::from(['event' => 'charge.failed', 'data' => chargeEvent()['data']], 'x'))->not->toBe($base);
});

it('falls back to hashing the body when the payload has no usable fields', function () {
    expect(K::from(null, 'raw-body'))->toBe(hash('sha256', 'raw-body'));
    expect(K::from(['event' => 'ping'], 'other'))->toBe(hash('sha256', 'other'));
});
