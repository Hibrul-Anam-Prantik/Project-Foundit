<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registered_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('department', 150);
            $table->string('item_name', 150);
            $table->string('category', 80);
            $table->string('asset_tag', 100)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('location', 255)->nullable();
            $table->enum('status', ['registered', 'missing', 'recovered'])->default('registered');
            $table->timestamps();

            $table->index(['department', 'status']);
            $table->index(['category', 'item_name']);
        });

        Schema::create('found_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posted_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->string('category', 80);
            $table->text('description');
            $table->date('found_date');
            $table->string('location', 255);
            $table->enum('status', ['open', 'department_alerted'])->default('open');
            $table->timestamps();

            $table->index(['category', 'item_name']);
            $table->index(['status', 'found_date']);
        });

        Schema::create('department_asset_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_asset_id')
                ->constrained('department_assets')
                ->cascadeOnDelete();
            $table->foreignId('found_post_id')
                ->constrained('found_posts')
                ->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['department_asset_id', 'found_post_id']);
            $table->index(['read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_asset_matches');
        Schema::dropIfExists('found_posts');
        Schema::dropIfExists('department_assets');
    }
};
