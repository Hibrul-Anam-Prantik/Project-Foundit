<?php

namespace Database\Seeders;

use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R17 (Claim Requests).
 * Run with: php artisan db:seed --class=R17ClaimRequestSeeder
 */
class R17ClaimRequestSeeder extends Seeder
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

        $item = FoundItem::firstOrCreate(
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

        ClaimRequest::firstOrCreate(
            ['found_item_id' => $item->id, 'claimant_id' => $student->id],
            [
                'proof_description' => 'Has a tiny white scratch next to the USB-C port and a braided black cable attached.',
                'status' => ClaimRequest::STATUS_PENDING,
            ]
        );
    }
}
