<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone seeder for R13 (Campus Locations).
 * Run with: php artisan db:seed --class=R13LocationSeeder
 *
 * The demo campus has exactly two buildings. Main Campus rooms follow the
 * real Merul Badda code format: [floor][block]-[room][type], for example
 * 08A-10C (8th floor, block A, room 10, classroom) or 12F-31L (lab).
 * Annex Building rooms use the annex format ASG-12L: Annex, South wing,
 * zone G, room 12, lab. Shared spaces such as Main Cafeteria keep a name.
 */
class R13LocationSeeder extends Seeder
{
    public function run(): void
    {
        // System admin account used to demo building/room management.
        User::firstOrCreate(
            ['email' => 'admin.demo@g.bracu.ac.bd'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'student_id' => null,
                'department' => 'Administration',
                'phone' => '01700000002',
            ]
        );

        $buildings = [
            'Main Campus' => [
                'rooms' => [
                    // Ground floor and public facilities.
                    ['floor' => 0, 'room_number' => 'Main Reception'],
                    ['floor' => 0, 'room_number' => 'Auditorium'],
                    ['floor' => 1, 'room_number' => 'Student Help Center'],
                    ['floor' => 1, 'room_number' => 'Pharmacy Shop'],
                    ['floor' => 3, 'room_number' => 'Career & Entrepreneurship Office'],
                    ['floor' => 3, 'room_number' => 'Childcare Center'],

                    // 5th floor: departmental offices and the RA/TA lounge.
                    ['floor' => 5, 'room_number' => 'Dept. of CSE Office'],
                    ['floor' => 5, 'room_number' => 'Dept. of EEE Office'],
                    ['floor' => 5, 'room_number' => 'RA/TA Lounge'],

                    // 6th floor: the student hub.
                    ['floor' => 6, 'room_number' => 'Main Cafeteria'],
                    ['floor' => 6, 'room_number' => 'Prayer Room'],
                    ['floor' => 6, 'room_number' => 'Club Rooms'],
                    ['floor' => 6, 'room_number' => 'Indoor Games Area'],

                    // Classrooms and the library on the teaching floors.
                    ['floor' => 8, 'room_number' => '08A-10C'],
                    ['floor' => 8, 'room_number' => '08B-12C'],
                    ['floor' => 8, 'room_number' => 'Ayesha Abed Library'],
                    ['floor' => 9, 'room_number' => '09A-14C'],
                    ['floor' => 9, 'room_number' => '09B-20LT'],
                    ['floor' => 10, 'room_number' => '10A-11L'],
                    ['floor' => 10, 'room_number' => '10B-13L'],
                    ['floor' => 12, 'room_number' => '12F-31L'],

                    // 13th floor and rooftop recreation.
                    ['floor' => 13, 'room_number' => 'Gym'],
                    ['floor' => 13, 'room_number' => 'Swimming Pool'],
                    ['floor' => 13, 'room_number' => 'Rooftop Green Lawn'],
                ],
            ],
            'Annex Building' => [
                'rooms' => [
                    ['floor' => 1, 'room_number' => 'ASD-04C'],
                    ['floor' => 1, 'room_number' => 'ASE-06C'],
                    ['floor' => 2, 'room_number' => 'ASG-12L'],
                    ['floor' => 2, 'room_number' => 'ASG-14C'],
                    ['floor' => 3, 'room_number' => 'AND-18C'],
                    ['floor' => 3, 'room_number' => 'ANG-21L'],
                    ['floor' => 4, 'room_number' => 'AWG-31LT'],
                ],
            ],
        ];

        // The demo should always show exactly these two buildings, so remove
        // any building (and its rooms) left from an earlier seeder run.
        Building::whereNotIn('name', array_keys($buildings))->get()->each->delete();

        foreach ($buildings as $name => $data) {
            // firstOrCreate keeps the seeder safe to run more than once.
            $building = Building::firstOrCreate(['name' => $name]);

            // Drop rooms that were removed from the list above.
            $roomNumbers = array_column($data['rooms'], 'room_number');
            $building->rooms()->whereNotIn('room_number', $roomNumbers)->delete();

            foreach ($data['rooms'] as $room) {
                Room::updateOrCreate(
                    [
                        'building_id' => $building->id,
                        'room_number' => $room['room_number'],
                    ],
                    ['floor' => $room['floor']]
                );
            }
        }
    }
}
