<?php

namespace Database\Factories;

use App\Models\StorageBin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StorageBin>
 */
class StorageBinFactory extends Factory
{
    protected $model = StorageBin::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // unique() stops tests that create several bins from clashing on
            // the database's unique index for the bin code.
            'code' => strtoupper(fake()->unique()->bothify('BIN-##')),
            'capacity' => 10,
            'note' => null,
        ];
    }
}
