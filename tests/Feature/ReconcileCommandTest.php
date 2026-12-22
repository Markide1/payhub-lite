<?php

use App\Models\PaymentAttempt;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\PaystackFixtures as F;

uses(RefreshDatabase::class);

function ageAttempt(PaymentAttempt $a, int $createdMinutesAgo, ?int $verifiedMinutesAgo = null): PaymentAttempt
{
    PaymentAttempt::whereKey($a->id)->update([
        'created_at' => now()->subMinutes($createdMinutesAgo),
        'verified_at' => $verifiedMinutesAgo === null ? null : now()->subMinutes($verifiedMinutesAgo),
    ]);

    return $a->refresh();
}

it('finds a payment whose callback was lost', function () {
    $attempt = ageAttempt(F::openAttempt(), 5);
    F::fakeVerify($attempt, 'success');

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($attempt->refresh()->status)->toBe(A::Succeeded);
    expect($attempt->payment->refresh()->status)->toBe(S::Succeeded);
});

it('skips attempts that are too new, recently checked, finished or older than a day', function () {
    Http::fake();
    $new = F::openAttempt();
    $recent = ageAttempt(F::openAttempt(), 10, 1);
    $done = ageAttempt(F::openAttempt(), 10);
    PaymentAttempt::whereKey($done->id)->update(['status' => A::Failed->value]);
    $old = ageAttempt(F::openAttempt(), 60 * 25);

    $this->artisan('payments:reconcile')->assertSuccessful();

    Http::assertNothingSent();
    expect([$new->refresh()->status, $recent->refresh()->status, $old->refresh()->status])->toBe([A::PendingPayer, A::PendingPayer, A::PendingPayer]);
});

it('survives a provider outage and tries again next time', function () {
    $attempt = ageAttempt(F::openAttempt(), 5);
    Http::fake(['*' => Http::response('down', 500)]);

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($attempt->refresh()->status)->toBe(A::PendingPayer);
});

it('still finds money that arrived after the payment expired and sends it to review', function () {
    $attempt = ageAttempt(F::openAttempt(), 40);
    $attempt->payment->update(['expires_at' => now()->subMinutes(20)]);
    $this->artisan('payments:expire')->assertSuccessful();
    expect($attempt->payment->refresh()->status)->toBe(S::Expired);
    F::fakeVerify($attempt, 'success');

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($attempt->refresh()->status)->toBe(A::Review);
    expect($attempt->payment->refresh()->status)->toBe(S::RequiresReview);
});
