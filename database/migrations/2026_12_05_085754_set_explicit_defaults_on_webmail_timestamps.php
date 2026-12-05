<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cached_messages' => 'cached_at', 'snoozed_messages' => 'wake_at', 'security_events' => 'expires_at'] as $table => $column) {
            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->timestamp($column)->useCurrent()->change();
            });
        }
    }

    /**
     * Retain compatibility defaults on rollback because removing them can make
     * these required timestamp columns invalid on strict legacy MySQL servers.
     */
    public function down(): void {}
};
