<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('profile_key', 64);
            $table->string('remote_login');
            $table->char('identity_hash', 64)->unique();
            $table->string('display_address');
            $table->string('display_name')->nullable();
            $table->string('auth_type', 16)->default('password');
            $table->string('status', 32)->default('reconnect_required');
            $table->json('capabilities')->nullable();
            $table->timestamp('capabilities_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'user_id']);
        });
        Schema::create('account_credentials', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->string('kind', 16);
            $table->text('secret');
            $table->string('key_version', 32);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('mail_identities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->string('display_name');
            $table->string('address');
            $table->string('reply_to')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_identities');
        Schema::dropIfExists('account_credentials');
        Schema::dropIfExists('mail_accounts');
    }
};
