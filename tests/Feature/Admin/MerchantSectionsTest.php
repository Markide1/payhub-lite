<?php

use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Filament\Resources\Merchants\RelationManagers\ApiKeysRelationManager;
use App\Filament\Resources\Merchants\RelationManagers\ConnectionsRelationManager;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\ProviderConnection;
use App\Payments\Enums\Provider;
use App\Payments\Services\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\Make;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(Make::user());
    $this->merchant = Make::merchant();
});

function rm(string $class, $merchant)
{
    return Livewire::test($class, ['ownerRecord' => $merchant, 'pageClass' => EditMerchant::class]);
}

it('adds a Paystack connection, stores the secret key encrypted and never shows it back', function () {
    rm(ConnectionsRelationManager::class, $this->merchant)
        ->callTableAction('create', data: [
            'provider' => Provider::Paystack->value, 'mode' => 'test', 'label' => 'Shop Paystack',
            'secret_key' => 'sk_test_SECRET123',
        ])
        ->assertHasNoTableActionErrors();

    $connection = ProviderConnection::where('label', 'Shop Paystack')->firstOrFail();
    expect($connection->credentials['secret_key'])->toBe('sk_test_SECRET123');
    expect($connection->status)->toBe('draft');
    expect(json_encode(AuditLog::all()))->not->toContain('sk_test_SECRET123');
    expect(json_encode($connection->fresh()->toArray()))->not->toContain('sk_test_SECRET123');
});

it('keeps stored secrets when the edit form is left blank, and replaces them when filled', function () {
    $connection = Make::connection($this->merchant, ['provider' => Provider::Paystack, 'label' => 'Old', 'credentials' => ['secret_key' => 'sk_old']]);

    rm(ConnectionsRelationManager::class, $this->merchant)
        ->callTableAction('edit', $connection, data: ['label' => 'Renamed', 'secret_key' => ''])
        ->assertHasNoTableActionErrors();
    expect($connection->refresh()->label)->toBe('Renamed');
    expect($connection->credentials['secret_key'])->toBe('sk_old');

    rm(ConnectionsRelationManager::class, $this->merchant)
        ->callTableAction('edit', $connection, data: ['label' => 'Renamed', 'secret_key' => 'sk_new'])
        ->assertHasNoTableActionErrors();
    expect($connection->refresh()->credentials['secret_key'])->toBe('sk_new');
});

it('refuses to move a connection to another provider or mode', function () {
    $connection = Make::connection($this->merchant, ['provider' => Provider::Paystack, 'mode' => 'test', 'label' => 'Keep']);

    rm(ConnectionsRelationManager::class, $this->merchant)
        ->callTableAction('edit', $connection, data: ['provider' => Provider::TillManual->value, 'mode' => 'test', 'label' => 'Keep']);

    expect($connection->refresh()->provider)->toBe(Provider::Paystack);
});

it('issues an API key, shows the plain key once and stores only its hash', function () {
    rm(ApiKeysRelationManager::class, $this->merchant)
        ->callTableAction('create', data: ['name' => 'Shop server', 'mode' => 'test', 'scopes' => ['payments:read']])
        ->assertHasNoTableActionErrors();

    $key = ApiKey::where('name', 'Shop server')->firstOrFail();
    expect($key->scopes)->toBe(['payments:read']);
    expect($key->key_hash)->toHaveLength(64);
    expect($key->key_hash)->not->toMatch('/^phk_/');
});

it('revokes an API key that then stops working', function () {
    $plain = Make::apiKey($this->merchant);
    $key = ApiKey::where('key_hash', ApiKeyGenerator::hash($plain))->firstOrFail();

    rm(ApiKeysRelationManager::class, $this->merchant)->callTableAction('revoke', $key);

    expect($key->refresh()->isActive())->toBeFalse();
    $this->withHeaders(['Authorization' => 'Bearer '.$plain])->getJson('/api/v1/payments')->assertStatus(401);
});
