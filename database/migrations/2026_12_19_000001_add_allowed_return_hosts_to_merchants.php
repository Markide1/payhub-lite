<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            // Hosts a payment's return_url may point to. Empty or null means no return_url is accepted.
            $table->json('allowed_return_hosts')->nullable()->after('contact_email');
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('allowed_return_hosts');
        });
    }
};
