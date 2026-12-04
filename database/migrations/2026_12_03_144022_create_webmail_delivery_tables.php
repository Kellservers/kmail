<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drafts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('identity_id')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->longText('content')->nullable();
            $table->uuid('remote_reference_id')->nullable();
            $table->string('status', 24)->default('editing');
            $table->timestamps();
            $table->unique(['id', 'account_id']);
            $table->foreign(['identity_id', 'account_id'])->references(['id', 'account_id'])->on('mail_identities')->restrictOnDelete();
            $table->foreign(['remote_reference_id', 'account_id'])->references(['id', 'account_id'])->on('message_references')->restrictOnDelete();
        });
        Schema::create('outbound_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('draft_id')->nullable();
            $table->string('message_id', 998);
            $table->uuid('idempotency_key');
            $table->longText('snapshot');
            $table->string('state', 32)->default('draft');
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->uuid('lease_token')->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->string('last_error_code', 64)->nullable();
            $table->timestamps();
            $table->foreign(['draft_id', 'account_id'])->references(['id', 'account_id'])->on('drafts')->restrictOnDelete();
            $table->unique(['account_id', 'idempotency_key']);
            $table->unique(['id', 'account_id']);
            $table->index(['state', 'scheduled_at']);
            $table->index(['state', 'next_attempt_at']);
        });
        Schema::create('delivery_recipients', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('outbound_message_id')->constrained()->cascadeOnDelete();
            $table->string('address');
            $table->string('state', 32)->default('pending');
            $table->string('diagnostic_code', 64)->nullable();
            $table->timestamps();
            $table->unique(['outbound_message_id', 'address']);
        });
        Schema::create('private_attachments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('draft_id')->nullable();
            $table->uuid('outbound_message_id')->nullable();
            $table->string('disk', 32)->default('webmail');
            $table->string('storage_key')->unique();
            $table->string('filename');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            $table->char('checksum', 64);
            $table->string('scan_status', 24)->default('pending');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->foreign(['draft_id', 'account_id'])->references(['id', 'account_id'])->on('drafts')->restrictOnDelete();
            $table->foreign(['outbound_message_id', 'account_id'])->references(['id', 'account_id'])->on('outbound_messages')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_attachments');
        Schema::dropIfExists('delivery_recipients');
        Schema::dropIfExists('outbound_messages');
        Schema::dropIfExists('drafts');
    }
};
