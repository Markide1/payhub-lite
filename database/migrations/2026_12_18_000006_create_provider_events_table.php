<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_connection_id')->constrained()->restrictOnDelete();
            $table->string('provider', 20);
            $table->string('event_type', 80);
            $table->char('dedupe_key', 64);
            $table->boolean('signature_valid')->nullable();   // null = provider has no signature
            $table->longText('raw_body');
            $table->json('headers')->nullable();              // redacted
            $table->enum('status', ['received', 'processing', 'processed', 'ignored', 'failed'])->default('received');
            $table->text('error')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();

            $table->unique(['provider_connection_id', 'dedupe_key']);
            $table->index(['status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_events');
    }
};
