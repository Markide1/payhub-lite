<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('till_statement_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_connection_id')->constrained()->restrictOnDelete();
            $table->char('file_sha256', 64);
            $table->string('original_name', 190);
            $table->string('storage_path', 300);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_new')->default(0);
            $table->enum('status', ['pending', 'parsed', 'failed'])->default('pending');
            $table->timestamps();

            $table->unique(['provider_connection_id', 'file_sha256']);
        });

        Schema::create('till_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('till_statement_import_id')->constrained()->restrictOnDelete();
            $table->foreignId('provider_connection_id')->constrained()->restrictOnDelete();
            $table->string('receipt_reference', 40);
            $table->unsignedBigInteger('amount_minor');
            $table->timestamp('paid_at');            // converted from East Africa Time to UTC on import
            $table->char('payer_phone_hash', 64)->nullable();
            $table->string('payer_phone_masked', 20)->nullable();
            $table->json('raw_row')->nullable();
            $table->enum('match_status', ['unmatched', 'matched', 'ambiguous', 'ignored', 'reversed'])->default('unmatched');
            $table->foreignId('matched_attempt_id')->nullable()->unique()->constrained('payment_attempts')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            // Explicit name: the generated one exceeds MySQL's 64 character identifier limit.
            $table->unique(['provider_connection_id', 'receipt_reference'], 'till_tx_conn_receipt_unique');
            $table->index(['match_status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('till_transactions');
        Schema::dropIfExists('till_statement_imports');
    }
};
