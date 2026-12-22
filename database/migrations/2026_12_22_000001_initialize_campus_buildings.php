<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('buildings')->exists()) {
            foreach (['Main Campus', 'Annex Building'] as $name) {
                DB::table('buildings')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Keep buildings because deleting them would cascade to user-created rooms.
    }
};
