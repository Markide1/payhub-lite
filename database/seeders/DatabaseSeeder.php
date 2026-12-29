<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Local and first-deploy data: the operator who signs in, and the merchant that is you. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OperatorSeeder::class,
            MerchantSeeder::class,
        ]);
    }
}
