<?php

use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\InvalidTransition;
use App\Payments\Services\TransitionTable;

it('matches the documented transition table exactly', function () {
    $expected = [
        'CREATED' => ['PENDING', 'AWAITING_RECONCILIATION', 'CANCELLED', 'EXPIRED'],
        'PENDING' => ['SUCCEEDED', 'FAILED', 'CANCELLED', 'EXPIRED', 'REQUIRES_REVIEW'],
        'FAILED' => ['PENDING', 'CANCELLED', 'EXPIRED', 'REQUIRES_REVIEW'],
        'AWAITING_RECONCILIATION' => ['SUCCEEDED', 'REQUIRES_REVIEW', 'EXPIRED'],
        'REQUIRES_REVIEW' => ['SUCCEEDED', 'FAILED', 'CANCELLED'],
        'EXPIRED' => ['REQUIRES_REVIEW'],
        'CANCELLED' => ['REQUIRES_REVIEW'],
        'SUCCEEDED' => [],
    ];
    foreach (S::cases() as $from) {
        foreach (S::cases() as $to) {
            $should = in_array($to->value, $expected[$from->value], true);
            expect(TransitionTable::isAllowed($from, $to))->toBe($should);
        }
    }
});

it('never lets a closed payment succeed directly', function () {
    foreach ([S::Expired, S::Cancelled, S::Failed] as $closed) {
        expect(TransitionTable::isAllowed($closed, S::Succeeded))->toBeFalse();
        expect(TransitionTable::isAllowed($closed, S::RequiresReview))->toBeTrue();
    }
});

it('throws on a forbidden transition', function () {
    expect(fn () => TransitionTable::assertAllowed(S::Succeeded, S::Pending))->toThrow(InvalidTransition::class);
});

it('requires a human to leave review', function () {
    expect(TransitionTable::requiresOperator(S::RequiresReview))->toBeTrue();
    expect(TransitionTable::requiresOperator(S::Pending))->toBeFalse();
});
