<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps the admin panel behind a login', function () {
    $this->get('/admin')->assertRedirect();
});

it('lets a signed in operator reach the dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
});

it('lets an operator store an authenticator secret and recovery codes encrypted', function () {
    $user = User::factory()->create();

    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $user->saveAppAuthenticationRecoveryCodes(['abc-123', 'def-456']);

    $raw = $user->newQuery()->toBase()->where('id', $user->id)->first();
    expect($raw->app_authentication_secret)->not->toContain('JBSWY3DPEHPK3PXP');
    expect($raw->app_authentication_recovery_codes)->not->toContain('abc-123');
    $fresh = User::find($user->id);
    expect($fresh->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP');
    expect($fresh->getAppAuthenticationRecoveryCodes())->toBe(['abc-123', 'def-456']);
    expect(array_key_exists('app_authentication_secret', $fresh->toArray()))->toBeFalse();
});

it('offers an authenticator app for two-factor login', function () {
    expect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())->not->toBe([]);
});
