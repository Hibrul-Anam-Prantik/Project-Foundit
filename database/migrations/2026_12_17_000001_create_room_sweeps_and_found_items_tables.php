<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_sweeps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
            $table->string('class_name', 150);
            $table->string('room_name', 150);
            $table->timestamp('swept_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['coordinator_id', 'swept_at']);
        });

        Schema::create('sweep_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_sweep_id')->constrained('room_sweeps')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->string('category', 80)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['in_class', 'transferred'])->default('in_class');
            $table->timestamp('transferred_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::table('transfer_manifest_items', function (Blueprint $table) {
            $table->foreignId('found_item_id')
                ->nullable()
                ->unique()
                ->constrained('sweep_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transfer_manifest_items', function (Blueprint $table) {
            $table->dropUnique(['found_item_id']);
            $table->dropConstrainedForeignId('found_item_id');
        });

        Schema::dropIfExists('sweep_items');
        Schema::dropIfExists('room_sweeps');
    }
};
