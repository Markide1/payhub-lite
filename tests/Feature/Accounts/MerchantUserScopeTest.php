<?php

use App\Accounts\Notifications\MerchantInvitation;
use App\Filament\Resources\Merchants\MerchantResource;
use App\Filament\Resources\Merchants\Pages\CreateMerchant;
use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Filament\Resources\Merchants\Pages\ListMerchants;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\User;
use App\Payments\Enums\MerchantStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\Make;

uses(RefreshDatabase::class);

function merchantUser(Merchant $m): User
{
    return User::factory()->create(['role' => 'merchant', 'merchant_id' => $m->id]);
}

it('lets a merchant user see only their own merchant', function () {
    $mine = Make::merchant(['name' => 'Mine Ltd']);
    $theirs = Make::merchant(['name' => 'Theirs Ltd']);
    $this->actingAs(merchantUser($mine));

    Livewire::test(ListMerchants::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
    $this->get("/admin/merchants/{$theirs->getRouteKey()}/edit")->assertNotFound();
    $this->get("/admin/merchants/{$mine->getRouteKey()}/edit")->assertOk();
});

it('does not let a merchant user create merchants or change status and return hosts', function () {
    $mine = Make::merchant(['status' => 'active', 'allowed_return_hosts' => ['shop.mine.example']]);
    $this->actingAs(merchantUser($mine));

    expect(MerchantResource::canCreate())->toBeFalse();
    Livewire::test(EditMerchant::class, ['record' => $mine->getRouteKey()])
        ->assertFormFieldDoesNotExist('status')
        ->assertFormFieldDoesNotExist('allowed_return_hosts')
        ->fillForm(['name' => 'Renamed Ltd', 'contact_email' => 'ops@mine.example'])
        ->call('save')
        ->assertHasNoFormErrors();

    $mine->refresh();
    expect($mine->name)->toBe('Renamed Ltd');
    expect($mine->status)->toBe(MerchantStatus::Active);
    expect($mine->allowed_return_hosts)->toBe(['shop.mine.example']);
});

it('lets the operator see and change everything', function () {
    $merchant = Make::merchant(['status' => 'active']);
    $this->actingAs(User::factory()->create());

    expect(MerchantResource::canCreate())->toBeTrue();
    Livewire::test(EditMerchant::class, ['record' => $merchant->getRouteKey()])
        ->assertFormFieldExists('status')
        ->fillForm(['status' => MerchantStatus::Suspended->value])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($merchant->refresh()->status)->toBe(MerchantStatus::Suspended);
});

it('keeps a merchant user out of the panel once their merchant is suspended', function () {
    $mine = Make::merchant(['status' => 'suspended']);
    expect(merchantUser($mine)->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

it('emails an invitation automatically when an operator creates a merchant', function () {
    Notification::fake();
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateMerchant::class)
        ->fillForm(['name' => 'New Shop', 'contact_email' => 'owner@newshop.example', 'status' => 'active'])
        ->call('create')
        ->assertHasNoFormErrors();

    Notification::assertSentOnDemand(MerchantInvitation::class);
    expect(Invitation::where('email', 'owner@newshop.example')->exists())->toBeTrue();
});
