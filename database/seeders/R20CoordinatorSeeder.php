<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for the R20 coordinator pool.
 * Makes sure each department has at least one user with the coordinator
 * role. Existing demo coordinators are reused, so running it again never
 * creates duplicates.
 *
 * Run with: php artisan db:seed --class=R20CoordinatorSeeder
 */
class R20CoordinatorSeeder extends Seeder
{
    public function run(): void
    {
        $departments = ['EEE', 'CSE', 'Pharmacy', 'Microbiology', 'Architecture'];

        foreach ($departments as $department) {
            // If this department already has a coordinator, keep them and
            // move on. No new user is created.
            $alreadyExists = User::where('role', 'coordinator')
                ->where('department', $department)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            // firstOrCreate also protects against duplicates by email if the
            // seeder is run more than once.
            User::firstOrCreate(
                ['email' => 'coordinator.'.strtolower($department).'.demo@g.bracu.ac.bd'],
                [
                    'name' => 'Demo Coordinator - '.$department,
                    'password' => Hash::make('password123'),
                    'role' => 'coordinator',
                    'student_id' => null,
                    'department' => $department,
                    'phone' => null,
                ]
            );
        }
    }
}
