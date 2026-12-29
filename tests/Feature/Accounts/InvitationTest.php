<?php

use App\Accounts\Actions\AcceptInvitation;
use App\Accounts\Actions\InviteMerchantUser;
use App\Accounts\Enums\UserRole;
use App\Accounts\Notifications\MerchantInvitation;
use App\Models\Invitation;
use App\Models\User;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Make;

uses(RefreshDatabase::class);

/** Sends an invitation and returns the plain token from the email link. */
function invite($merchant, string $email = 'jane@acme.example'): string
{
    Notification::fake();
    app(InviteMerchantUser::class)->handle($merchant, $email, Make::user()->id);
    $url = null;
    Notification::assertSentOnDemand(MerchantInvitation::class, function (MerchantInvitation $n) use (&$url) {
        $url = $n->url;

        return true;
    });

    return basename($url);
}

it('emails a single-use link that is stored only as a hash', function () {
    $merchant = Make::merchant(['name' => 'Acme Hosting']);
    Notification::fake();

    app(InviteMerchantUser::class)->handle($merchant, 'Jane@Acme.example', null);

    Notification::assertSentOnDemand(MerchantInvitation::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'jane@acme.example');
    $invitation = Invitation::firstOrFail();
    expect($invitation->email)->toBe('jane@acme.example');
    expect($invitation->token_hash)->toHaveLength(64);
    expect($invitation->isUsable())->toBeTrue();
});

it('lets the invitee create a merchant account with their own name and password', function () {
    $merchant = Make::merchant(['name' => 'Acme Hosting']);
    $token = invite($merchant);

    $user = app(AcceptInvitation::class)->handle($token, 'Jane Doe', 'a-long-password-99');

    expect($user->role)->toBe(UserRole::Merchant);
    expect($user->merchant_id)->toBe($merchant->id);
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->isOperator())->toBeFalse();
    expect(Invitation::firstOrFail()->accepted_at)->not->toBeNull();
});

it('refuses a used, expired or made-up link', function () {
    $merchant = Make::merchant();
    $token = invite($merchant);
    app(AcceptInvitation::class)->handle($token, 'Jane', 'a-long-password-99');

    expect(fn () => app(AcceptInvitation::class)->handle($token, 'Again', 'another-password-1'))->toThrow(RuleViolation::class);
    expect(fn () => app(AcceptInvitation::class)->handle(str_repeat('x', 64), 'Nobody', 'a-long-password-99'))->toThrow(RuleViolation::class);

    $expired = invite($merchant, 'old@acme.example');
    Invitation::where('email', 'old@acme.example')->update(['expires_at' => now()->subMinute()]);
    expect(fn () => app(AcceptInvitation::class)->handle($expired, 'Old', 'a-long-password-99'))->toThrow(RuleViolation::class);
});

it('sends a new invitation in place of the open one', function () {
    $merchant = Make::merchant();
    $first = invite($merchant);
    $second = invite($merchant);

    expect(fn () => app(AcceptInvitation::class)->handle($first, 'Jane', 'a-long-password-99'))->toThrow(RuleViolation::class);
    expect(app(AcceptInvitation::class)->handle($second, 'Jane', 'a-long-password-99')->email)->toBe('jane@acme.example');
});

it('will not invite an address that already has an account', function () {
    $merchant = Make::merchant();
    User::factory()->create(['email' => 'taken@acme.example']);

    expect(fn () => app(InviteMerchantUser::class)->handle($merchant, 'taken@acme.example', null))->toThrow(RuleViolation::class);
});

it('shows the accept page for a valid link and a plain message for a bad one', function () {
    $token = invite(Make::merchant(['name' => 'Acme Hosting']));

    $this->get('/invite/'.$token)->assertOk()->assertSee('Acme Hosting')->assertSee('Create account');
    $this->get('/invite/'.str_repeat('z', 64))->assertOk()->assertSee('not valid');
});

it('creates the account from the form and signs the person in to the panel', function () {
    $token = invite(Make::merchant());

    $this->post('/invite/'.$token, ['name' => 'Jane', 'password' => 'a-long-password-99', 'password_confirmation' => 'a-long-password-99'])
        ->assertRedirect('/admin');
    $this->assertAuthenticated();
    expect(User::where('email', 'jane@acme.example')->firstOrFail()->role)->toBe(UserRole::Merchant);
});

it('rejects a mismatched or weak password on the form', function () {
    $token = invite(Make::merchant());

    $this->post('/invite/'.$token, ['name' => 'Jane', 'password' => 'a-long-password-99', 'password_confirmation' => 'different'])
        ->assertSessionHasErrors('password');
    $this->post('/invite/'.$token, ['name' => 'Jane', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password');
    expect(User::where('email', 'jane@acme.example')->exists())->toBeFalse();
});
