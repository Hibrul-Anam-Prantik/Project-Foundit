<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R11: Physical Inventory Bins.
     *
     * A bin is one storage container at the security desk. `capacity` is how
     * many items it can hold; the number of rows in `bin_items` is how many
     * items are actually in it, so we never store the same number twice.
     */
    public function up(): void
    {
        Schema::create('storage_bins', function (Blueprint $table) {
            $table->id();

            // Short label printed on the physical bin, e.g. BIN-01.
            $table->string('code', 30)->unique();

            // How many items fit in this bin.
            $table->unsignedInteger('capacity')->default(10);

            // Optional reminder, e.g. "Main desk - electronics".
            $table->string('note', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_bins');
    }
};
