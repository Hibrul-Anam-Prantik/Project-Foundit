<?php

namespace Database\Seeders;

use App\Models\ShiftRoster;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Standalone seeder for R20 (Coordinator Shift Roster) demo shifts.
 * Run with: php artisan db:seed --class=R20ShiftSeeder
 */
class R20ShiftSeeder extends Seeder
{
    public function run(): void
    {
        // Make sure every department has a coordinator before assigning shifts.
        $this->call(R20CoordinatorSeeder::class);

        // Use the first coordinator of each department from the user table.
        $byDepartment = [];
        foreach (['CSE', 'EEE', 'Pharmacy', 'Microbiology', 'Architecture'] as $department) {
            $byDepartment[$department] = User::where('role', 'coordinator')
                ->where('department', $department)
                ->orderBy('id')
                ->firstOrFail();
        }

        // Demo shifts for today, tomorrow, and the day after, spread across
        // the departments. Dates are relative to "today" so the demo always
        // looks current.
        $shifts = [
            ['department' => 'CSE', 'day' => 0, 'start' => '08:00', 'end' => '10:00'],
            ['department' => 'EEE', 'day' => 0, 'start' => '13:00', 'end' => '15:00'],
            ['department' => 'Pharmacy', 'day' => 1, 'start' => '10:00', 'end' => '12:00'],
            ['department' => 'Microbiology', 'day' => 1, 'start' => '13:00', 'end' => '15:00'],
            ['department' => 'Architecture', 'day' => 2, 'start' => '09:00', 'end' => '11:00'],
            ['department' => 'CSE', 'day' => 2, 'start' => '13:00', 'end' => '15:00'],
        ];

        $coordinatorIds = collect($byDepartment)->pluck('id');

        // Drop past demo shifts so the roster does not pile up old dates.
        ShiftRoster::whereIn('coordinator_id', $coordinatorIds)
            ->whereDate('shift_date', '<', today())
            ->delete();

        foreach ($shifts as $shift) {
            ShiftRoster::updateOrCreate(
                [
                    'coordinator_id' => $byDepartment[$shift['department']]->id,
                    'shift_date' => today()->addDays($shift['day'])->toDateString(),
                    'start_time' => $shift['start'],
                ],
                ['end_time' => $shift['end']]
            );
        }
    }
}
