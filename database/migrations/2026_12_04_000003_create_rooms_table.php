<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R13: Campus Locations - rooms inside a building.
     *
     * `floor` is stored as a number (0 = ground floor) so rooms can be sorted
     * naturally. Room numbers only need to be unique inside their building,
     * because two buildings can both have a "204".
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();

            // Deleting a building removes every room inside it.
            $table->foreignId('building_id')
                ->constrained('buildings')
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('floor')->default(0);
            $table->string('room_number', 50);
            $table->timestamps();

            // The same room number may exist in different buildings, but not
            // twice inside one building.
            $table->unique(['building_id', 'room_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
