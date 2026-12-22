<?php

namespace Database\Factories;

use App\Models\ShiftRoster;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShiftRoster>
 */
class ShiftRosterFactory extends Factory
{
    protected $model = ShiftRoster::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A shift is always assigned to a coordinator.
            'coordinator_id' => User::factory()->state(['role' => 'coordinator']),
            'shift_date' => now()->addDays(fake()->numberBetween(0, 6))->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ];
    }
}
