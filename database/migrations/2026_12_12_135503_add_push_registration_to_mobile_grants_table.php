<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_grants', function (Blueprint $table): void {
            $table->text('push_fid')->nullable();
            $table->char('push_fid_hash', 64)->nullable();
            $table->boolean('push_enabled')->default(false)->index();
            $table->unsignedBigInteger('push_uidnext')->default(0);
            $table->unsignedBigInteger('push_uidvalidity')->default(0);
            $table->timestamp('push_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_grants', function (Blueprint $table): void {
            $table->dropIndex(['push_enabled']);
            $table->dropColumn(['push_fid', 'push_fid_hash', 'push_enabled', 'push_uidnext', 'push_uidvalidity', 'push_checked_at']);
        });
    }
};
