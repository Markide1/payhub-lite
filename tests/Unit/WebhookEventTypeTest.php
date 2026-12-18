<?php

use App\Payments\Enums\PaymentStatus as S;
use App\Webhooks\Outbound\WebhookEventType as E;
use App\Webhooks\Outbound\WebhookPayload;

it('maps outcomes to event types and ignores progress states', function () {
    expect(E::forStatus(S::Succeeded))->toBe('payment.succeeded');
    expect(E::forStatus(S::Failed))->toBe('payment.failed');
    expect(E::forStatus(S::Expired))->toBe('payment.expired');
    expect(E::forStatus(S::Cancelled))->toBe('payment.cancelled');
    expect(E::forStatus(S::RequiresReview))->toBe('payment.requires_review');
    foreach ([S::Created, S::Pending, S::AwaitingReconciliation] as $quiet) {
        expect(E::forStatus($quiet))->toBeNull();
    }
});

it('builds the documented payload shape', function () {
    $p = WebhookPayload::build('evt_1', 'payment.succeeded', 'test', '2027-01-01T00:00:00Z', ['id' => 'pay_1']);
    expect($p)->toBe([
        'id' => 'evt_1', 'type' => 'payment.succeeded', 'created_at' => '2027-01-01T00:00:00Z',
        'mode' => 'test', 'data' => ['payment' => ['id' => 'pay_1']],
    ]);
});
