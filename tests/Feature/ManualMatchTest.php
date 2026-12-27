<?php

use App\Models\AuditLog;
use App\Models\TillTransaction;
use App\Payments\Actions\IgnoreTillRow;
use App\Payments\Actions\ResolveReview;
use App\Payments\Actions\ResolveTillMatch;
use App\Payments\Actions\TillSuggestions;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ReasonRequired;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\StateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Make;
use Tests\Support\TillFixtures as T;

uses(RefreshDatabase::class);

function resolveMatch($row, $payment, int $user, string $reason = 'Seen on the statement')
{
    return app(ResolveTillMatch::class)->handle($row, $payment, $user, $reason);
}

function underReview($connection, int $amount = 150000)
{
    $payment = Make::payment($connection, ['amount_minor' => $amount]);
    $sm = new StateMachine;
    $payment = $sm->transition($payment, S::Pending, TransitionContext::system());

    return $sm->transition($payment, S::RequiresReview, TransitionContext::system('mismatch'));
}

it('lets an operator link an unclaimed row to a payment with the same amount', function () {
    $connection = T::connection();
    $payment = Make::payment($connection, ['amount_minor' => 150000]);
    $row = T::row($connection, 'RLK1AB2CD3', 150000);
    $user = T::user();

    resolveMatch($row, $payment, $user->id);

    expect($payment->refresh()->status)->toBe(S::Succeeded);
    $row->refresh();
    expect($row->match_status)->toBe('matched');
    expect($row->decided_by)->toBe($user->id);
    $attempt = $payment->attempts()->firstOrFail();
    expect($attempt->receipt_reference)->toBe('RLK1AB2CD3');
    expect($attempt->status)->toBe(A::Succeeded);
    expect($row->matched_attempt_id)->toBe($attempt->id);
    expect(AuditLog::where('action', 'till.row_matched')->count())->toBe(1);
});

it('uses the payer\'s own claim when there is one', function () {
    $connection = T::connection();
    $payment = T::claimed($connection, 'RLK1AB2CD3');
    $row = T::row($connection, 'RLK1AB2CD3', 150000, ['match_status' => 'ambiguous']);

    resolveMatch($row, $payment, T::user()->id);

    expect($payment->attempts()->count())->toBe(1);
    expect($payment->refresh()->status)->toBe(S::Succeeded);
});

it('refuses different amounts, a missing reason, settled rows and other connections', function () {
    $connection = T::connection();
    $payment = Make::payment($connection, ['amount_minor' => 150000]);
    $user = T::user()->id;

    expect(fn () => resolveMatch(T::row($connection, 'RLK1AB2CD3', 140000), $payment, $user))->toThrow(RuleViolation::class, 'amounts differ');
    expect(fn () => resolveMatch(T::row($connection, 'RLK2EF4GH5', 150000), $payment, $user, '  '))->toThrow(ReasonRequired::class);
    expect(fn () => resolveMatch(T::row($connection, 'RLK3IJ6KL7', 150000, ['match_status' => 'ignored']), $payment, $user))->toThrow(RuleViolation::class, 'already settled');
    expect(fn () => resolveMatch(T::row(T::connection(), 'RLK4MN8OP9', 150000), $payment, $user))->toThrow(RuleViolation::class, 'different connections');
    expect($payment->refresh()->status)->toBe(S::Created);
});

it('settles a payment under review when the statement row has the same amount', function () {
    $connection = T::connection();
    $payment = underReview($connection);
    $row = T::row($connection, 'RLK1AB2CD3', 150000);

    resolveMatch($row, $payment, T::user()->id, 'Payer sent the code late; row checked in the portal');

    expect($payment->refresh()->status)->toBe(S::Succeeded);
    $attempt = $payment->attempts()->firstOrFail();
    expect($attempt->status)->toBe(A::Succeeded);
    expect($attempt->success_lock)->toBe($payment->id);
    expect($row->refresh()->match_status)->toBe('matched');
});

it('ignores a row once, with a reason, and never a settled one', function () {
    $connection = T::connection();
    $row = T::row($connection, 'RLK1AB2CD3');
    $user = T::user()->id;

    expect(fn () => app(IgnoreTillRow::class)->handle($row, $user, ''))->toThrow(ReasonRequired::class);
    app(IgnoreTillRow::class)->handle($row, $user, 'Cash sale rung up outside Payhub');

    expect($row->refresh()->match_status)->toBe('ignored');
    expect(fn () => app(IgnoreTillRow::class)->handle($row, $user, 'again'))->toThrow(RuleViolation::class);
});

it('suggests only payments that fit the amount, the time and the phone', function () {
    $connection = T::connection();
    $fits = Make::payment($connection, ['amount_minor' => 150000, 'payer_phone' => '254712345678', 'created_at' => now()->subHour()]);
    Make::payment($connection, ['amount_minor' => 160000, 'created_at' => now()->subHour()]);                                  // wrong amount
    Make::payment($connection, ['amount_minor' => 150000, 'payer_phone' => '254799999999', 'created_at' => now()->subHour()]);  // another phone
    Make::payment($connection, ['amount_minor' => 150000, 'created_at' => now()->addHour()]);                                    // created after the money arrived
    Make::payment(T::connection(), ['amount_minor' => 150000, 'created_at' => now()->subHour()]);                              // another connection
    $row = T::row($connection, 'RLK1AB2CD3', 150000, ['paid_at' => now(), 'payer_phone_masked' => '2547*****678']);

    expect(app(TillSuggestions::class)->for($row)->pluck('public_id')->all())->toBe([$fits->public_id]);
});

it('closes a payment under review with a named person and a reason, and keeps the lock rule', function () {
    $connection = T::connection();
    $user = T::user()->id;

    $failed = app(ResolveReview::class)->handle(underReview($connection), S::Failed, $user, 'Not on the statement after a week');
    expect($failed->status)->toBe(S::Failed);

    $paid = underReview($connection);
    Make::attempt($paid, ['status' => A::Review]);
    $done = app(ResolveReview::class)->handle($paid, S::Succeeded, $user, 'Confirmed by phone with the merchant');
    expect($done->status)->toBe(S::Succeeded);
    expect($paid->attempts()->firstOrFail()->success_lock)->toBe($paid->id);
});

it('will not close a review without evidence, without a reason, or a payment that is not under review', function () {
    $connection = T::connection();
    $user = T::user()->id;

    expect(fn () => app(ResolveReview::class)->handle(underReview($connection), S::Succeeded, $user, 'trust me'))->toThrow(RuleViolation::class, 'no attempt');
    expect(fn () => app(ResolveReview::class)->handle(underReview($connection), S::Failed, $user, ' '))->toThrow(ReasonRequired::class);
    expect(fn () => app(ResolveReview::class)->handle(Make::payment($connection), S::Failed, $user, 'why not'))->toThrow(RuleViolation::class, 'under review');
    expect(fn () => app(ResolveReview::class)->handle(underReview($connection), S::Pending, $user, 'nope'))->toThrow(RuleViolation::class);
});

it('keeps a row linked to an attempt out of every later match', function () {
    $connection = T::connection();
    $payment = Make::payment($connection);
    $row = T::row($connection, 'RLK1AB2CD3');
    resolveMatch($row, $payment, T::user()->id);

    expect(TillTransaction::where('match_status', 'matched')->whereNotNull('matched_attempt_id')->count())->toBe(1);
    expect(fn () => resolveMatch($row->refresh(), Make::payment($connection), T::user()->id))->toThrow(RuleViolation::class);
});
