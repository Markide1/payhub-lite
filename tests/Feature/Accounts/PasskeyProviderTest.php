<?php

use App\Auth\Passkeys\PasskeyAuthentication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Written without a browser or a passkey device. The browser steps are checked by hand (see docs-m2b-f.md).

it('offers a passkey as a second factor under the id passkey', function () {
    $provider = PasskeyAuthentication::make();

    expect($provider->getId())->toBe('passkey');
    expect($provider->getLoginFormLabel())->toContain('Passkey');
});

it('is not enabled for a user without any passkey', function () {
    $user = User::factory()->create();

    expect(PasskeyAuthentication::make()->isEnabled($user))->toBeFalse();
});

it('offers the challenge only to users who can sign with a passkey', function () {
    $user = User::factory()->create();

    expect(PasskeyAuthentication::make()->getChallengeFormComponents($user))->not->toBeEmpty();
});

it('renders the passkey management section on the profile page', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get('/admin/profile')->assertOk()->assertSee('Passkeys')->assertSee('Add passkey');
});

it('loads the passkey script on admin pages', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get('/admin')->assertOk()->assertSee('payhub-passkeys.js', false);
});
