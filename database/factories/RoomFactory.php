<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Every room needs a parent building; create one automatically
            // unless the test passes an existing building_id.
            'building_id' => Building::factory(),
            'floor' => fake()->numberBetween(0, 8),
            'room_number' => fake()->unique()->numerify('###'),
        ];
    }
}
