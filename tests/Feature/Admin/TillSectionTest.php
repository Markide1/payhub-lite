<?php

use App\Filament\Resources\Merchants\Pages\EditMerchant;
use App\Filament\Resources\Merchants\RelationManagers\TillRowsRelationManager;
use App\Models\AuditLog;
use App\Models\TillTransaction;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Make;
use Tests\Support\TillFixtures as T;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payhub.phone_hash_key' => str_repeat('k', 64)]);
    Storage::fake('local');
    $this->actingAs(Make::user());
    $this->merchant = Make::merchant();
    $this->till = T::connection(['merchant_id' => $this->merchant->id]);
});

function tillRm($merchant)
{
    return Livewire::test(TillRowsRelationManager::class, ['ownerRecord' => $merchant, 'pageClass' => EditMerchant::class]);
}

it('imports a statement uploaded from the page and shows what was imported', function () {
    Storage::disk('local')->put('statement-uploads/sample.csv', file_get_contents(T::sample()));

    tillRm($this->merchant)
        ->callTableAction('create', data: ['connection' => $this->till->id, 'statement' => ['statement-uploads/sample.csv']])
        ->assertHasNoTableActionErrors();

    expect(TillTransaction::count())->toBe(3);
    expect(AuditLog::where('action', 'till.statement_imported')->count())->toBe(1);
});

it('refuses to import into a Till that belongs to another merchant', function () {
    $other = T::connection();   // another merchant's Till
    Storage::disk('local')->put('statement-uploads/sample.csv', file_get_contents(T::sample()));

    tillRm($this->merchant)
        ->callTableAction('create', data: ['connection' => $other->id, 'statement' => ['statement-uploads/sample.csv']]);

    expect(TillTransaction::count())->toBe(0);
});

it('matches an unclaimed row to a suggested payment with a reason', function () {
    $payment = Make::payment($this->till, ['amount_minor' => 150000, 'created_at' => now()->subHour()]);
    $row = T::row($this->till, 'RLK1AB2CD3', 150000);

    tillRm($this->merchant)
        ->callTableAction('match', $row, data: ['payment' => $payment->public_id, 'reason' => 'Matched by phone call'])
        ->assertHasNoTableActionErrors();

    expect($payment->refresh()->status)->toBe(S::Succeeded);
    expect($row->refresh()->match_status)->toBe('matched');
});

it('marks a row as not ours with a reason', function () {
    $row = T::row($this->till, 'RLK9ZZ9ZZ9', 2000);

    tillRm($this->merchant)->callTableAction('ignore', $row, data: ['reason' => 'Cash sale']);

    expect($row->refresh()->match_status)->toBe('ignored');
});

it('lists only rows that still need a decision', function () {
    $open = T::row($this->till, 'RLK1AB2CD3', 150000);
    $closed = T::row($this->till, 'RLK2EF4GH5', 200000, ['match_status' => 'ignored']);

    tillRm($this->merchant)
        ->assertCanSeeTableRecords([$open])
        ->assertCanNotSeeTableRecords([$closed]);
});
