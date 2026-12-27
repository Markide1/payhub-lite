<?php

use App\Models\TillTransaction;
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

it('imports a statement as a named operator', function () {
    $connection = T::connection();
    $user = T::user();

    $this->artisan('till:import', ['connection' => $connection->public_id, 'file' => T::sample(), '--user' => $user->id])
        ->expectsOutputToContain('Imported 3 new row(s) of 3')->assertSuccessful();

    expect(TillTransaction::count())->toBe(3);
});

it('refuses to import without an operator, for an unknown connection, or for the same file twice', function () {
    $connection = T::connection();
    $user = T::user();

    $this->artisan('till:import', ['connection' => $connection->public_id, 'file' => T::sample()])->assertFailed();
    $this->artisan('till:import', ['connection' => $connection->public_id, 'file' => T::sample(), '--user' => 99999])->assertFailed();
    $this->artisan('till:import', ['connection' => 'pcn_nope', 'file' => T::sample(), '--user' => $user->id])->assertFailed();

    $this->artisan('till:import', ['connection' => $connection->public_id, 'file' => T::sample(), '--user' => $user->id])->assertSuccessful();
    $this->artisan('till:import', ['connection' => $connection->public_id, 'file' => T::sample(), '--user' => $user->id])
        ->expectsOutputToContain('already imported')->assertFailed();
});

it('lists what needs a decision', function () {
    $connection = T::connection();
    T::row($connection, 'RLK1AB2CD3');
    T::claimed($connection, 'RLK2EF4GH5');

    $this->artisan('till:review')
        ->expectsOutputToContain('Statement rows nobody has claimed')
        ->expectsOutputToContain('Claims waiting for a statement row')
        ->expectsOutputToContain('Payments under review')
        ->assertSuccessful();
    $this->artisan('till:review', ['connection' => 'pcn_nope'])->assertFailed();
});

it('matches, ignores and resolves from the command line, always with a user and a reason', function () {
    $connection = T::connection();
    $user = T::user();
    $payment = Make::payment($connection);
    $row = T::row($connection, 'RLK1AB2CD3');
    $other = T::row($connection, 'RLK2EF4GH5', 99900);

    $this->artisan('till:match', ['row' => $row->id, 'payment' => $payment->public_id, '--user' => $user->id])->assertFailed();   // no reason
    $this->artisan('till:match', ['row' => $row->id, 'payment' => $payment->public_id, '--user' => $user->id, '--reason' => 'checked statement'])->assertSuccessful();
    expect($payment->refresh()->status)->toBe(S::Succeeded);

    $this->artisan('till:ignore', ['row' => $other->id, '--user' => $user->id, '--reason' => 'cash sale'])->assertSuccessful();
    expect($other->refresh()->match_status)->toBe('ignored');

    $this->artisan('payments:resolve', ['payment' => $payment->public_id, 'outcome' => 'failed', '--user' => $user->id, '--reason' => 'x'])->assertFailed();   // not under review
    $this->artisan('payments:resolve', ['payment' => 'pay_nope', 'outcome' => 'failed', '--user' => $user->id, '--reason' => 'x'])->assertFailed();
});
