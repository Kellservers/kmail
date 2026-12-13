<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_installations', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->uuid('installation_id')->unique();
        });
        DB::table('mobile_installations')->insert(['id' => 1, 'installation_id' => (string) Str::uuid()]);
        Schema::create('mobile_grants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('account_id');
            $table->foreign(['account_id', 'user_id'])->references(['id', 'user_id'])->on('mail_accounts')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('oauth_clients')->cascadeOnDelete();
            $table->string('device_name', 128);
            $table->string('platform', 16);
            $table->json('scopes');
            $table->char('server_policy', 64);
            $table->string('issuer', 255);
            $table->string('credential_kind', 16);
            $table->text('credential_secret')->nullable();
            $table->string('key_version', 32);
            $table->timestamp('credential_expires_at')->nullable();
            $table->timestamp('authorized_at')->useCurrent();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at', 'authorized_at']);
        });
        foreach (['oauth_auth_codes', 'oauth_access_tokens'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignUuid('mobile_grant_id')->nullable()->constrained('mobile_grants')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['oauth_access_tokens', 'oauth_auth_codes'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('mobile_grant_id');
            });
        }
        Schema::dropIfExists('mobile_grants');
        Schema::dropIfExists('mobile_installations');
    }
};
