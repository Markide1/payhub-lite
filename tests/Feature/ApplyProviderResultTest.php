<?php

use App\Models\PaymentEvent;
use App\Payments\Actions\ApplyProviderResult;
use App\Payments\Data\GatewayResult;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\ApplyOutcome;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Gateways\Fake\FakeGateway;
use App\Payments\Services\StateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;

uses(RefreshDatabase::class);

function apply($attempt, GatewayResult $r): ApplyOutcome
{
    return app(ApplyProviderResult::class)->handle($attempt, $r);
}

it('settles a verified success exactly once', function () {
    $attempt = Make::pendingAttempt();
    $result = GatewayResult::success(150000, 'REF1', 'QWE123');

    expect(apply($attempt, $result))->toBe(ApplyOutcome::Succeeded);
    expect(apply($attempt, $result))->toBe(ApplyOutcome::AlreadyFinal);

    $attempt->refresh();
    expect($attempt->status)->toBe(A::Succeeded);
    expect($attempt->success_lock)->toBe($attempt->payment_id);
    expect($attempt->receipt_reference)->toBe('QWE123');
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
    expect(PaymentEvent::where('to_status', 'SUCCEEDED')->count())->toBe(1);
});

it('sends an amount or currency mismatch to review and takes no lock', function () {
    foreach ([GatewayResult::success(100000, 'R1'), GatewayResult::success(150000, 'R2', null, 'USD')] as $result) {
        $attempt = Make::pendingAttempt();

        expect(apply($attempt, $result))->toBe(ApplyOutcome::SentToReview);
        $attempt->refresh();
        expect($attempt->status)->toBe(A::Review);
        expect($attempt->success_lock)->toBeNull();
        expect($attempt->raw_response['review_reason'])->toBe('amount_mismatch');
        expect($attempt->payment->refresh()->status)->toBe(S::RequiresReview);
    }
});

it('fails the payment when the only attempt fails or is cancelled by the payer', function () {
    foreach ([A::Failed, A::TimedOut, A::CancelledByPayer] as $status) {
        $attempt = Make::pendingAttempt();

        expect(apply($attempt, GatewayResult::failed($status)))->toBe(ApplyOutcome::Failed);
        expect($attempt->refresh()->status)->toBe($status);
        expect($attempt->payment->refresh()->status)->toBe(S::Failed);
    }
});

it('keeps the payment pending while another attempt is still open', function () {
    $attempt = Make::pendingAttempt();
    Make::attempt($attempt->payment, ['status' => A::PendingPayer]);

    apply($attempt, GatewayResult::failed());

    expect($attempt->payment->refresh()->status)->toBe(S::Pending);
});

it('moves a created payment to pending when the provider says the payer is still deciding', function () {
    $payment = Make::payment(Make::connection(Make::merchant()));
    $attempt = Make::attempt($payment, ['status' => A::Initiated]);

    expect(apply($attempt, GatewayResult::pending()))->toBe(ApplyOutcome::StillPending);
    expect($attempt->refresh()->status)->toBe(A::PendingPayer);
    expect($payment->refresh()->status)->toBe(S::Pending);
});

it('sends money that arrives after a payment closed to review instead of succeeding it', function () {
    foreach ([S::Expired, S::Cancelled] as $closed) {
        $attempt = Make::pendingAttempt();
        (new StateMachine)->transition($attempt->payment->refresh(), $closed, TransitionContext::system());

        expect(apply($attempt, GatewayResult::success(150000, 'LATE')))->toBe(ApplyOutcome::SentToReview);
        expect($attempt->refresh()->status)->toBe(A::Review);
        expect($attempt->success_lock)->toBeNull();
        expect($attempt->raw_response['review_reason'])->toBe('late_after_'.strtolower($closed->value));
        expect($attempt->payment->refresh()->status)->toBe(S::RequiresReview);
    }
});

it('flags a second success on an already succeeded payment instead of crediting it twice', function () {
    $first = Make::pendingAttempt();
    apply($first, GatewayResult::success(150000, 'REF1'));
    $second = Make::attempt($first->payment->refresh(), ['status' => A::PendingPayer]);

    expect(apply($second, GatewayResult::success(150000, 'REF2')))->toBe(ApplyOutcome::Duplicate);

    expect($second->refresh()->status)->toBe(A::Review);
    expect($second->success_lock)->toBeNull();
    expect(PaymentEvent::where('type', 'duplicate_success')->count())->toBe(1);
    expect($first->payment->refresh()->status)->toBe(S::Succeeded);
});

it('works end to end with the scripted fake gateway', function () {
    $attempt = Make::pendingAttempt();
    $gateway = (new FakeGateway)->willReturn(GatewayResult::pending(), GatewayResult::success(150000, 'REF9', 'RCPT9'));

    expect(apply($attempt, $gateway->verify($attempt)))->toBe(ApplyOutcome::StillPending);
    expect(apply($attempt->refresh(), $gateway->verify($attempt)))->toBe(ApplyOutcome::Succeeded);
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
});
