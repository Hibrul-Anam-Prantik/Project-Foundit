<?php

namespace Database\Seeders;

use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R6 (Found Items).
 * Run with: php artisan db:seed --class=R6FoundItemSeeder
 */
class R6FoundItemSeeder extends Seeder
{
    public function run(): void
    {
        $security = User::firstOrCreate(
            ['email' => 'security.demo@bracu.ac.bd'],
            [
                'name' => 'Campus Security Officer',
                'password' => Hash::make('password123'),
                'role' => 'security',
                'department' => 'Campus Security',
                'phone' => '01711111111',
            ]
        );

        $student = User::firstOrCreate(
            ['email' => 'student.demo@g.bracu.ac.bd'],
            [
                'name' => 'Demo Student',
                'password' => Hash::make('password123'),
                'role' => 'student',
                'student_id' => '22101042',
                'department' => 'CSE',
                'phone' => '01700000000',
            ]
        );

        FoundItem::firstOrCreate(
            ['item_name' => 'Black Anker PowerCore 10000mAh', 'location' => 'Library (Level 3)'],
            [
                'reporter_id' => $security->id,
                'category' => 'electronics',
                'item_condition' => 'good',
                'description' => 'Matte black power bank left at quiet study booth 14.',
                'found_date' => now()->subDays(1)->toDateString(),
                'status' => FoundItem::STATUS_AVAILABLE,
            ]
        );

        FoundItem::firstOrCreate(
            ['item_name' => 'Stainless Steel Insulated Flask', 'location' => 'Main Cafeteria'],
            [
                'reporter_id' => $student->id,
                'category' => 'accessories',
                'item_condition' => 'fair',
                'description' => 'Blue insulated water bottle with minor dent at the base.',
                'found_date' => now()->subDays(2)->toDateString(),
                'status' => FoundItem::STATUS_AVAILABLE,
            ]
        );
    }
}
