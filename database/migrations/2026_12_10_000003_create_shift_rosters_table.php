<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R20: Coordinator Shift Roster.
     *
     * Mirrors the ShiftRoster class in the design: one coordinator is
     * assigned to a date and a start/end time. Times are stored as short
     * strings ("09:00") because the diagram types them as String.
     */
    public function up(): void
    {
        Schema::create('shift_rosters', function (Blueprint $table) {
            $table->id();

            // The class coordinator taking this shift.
            $table->foreignId('coordinator_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('shift_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);

            $table->timestamps();

            // The roster is shown date by date, so this keeps that sort cheap.
            $table->index(['shift_date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_rosters');
    }
};
