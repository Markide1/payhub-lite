<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 30)->unique();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->enum('mode', ['test', 'live']);
            $table->unsignedBigInteger('provider_connection_id');
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('KES');
            $table->string('status', 30)->default('CREATED');
            $table->string('merchant_reference', 100)->nullable();
            $table->string('description', 190)->nullable();
            $table->string('payer_name', 120)->nullable();
            $table->string('payer_email', 190)->nullable();
            $table->string('payer_phone', 15)->nullable();
            $table->char('payer_phone_hash', 64)->nullable();
            $table->string('idempotency_key', 100)->nullable();
            $table->char('request_fingerprint', 64)->nullable();
            $table->string('return_url', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamps();

            // Connection must belong to the same merchant and mode as the payment.
            $table->foreign(['provider_connection_id', 'merchant_id', 'mode'])
                ->references(['id', 'merchant_id', 'mode'])->on('provider_connections')->restrictOnDelete();

            $table->unique(['merchant_id', 'mode', 'idempotency_key']);
            $table->index(['merchant_id', 'mode', 'merchant_reference']);
            $table->index(['status', 'expires_at']);
            $table->index(['provider_connection_id', 'status']);
            $table->index('payer_phone_hash');
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_positive CHECK (amount_minor > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
