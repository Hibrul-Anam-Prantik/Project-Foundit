<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R9: Campus Notice Board.
     *
     * `posted_by_id` is the security/admin user who published the notice.
     * `is_pinned` lets security keep urgent alerts at the top of the board.
     */
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();

            // Deleting a user removes the notices they published.
            $table->foreignId('posted_by_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('title', 150);
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->timestamp('posted_at')->useCurrent();
            $table->timestamps();

            // The board orders pinned notices first, then newest.
            $table->index(['is_pinned', 'posted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notices');
    }
};
