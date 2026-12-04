<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('display_name');
            $table->json('details')->nullable();
            $table->boolean('favorite')->default(false);
            $table->timestamps();
            $table->unique(['id', 'user_id']);
            $table->index(['user_id', 'display_name']);
        });
        Schema::create('contact_addresses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('contact_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32)->default('email');
            $table->string('address');
            $table->string('normalized_address')->index();
            $table->timestamps();
        });
        Schema::create('contact_groups', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 128);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
            $table->unique(['id', 'user_id']);
        });
        Schema::create('contact_group_members', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('group_id');
            $table->uuid('contact_id');
            $table->timestamps();
            $table->primary(['group_id', 'contact_id']);
            $table->foreign(['group_id', 'user_id'])->references(['id', 'user_id'])->on('contact_groups')->cascadeOnDelete();
            $table->foreign(['contact_id', 'user_id'])->references(['id', 'user_id'])->on('contacts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_group_members');
        Schema::dropIfExists('contact_groups');
        Schema::dropIfExists('contact_addresses');
        Schema::dropIfExists('contacts');
    }
};
