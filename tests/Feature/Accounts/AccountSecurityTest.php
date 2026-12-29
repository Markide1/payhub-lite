<?php

use App\Accounts\Notifications\PayhubEmailCode;
use App\Accounts\Notifications\PayhubResetPassword;
use App\Models\User;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('sends the password reset with Payhub wording', function () {
    config(['app.name' => 'payhub-lite']);
    $user = User::factory()->create(['email' => 'ops@payhub.test']);
    Notification::fake();

    Livewire::test(RequestPasswordReset::class)->fillForm(['email' => 'ops@payhub.test'])->call('request');

    Notification::assertSentTo($user, PayhubResetPassword::class);
    $notification = new PayhubResetPassword('token-123');
    $notification->url = 'https://payhub.test/admin/password-reset/reset?token=token-123';
    $mail = $notification->toMail($user);
    expect($mail->subject)->toContain('Reset your payhub-lite password');
    expect($mail->viewData['url'])->toContain('token-123');
});

it('asks an unverified operator to confirm their email before using the panel', function () {
    $this->actingAs(User::factory()->create(['email_verified_at' => null]));

    $this->get('/admin')->assertRedirect();
    expect(str_contains((string) $this->get('/admin')->headers->get('Location'), 'email-verification'))->toBeTrue();
});

it('offers a code by email as a second factor, sent with Payhub wording', function () {
    $providers = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders();
    expect(collect($providers)->contains(fn ($p) => $p instanceof EmailAuthentication))->toBeTrue();

    $user = User::factory()->create();
    $user->toggleEmailAuthentication(true);
    expect($user->hasEmailAuthentication())->toBeTrue();
    $mail = (new PayhubEmailCode('123456', 10))->toMail($user);
    expect($mail->subject)->toContain('sign-in code');
    expect($mail->viewData['code'])->toBe('123456');
});

it('does not offer passkeys, which this Filament version does not ship', function () {
    foreach (Filament::getPanel('admin')->getMultiFactorAuthenticationProviders() as $provider) {
        expect(class_basename($provider))->not->toContain('WebAuthn');
        expect(class_basename($provider))->not->toContain('Passkey');
    }
});
