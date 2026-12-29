<?php

use App\Models\Merchant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperatorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// The seeder reads config('payhub.operator.*'), so tests set config rather than environment variables.
function operatorConfig(string $email, ?string $password): void
{
    config(['payhub.operator.email' => $email, 'payhub.operator.password' => $password, 'payhub.operator.name' => 'Ops']);
}

it('creates one operator who can sign in with the configured password', function () {
    operatorConfig('ops@payhub.test', 'correct-horse-battery');

    $this->seed(OperatorSeeder::class);

    $user = User::where('email', 'ops@payhub.test')->firstOrFail();
    expect(Hash::check('correct-horse-battery', $user->password))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->isOperator())->toBeTrue();
    expect(User::count())->toBe(1);
});

it('never changes an existing operator when run again', function () {
    operatorConfig('ops@payhub.test', 'first-password-123');
    $this->seed(OperatorSeeder::class);
    operatorConfig('ops@payhub.test', 'second-password-456');
    $this->seed(OperatorSeeder::class);

    expect(User::count())->toBe(1);
    expect(Hash::check('first-password-123', User::first()->password))->toBeTrue();
});

it('generates a strong password when none is configured', function () {
    operatorConfig('gen@payhub.test', null);
    $this->seed(OperatorSeeder::class);

    expect(User::where('email', 'gen@payhub.test')->exists())->toBeTrue();
});

it('refuses to seed a production operator without a password', function () {
    operatorConfig('prod@payhub.test', null);
    app()['env'] = 'production';
    try {
        expect(fn () => app(OperatorSeeder::class)->__invoke())->toThrow(InvalidArgumentException::class);
    } finally {
        app()['env'] = 'testing';
    }
    expect(User::count())->toBe(0);
});

it('seeds the operator and the merchant together, and no random test user', function () {
    operatorConfig('ops@payhub.test', 'correct-horse-battery');
    $this->seed(DatabaseSeeder::class);

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
    expect(User::where('email', 'ops@payhub.test')->exists())->toBeTrue();
    expect(Merchant::where('name', 'Markide (own)')->exists())->toBeTrue();
});

it('offers a password reset page', function () {
    $this->get('/admin/password-reset/request')->assertOk();
});
