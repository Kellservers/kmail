<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signatures', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->uuid('identity_id')->nullable();
            $table->string('title', 128);
            $table->text('body_text')->nullable();
            $table->text('body_html')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->foreign(['identity_id', 'account_id'])->references(['id', 'account_id'])->on('mail_identities')->restrictOnDelete();
        });
        Schema::create('mail_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('account_id')->nullable();
            $table->string('title', 128);
            $table->string('subject', 998)->nullable();
            $table->text('body_text')->nullable();
            $table->text('body_html')->nullable();
            $table->timestamps();
            $table->foreign(['account_id', 'user_id'])->references(['id', 'user_id'])->on('mail_accounts')->cascadeOnDelete();
        });
        Schema::create('mail_filters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->string('name', 128);
            $table->json('conditions');
            $table->json('actions');
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('enabled')->default(false);
            $table->string('remote_script')->nullable();
            $table->timestamps();
            $table->index(['account_id', 'priority']);
        });
        Schema::create('blocked_senders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('account_id')->constrained('mail_accounts')->cascadeOnDelete();
            $table->string('kind', 16)->default('address');
            $table->string('normalized_value');
            $table->timestamps();
            $table->unique(['account_id', 'kind', 'normalized_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_senders');
        Schema::dropIfExists('mail_filters');
        Schema::dropIfExists('mail_templates');
        Schema::dropIfExists('signatures');
    }
};
