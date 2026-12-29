<?php

use App\Filament\Resources\Merchants\Pages\CreateMerchant;
use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Models\Merchant;
use App\Models\User;
use App\Payments\Enums\MerchantStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('creates a merchant with a generated id and the chosen return hosts', function () {
    Livewire::test(CreateMerchant::class)
        ->fillForm([
            'name' => 'Acme Hosting',
            'contact_email' => 'billing@acme.example',
            'status' => MerchantStatus::Active->value,
            'allowed_return_hosts' => ['shop.acme.example'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $merchant = Merchant::where('name', 'Acme Hosting')->firstOrFail();
    expect($merchant->public_id)->toStartWith('mer_');
    expect($merchant->allowed_return_hosts)->toBe(['shop.acme.example']);
    expect($merchant->status)->toBe(MerchantStatus::Active);
});

it('requires a name and a valid email', function () {
    Livewire::test(CreateMerchant::class)
        ->fillForm(['name' => '', 'contact_email' => 'not-an-email', 'status' => 'active'])
        ->call('create')
        ->assertHasFormErrors(['name', 'contact_email']);

    expect(Merchant::count())->toBe(0);
});

it('suspends a merchant from the edit screen', function () {
    $merchant = Merchant::create(['name' => 'Old Shop', 'contact_email' => 'a@b.example', 'status' => 'active']);

    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->fillForm(['status' => MerchantStatus::Suspended->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($merchant->refresh()->status)->toBe(MerchantStatus::Suspended);
});

it('does not let anyone type in a public id', function () {
    Livewire::test(CreateMerchant::class)
        ->assertFormFieldDoesNotExist('public_id');
});
