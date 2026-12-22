<?php

namespace Database\Seeders;

use App\Models\BountyPledge;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R10 (Bounty Pledges).
 * Run with: php artisan db:seed --class=R10BountyPledgeSeeder
 */
class R10BountyPledgeSeeder extends Seeder
{
    public function run(): void
    {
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

        $report = LostReport::firstOrCreate(
            ['user_id' => $student->id, 'item_name' => 'Black Lenovo 65W Laptop Charger'],
            [
                'category' => 'electronics',
                'description' => 'USB-C 65W charger with a small white sticker on the adapter brick.',
                'lost_date' => now()->subDays(2)->toDateString(),
                'location' => 'UB2 Building - Room 204',
                'status' => LostReport::STATUS_SEARCHING,
            ]
        );

        BountyPledge::firstOrCreate(
            ['user_id' => $student->id, 'lost_report_id' => $report->id],
            [
                'amount' => 500.00,
                'currency' => 'BDT',
                'message' => 'Needed urgently for final project defense — reward pledged at Security Desk.',
                'status' => BountyPledge::STATUS_ACTIVE,
                'pledged_at' => now(),
            ]
        );
    }
}
