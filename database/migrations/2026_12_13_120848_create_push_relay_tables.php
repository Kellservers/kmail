<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_relay_installations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->char('token_hash', 64);
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('push_relay_registrations', function (Blueprint $table): void {
            $table->char('id', 64)->primary();
            $table->foreignUuid('installation_id')->constrained('push_relay_installations')->cascadeOnDelete();
            $table->uuid('account_id');
            $table->text('fid');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_relay_registrations');
        Schema::dropIfExists('push_relay_installations');
    }
};
