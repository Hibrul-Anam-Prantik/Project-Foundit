<?php

namespace Database\Seeders;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R12 (Profile & Notification Preferences).
 * Run with: php artisan db:seed --class=R12ProfileSeeder
 */
class R12ProfileSeeder extends Seeder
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

        NotificationPreference::forUser($student->id);
    }
}
