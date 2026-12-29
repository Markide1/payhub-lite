<?php

use App\Models\Merchant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds merchants and connections with generated public ids', function () {
    $this->seed(DatabaseSeeder::class);

    $merchant = Merchant::query()->where('name', 'Markide (own)')->firstOrFail();
    $connection = $merchant->connections()->firstOrFail();

    expect($merchant->public_id)->toStartWith('mer_');
    expect($connection->public_id)->toStartWith('pcn_');
});
