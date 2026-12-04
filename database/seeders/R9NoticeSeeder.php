<?php

namespace Database\Seeders;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R9 (Campus Notice Board).
 * Run with: php artisan db:seed --class=R9NoticeSeeder
 */
class R9NoticeSeeder extends Seeder
{
    public function run(): void
    {
        // Security staff account used to demo publishing/pinning notices.
        $security = User::firstOrCreate(
            ['email' => 'security.demo@g.bracu.ac.bd'],
            [
                'name' => 'Demo Security',
                'password' => Hash::make('password123'),
                'role' => 'security',
                'student_id' => null,
                'department' => 'Campus Security',
                'phone' => '01700000001',
            ]
        );

        Notice::firstOrCreate(
            ['title' => 'Campus closed for maintenance on Friday'],
            [
                'posted_by_id' => $security->id,
                'body' => 'The campus will be closed this Friday from 8:00 AM to 4:00 PM for electrical maintenance. Please plan your visits accordingly.',
                'is_pinned' => true,
                'posted_at' => now()->subHours(2),
            ]
        );

        Notice::firstOrCreate(
            ['title' => 'Lost items now stored in the security office'],
            [
                'posted_by_id' => $security->id,
                'body' => 'All found items handed to security are now stored in the ground-floor security office. Bring your student ID when claiming an item.',
                'is_pinned' => false,
                'posted_at' => now()->subDay(),
            ]
        );

        Notice::firstOrCreate(
            ['title' => 'New notice board is live'],
            [
                'posted_by_id' => $security->id,
                'body' => 'Campus security will use this board for urgent alerts and reminders. Check it before travelling to campus.',
                'is_pinned' => false,
                'posted_at' => now()->subDays(3),
            ]
        );
    }
}
