<?php

use App\Models\PaymentEvent;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ConcurrentTransition;
use App\Payments\Exceptions\InvalidTransition;
use App\Payments\Exceptions\ReasonRequired;
use App\Payments\Services\StateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

function freshPayment()
{
    return Make::payment(Make::connection(Make::merchant()));
}

it('defaults new payments to CREATED', function () {
    expect(freshPayment()->status)->toBe(S::Created);
});

it('moves status, stamps success time and writes an audit event', function () {
    $sm = new StateMachine;
    $p = $sm->transition(freshPayment(), S::Pending, TransitionContext::system());
    $p = $sm->transition($p, S::Succeeded, TransitionContext::provider());

    expect($p->status)->toBe(S::Succeeded);
    expect($p->succeeded_at)->not->toBeNull();
    expect(PaymentEvent::where('payment_id', $p->id)->count())->toBe(2);
});

it('rejects forbidden transitions without writing anything', function () {
    $p = freshPayment();

    expect(fn () => (new StateMachine)->transition($p, S::Succeeded, TransitionContext::system()))
        ->toThrow(InvalidTransition::class);
    expect(PaymentEvent::count())->toBe(0);
    expect($p->refresh()->status)->toBe(S::Created);
});

it('refuses a stale write instead of forcing it', function () {
    $sm = new StateMachine;
    $a = freshPayment();
    $b = $a->newQuery()->find($a->id);

    $sm->transition($a, S::Pending, TransitionContext::system());

    expect(fn () => $sm->transition($b, S::Cancelled, TransitionContext::system()))
        ->toThrow(ConcurrentTransition::class);
    expect(PaymentEvent::count())->toBe(1);
});

it('lets only an operator with a reason resolve a review', function () {
    $sm = new StateMachine;
    $p = $sm->transition(freshPayment(), S::Pending, TransitionContext::system());
    $p = $sm->transition($p, S::RequiresReview, TransitionContext::system('amount mismatch'));

    expect(fn () => $sm->transition($p, S::Succeeded, TransitionContext::system()))->toThrow(ReasonRequired::class);
    expect(fn () => $sm->transition($p, S::Succeeded, TransitionContext::operator(1, '  ')))->toThrow(ReasonRequired::class);

    $p = $sm->transition($p, S::Succeeded, TransitionContext::operator(1, 'Receipt QWE123 seen on statement'));
    expect($p->status)->toBe(S::Succeeded);
});

it('never lets an expired payment succeed directly', function () {
    $sm = new StateMachine;
    $p = $sm->transition(freshPayment(), S::Expired, TransitionContext::system());

    expect(fn () => $sm->transition($p, S::Succeeded, TransitionContext::operator(1, 'late')))
        ->toThrow(InvalidTransition::class);
});
