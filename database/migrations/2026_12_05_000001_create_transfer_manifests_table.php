<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_manifests', function (Blueprint $table) {
            $table->id();
            $table->string('manifest_number', 40)->unique();
            $table->foreignId('coordinator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('security_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('class_name', 150);
            $table->string('security_desk', 150)->default('Main Security Desk');
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'submitted', 'received', 'confirmed'])
                ->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('custody_confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['coordinator_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('transfer_manifest_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_manifest_id')
                ->constrained('transfer_manifests')
                ->cascadeOnDelete();
            $table->foreignId('lost_report_id')
                ->nullable()
                ->constrained('lost_reports')
                ->nullOnDelete();
            $table->string('item_name', 150);
            $table->string('category', 80)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['transfer_manifest_id', 'lost_report_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_manifest_items');
        Schema::dropIfExists('transfer_manifests');
    }
};
