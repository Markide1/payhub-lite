<?php

use App\Models\TillTransaction;
use App\Payments\Actions\ImportStatement;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Make;
use Tests\Support\TillFixtures as T;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payhub.phone_hash_key' => str_repeat('k', 64)]);
    Storage::fake('local');
});

function claim($payment, string $receipt = 'rlk1ab2cd3', string $phone = '0712 345 678')
{
    return test()->post('/pay/'.$payment->public_id.'/claim', ['receipt' => $receipt, 'phone' => $phone]);
}

it('shows the Till number, the amount and the claim form', function () {
    $payment = Make::payment(T::connection());

    $this->get('/pay/'.$payment->public_id)->assertOk()
        ->assertSee('Till 5123456')->assertSee('KES 1,500.00')->assertSee('name="receipt"', false)->assertSee('I have paid');
});

it('records a claim, waits for the statement and does not mark the payment paid', function () {
    $payment = Make::payment(T::connection());

    claim($payment)->assertStatus(303)->assertRedirect('/pay/'.$payment->public_id)->assertSessionHas('notice');

    $attempt = $payment->attempts()->firstOrFail();
    expect($attempt->status)->toBe(A::Claimed);
    expect($attempt->receipt_reference)->toBe('RLK1AB2CD3');
    expect($attempt->phone)->toBe('254712345678');
    expect($payment->refresh()->status)->toBe(S::AwaitingReconciliation);
    $this->get('/pay/'.$payment->public_id)->assertSee('We have your receipt code');
});

it('rejects a bad receipt code or phone number without recording anything', function () {
    $payment = Make::payment(T::connection());

    claim($payment, 'SHORT')->assertStatus(422)->assertSee('10 character code');
    claim($payment, 'RLK1AB2CD3', '12345')->assertStatus(422)->assertSee('Kenyan mobile number');
    test()->post('/pay/'.$payment->public_id.'/claim', [])->assertStatus(422);

    expect($payment->attempts()->count())->toBe(0);
    expect($payment->refresh()->status)->toBe(S::Created);
});

it('never lets one receipt code pay two payments', function () {
    $connection = T::connection();
    claim(Make::payment($connection))->assertStatus(303);
    $second = Make::payment($connection);

    claim($second)->assertStatus(409)->assertSee('already been used');

    expect($second->refresh()->status)->toBe(S::Created);
});

it('refuses a claim on a payment that is closed or expired, or a third try', function () {
    $connection = T::connection();
    $done = Make::payment($connection);
    $done->update(['status' => S::Cancelled->value]);
    claim($done)->assertStatus(409);

    $old = Make::payment($connection, ['expires_at' => now()->subMinute()]);
    claim($old)->assertStatus(409);

    $many = Make::payment($connection);
    foreach (range(1, 3) as $i) {
        Make::attempt($many, ['status' => A::Failed]);
    }
    claim($many, 'RLK2EF4GH5')->assertStatus(429);
});

it('settles immediately when the statement already contains the receipt', function () {
    $connection = T::connection();
    app(ImportStatement::class)->handle($connection, T::sample(), T::user()->id);
    $payment = Make::payment($connection, ['amount_minor' => 150000]);

    claim($payment, 'RLK1AB2CD3')->assertStatus(303);

    expect($payment->refresh()->status)->toBe(S::Succeeded);
    $row = TillTransaction::where('receipt_reference', 'RLK1AB2CD3')->firstOrFail();
    expect($row->match_status)->toBe('matched');
    expect($row->matched_attempt_id)->toBe($payment->attempts()->firstOrFail()->id);
});

it('sends a claim whose amount differs from the statement to review', function () {
    $connection = T::connection();
    app(ImportStatement::class)->handle($connection, T::sample(), T::user()->id);
    $payment = Make::payment($connection, ['amount_minor' => 100000]);

    claim($payment, 'RLK1AB2CD3')->assertStatus(303);

    expect($payment->refresh()->status)->toBe(S::RequiresReview);
    $row = TillTransaction::where('receipt_reference', 'RLK1AB2CD3')->firstOrFail();
    expect($row->match_status)->toBe('ambiguous');
});
