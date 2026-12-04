<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->string('title', 128);
            $table->string('color', 16)->default('#3525CD');
            $table->string('remote_keyword', 128)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['account_id', 'title']);
            $table->unique(['id', 'account_id']);
        });
        Schema::create('message_labels', function (Blueprint $table): void {
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('label_id');
            $table->uuid('message_reference_id');
            $table->string('sync_status', 24)->default('local');
            $table->timestamps();
            $table->primary(['label_id', 'message_reference_id']);
            $table->foreign(['label_id', 'account_id'])->references(['id', 'account_id'])->on('labels')->cascadeOnDelete();
            $table->foreign(['message_reference_id', 'account_id'])->references(['id', 'account_id'])->on('message_references')->cascadeOnDelete();
        });
        Schema::create('user_preferences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->json('preferences');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('message_labels');
        Schema::dropIfExists('labels');
    }
};
