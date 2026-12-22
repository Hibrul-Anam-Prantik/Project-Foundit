<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for R6 (Found Items).
     *
     * Note on merge-conflict & dependency safety:
     * - `reporter_id` constrains to `users`, which exists in the base skeleton.
     * - `category` and `location` are stored directly so R6 works standalone
     *   before R7 (categories) and R13 (buildings/rooms) are merged.
     * - `lost_report_id`, `category_id`, `building_id`, `room_id`, and
     *   `storage_bin_id` are nullable indexed columns so R1, R7, R11, and R13
     *   can link without altering this migration or causing FK ordering issues.
     */
    public function up(): void
    {
        // Existing main databases used found_items for classroom custody.
        if (Schema::hasColumn('found_items', 'room_sweep_id')) {
            Schema::rename('found_items', 'sweep_items');
        }

        Schema::create('found_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('item_name', 150);
            $table->string('category', 80)->default('other');
            $table->text('description');
            $table->string('item_condition', 80)->default('good');
            $table->date('found_date');
            $table->string('location', 255);
            $table->string('photo_path')->nullable();

            $table->enum('status', [
                'available',
                'claimed',
                'handed_over',
                'disposed',
                'in_class_custody',
                'pending_categorization',
            ])->default('available');

            // Optional cross-module linkage placeholders (R1, R7, R11, R13, R15)
            $table->unsignedBigInteger('lost_report_id')->nullable()->index();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->unsignedBigInteger('building_id')->nullable()->index();
            $table->unsignedBigInteger('room_id')->nullable()->index();
            $table->unsignedBigInteger('storage_bin_id')->nullable()->index();
            $table->date('hold_expires_at')->nullable();

            $table->timestamps();

            $table->index(['reporter_id', 'status']);
            $table->index(['status', 'found_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('found_items');

        if (Schema::hasTable('sweep_items')) {
            Schema::rename('sweep_items', 'found_items');
        }
    }
};
