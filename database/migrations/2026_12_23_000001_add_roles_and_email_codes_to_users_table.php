<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // operator: the Payhub team. merchant: a person who works for one merchant and sees only that merchant.
            $table->string('role', 20)->default('operator')->after('email');
            $table->foreignId('merchant_id')->nullable()->after('role')->constrained()->restrictOnDelete();
            // Two-factor login by a code sent to the operator's email.
            $table->boolean('has_email_authentication')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['merchant_id']);
            $table->dropColumn(['role', 'merchant_id', 'has_email_authentication']);
        });
    }
};
