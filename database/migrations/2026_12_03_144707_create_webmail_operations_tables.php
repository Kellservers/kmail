<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('snoozed_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('message_reference_id');
            $table->uuid('origin_folder_id');
            $table->timestamp('wake_at')->useCurrent();
            $table->string('state', 32)->default('pending');
            $table->json('recovery')->nullable();
            $table->timestamps();
            $table->foreign(['message_reference_id', 'account_id'])->references(['id', 'account_id'])->on('message_references')->restrictOnDelete();
            $table->foreign(['origin_folder_id', 'account_id'])->references(['id', 'account_id'])->on('mail_folders')->restrictOnDelete();
            $table->index(['state', 'wake_at']);
        });
        Schema::create('mutation_operations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('message_reference_id')->nullable();
            $table->string('kind', 32);
            $table->string('state', 32)->default('pending');
            $table->json('reconciliation')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
            $table->foreign(['message_reference_id', 'account_id'])->references(['id', 'account_id'])->on('message_references')->restrictOnDelete();
            $table->index(['account_id', 'state']);
        });
        Schema::create('security_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('account_id')->nullable()->constrained('mail_accounts')->nullOnDelete();
            $table->string('event_type', 64);
            $table->json('context')->nullable();
            $table->timestamp('expires_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('mutation_operations');
        Schema::dropIfExists('snoozed_messages');
    }
};
