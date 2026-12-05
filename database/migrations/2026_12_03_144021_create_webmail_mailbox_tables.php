<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_folders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->text('remote_path');
            $table->char('path_hash', 64);
            $table->string('delimiter', 8)->nullable();
            $table->string('role', 32)->nullable();
            $table->boolean('subscribed')->default(true);
            $table->unsignedBigInteger('uidvalidity')->nullable();
            $table->unsignedBigInteger('uidnext')->nullable();
            $table->string('highest_modseq', 32)->nullable();
            $table->unsignedInteger('message_count')->nullable();
            $table->unsignedInteger('unread_count')->nullable();
            $table->timestamps();
            $table->unique(['account_id', 'path_hash']);
            $table->unique(['id', 'account_id']);
        });
        Schema::create('message_references', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('folder_id');
            $table->unsignedBigInteger('uidvalidity');
            $table->unsignedBigInteger('uid');
            $table->string('message_id', 998)->nullable();
            $table->string('provider_id')->nullable();
            $table->string('resolution_state', 24)->default('resolved');
            $table->timestamps();
            $table->foreign(['folder_id', 'account_id'])->references(['id', 'account_id'])->on('mail_folders')->cascadeOnDelete();
            $table->unique(['account_id', 'folder_id', 'uidvalidity', 'uid'], 'message_remote_identity_unique');
            $table->unique(['id', 'account_id']);
        });
        Schema::create('cached_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_reference_id')->unique()->constrained('message_references')->cascadeOnDelete();
            $table->string('subject', 998)->nullable();
            $table->json('sender')->nullable();
            $table->json('recipients')->nullable();
            $table->json('flags')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->boolean('has_attachments')->default(false);
            $table->timestamp('received_at')->nullable();
            $table->timestamp('cached_at')->useCurrent()->index();
            $table->timestamps();
        });
        Schema::create('sync_states', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('folder_id');
            $table->string('strategy', 32)->default('poll');
            $table->json('cursor')->nullable();
            $table->unsignedBigInteger('version')->default(0);
            $table->uuid('lease_token')->nullable();
            $table->timestamp('lease_expires_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('next_sync_at')->nullable()->index();
            $table->string('last_error_code', 64)->nullable();
            $table->timestamps();
            $table->foreign(['folder_id', 'account_id'])->references(['id', 'account_id'])->on('mail_folders')->cascadeOnDelete();
            $table->unique(['account_id', 'folder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_states');
        Schema::dropIfExists('cached_messages');
        Schema::dropIfExists('message_references');
        Schema::dropIfExists('mail_folders');
    }
};
