<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 30)->unique();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_connection_id')->constrained()->restrictOnDelete();
            $table->enum('channel', ['paystack_checkout', 'paystack_stk', 'daraja_stk', 'till_manual']);
            $table->string('status', 30)->default('INITIATED');
            $table->string('provider_reference', 120)->nullable();
            $table->string('receipt_reference', 40)->nullable();
            $table->char('callback_token', 40)->nullable()->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('phone', 15)->nullable();
            $table->json('raw_response')->nullable();   // redacted
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            // Set to payment_id only when this attempt succeeds. UNIQUE => one success per payment.
            $table->unsignedBigInteger('success_lock')->nullable()->unique();
            $table->timestamps();

            // Explicit names: the generated ones exceed MySQL's 64 character identifier limit.
            $table->unique(['provider_connection_id', 'provider_reference'], 'attempts_conn_provider_ref_unique');
            $table->unique(['provider_connection_id', 'receipt_reference'], 'attempts_conn_receipt_ref_unique');
        });

        DB::statement('ALTER TABLE payment_attempts ADD CONSTRAINT attempts_amount_positive CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE payment_attempts ADD CONSTRAINT attempts_lock_matches_payment CHECK (success_lock IS NULL OR success_lock = payment_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
