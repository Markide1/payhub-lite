<?php

use App\Accounts\Notifications\MerchantInvitation;
use App\Accounts\Notifications\PayhubResetPassword;
use App\Filament\Pages\Auth\EditAccount;
use App\Filament\Pages\DeleteAccount;
use App\Filament\Pages\Home;
use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Filament\Widgets\MerchantOverview;
use App\Filament\Widgets\OperatorOverview;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\Payment;
use App\Models\User;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\Make;

uses(RefreshDatabase::class);

function merchantUserFor(Merchant $m): User
{
    return User::factory()->create(['role' => 'merchant', 'merchant_id' => $m->id, 'password' => 'secret-pass-123']);
}

it('gives a merchant user a dashboard with only their own merchant', function () {
    $mine = Make::merchant(['name' => 'Mine Ltd']);
    $theirs = Make::merchant(['name' => 'Theirs Ltd']);
    Make::payment(Make::connection($mine), ['status' => S::RequiresReview->value]);
    Make::payment(Make::connection($theirs), ['status' => S::RequiresReview->value]);
    Make::payment(Make::connection($theirs), ['status' => S::RequiresReview->value]);
    $this->actingAs(merchantUserFor($mine));

    Livewire::test(MerchantOverview::class)->assertSee('Under review')->assertSee('Your Payhub team is checking these');
    expect(collect((new Home)->getWidgets())->all())->toBe([MerchantOverview::class]);
    $this->get('/admin')->assertOk()->assertSee('Paid (last 30 days)')->assertDontSee('M-PESA rows to decide');
});

it('gives the operator the whole-business dashboard', function () {
    $this->actingAs(User::factory()->create());
    expect(collect((new Home)->getWidgets())->all())->toBe([OperatorOverview::class]);
    Livewire::test(OperatorOverview::class)->assertSee('Merchants')->assertSee('M-PESA rows to decide');
});

it('deletes a person and their personal data, but keeps the merchant, payments and audit records', function () {
    $merchant = Make::merchant(['name' => 'Keep Ltd']);
    $connection = Make::connection($merchant);
    $payment = Make::payment($connection, ['status' => S::Succeeded->value, 'payer_email' => 'payer@x.test']);
    $user = merchantUserFor($merchant);
    DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $this->actingAs($user);

    Livewire::test(DeleteAccount::class)->callAction('delete', data: ['password' => 'secret-pass-123'])
        ->assertHasNoActionErrors();

    expect(User::find($user->id))->toBeNull();
    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();
    expect(Merchant::find($merchant->id))->not->toBeNull();
    expect(Payment::find($payment->id))->not->toBeNull();
    expect(AuditLog::where('action', 'account.deleted')->where('subject_id', $user->id)->exists())->toBeTrue();
    $this->assertGuest();
});

it('will not delete an account without the current password', function () {
    $user = merchantUserFor(Make::merchant());
    $this->actingAs($user);

    Livewire::test(DeleteAccount::class)->callAction('delete', data: ['password' => 'wrong-password'])
        ->assertHasActionErrors(['password']);
    expect(User::find($user->id))->not->toBeNull();
});

it('will not delete the last operator', function () {
    $operator = User::factory()->create();
    $this->actingAs($operator);

    Livewire::test(DeleteAccount::class)->callAction('delete', data: ['password' => 'password']);
    expect(User::find($operator->id))->not->toBeNull();
});

it('explains that changing the email needs the current password', function () {
    $user = User::factory()->create(['email' => 'old@x.test', 'password' => 'secret-pass-123']);
    $this->actingAs($user);

    $without = Livewire::test(EditAccount::class)->fillForm(['email' => 'new@x.test', 'name' => 'Same'])->call('save');
    expect(array_keys($without->errors()->toArray()))->toContain('data.currentPassword');
    expect($user->refresh()->email)->toBe('old@x.test');

    Livewire::test(EditAccount::class)
        ->fillForm(['email' => 'new@x.test', 'name' => 'Same', 'currentPassword' => 'secret-pass-123'])
        ->call('save')->assertHasNoFormErrors();
    expect(DB::table('users')->where('id', $user->id)->value('email'))->toBe('new@x.test');
});

it('lets an operator send a fresh invitation from the merchant page', function () {
    Notification::fake();
    $merchant = Make::merchant(['contact_email' => 'owner@shop.example']);
    $old = Invitation::create([
        'merchant_id' => $merchant->id, 'email' => 'owner@shop.example', 'role' => 'merchant',
        'token_hash' => hash('sha256', 'old'), 'expires_at' => now()->addDay(),
    ]);
    $this->actingAs(User::factory()->create());

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])->callAction('resendInvitation');

    Notification::assertSentOnDemand(MerchantInvitation::class);
    expect($old->refresh()->isUsable())->toBeFalse();
    expect(Invitation::where('merchant_id', $merchant->id)->whereNull('accepted_at')->count())->toBe(2);
});

it('hides the resend and delete actions from merchant users', function () {
    $merchant = Make::merchant();
    $this->actingAs(merchantUserFor($merchant));

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->assertActionHidden('resendInvitation')
        ->assertActionHidden('delete');
});

it('keeps the operator\'s delete action on the merchant page', function () {
    $merchant = Make::merchant();
    $this->actingAs(User::factory()->create());

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])->assertActionVisible('delete');
});

it('names Payhub in the emails whatever APP_NAME says', function () {
    config(['app.name' => 'Laravel', 'payhub.brand' => 'payhub-lite']);
    $user = User::factory()->create();
    $notification = new PayhubResetPassword('t');
    $notification->url = 'https://payhub.test/reset';

    expect($notification->toMail($user)->subject)->toContain('payhub-lite')->not->toContain('Laravel');
});

it('puts the logo and the Payhub footer on every email', function () {
    $html = app(Markdown::class)->render('mail.auth.email-code', ['code' => '111222', 'minutes' => 10]);

    expect(str_contains($html, 'images/payhub-logo.png'))->toBeTrue();
    expect(str_contains($html, 'support@payhub.test'))->toBeTrue();
    expect(str_contains($html, 'Payments for businesses in Kenya'))->toBeTrue();
});
