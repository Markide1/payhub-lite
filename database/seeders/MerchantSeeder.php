<?php

namespace Database\Seeders;

use App\Models\Merchant;
use App\Models\ProviderConnection;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use Illuminate\Database\Seeder;

/** Local development data: merchant 1 (you) with a test-mode manual Till connection. No secrets. */
class MerchantSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::firstOrCreate(
            ['name' => 'Markide (own)'],
            ['contact_email' => 'billing@markide.example', 'status' => 'active'],
        );

        ProviderConnection::firstOrCreate(
            ['merchant_id' => $merchant->id, 'provider' => Provider::TillManual, 'mode' => Mode::Test, 'label' => 'Own Till (test)'],
            ['status' => 'draft'],
        );
    }
}
