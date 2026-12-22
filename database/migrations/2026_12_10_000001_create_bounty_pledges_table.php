<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for R10 (Bounty Pledges).
     *
     * Note on merge-conflict & dependency safety:
     * - `user_id` constrains to `users`, which exists in the base skeleton.
     * - `lost_report_id` is an indexed unsignedBigInteger so R10 can migrate
     *   independently in any order without foreign-key ordering errors.
     */
    public function up(): void
    {
        Schema::create('bounty_pledges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('lost_report_id')->index();

            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('BDT');
            $table->text('message')->nullable();
            $table->enum('status', ['active', 'fulfilled', 'withdrawn'])
                ->default('active');
            $table->timestamp('pledged_at')->useCurrent();

            $table->timestamps();

            $table->index(['lost_report_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bounty_pledges');
    }
};
