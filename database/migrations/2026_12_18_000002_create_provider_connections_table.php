<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_connections', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 30)->unique();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->enum('mode', ['test', 'live']);
            $table->enum('provider', ['paystack', 'daraja_stk', 'till_manual']);
            $table->string('label', 80);
            $table->text('credentials')->nullable();   // encrypted:array cast, never logged
            $table->string('till_number', 20)->nullable();
            $table->string('shortcode', 20)->nullable();
            $table->enum('status', ['draft', 'verified', 'disabled'])->default('draft');
            $table->timestamp('verified_at')->nullable();
            $table->unsignedSmallInteger('key_version')->default(1);
            $table->timestamps();

            // Target of composite foreign keys: a payment's connection must share its merchant and mode.
            $table->unique(['id', 'merchant_id', 'mode']);
            $table->unique(['merchant_id', 'provider', 'mode', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_connections');
    }
};
