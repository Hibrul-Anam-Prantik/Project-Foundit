<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R13: Campus Locations - buildings.
     *
     * A building is the top level of a campus location. Rooms belong to a
     * building, so deleting a building also removes its rooms (see the rooms
     * migration's cascade rule).
     */
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();

            // Short label such as "MB"; optional so a building can be added
            // before someone knows its official code.
            $table->string('code', 20)->nullable()->unique();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
