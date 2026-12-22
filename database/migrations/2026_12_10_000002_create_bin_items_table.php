<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R11: the found items currently sitting inside each storage bin.
     *
     * Deleting a bin also deletes its items (cascade), because an item row
     * only makes sense while its bin exists.
     */
    public function up(): void
    {
        Schema::create('bin_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('storage_bin_id')
                ->constrained('storage_bins')
                ->cascadeOnDelete();

            // What the found item is, as written on the intake label.
            $table->string('item_name', 150);

            // Optional extra detail, e.g. "black, cracked screen".
            $table->string('note', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bin_items');
    }
};
