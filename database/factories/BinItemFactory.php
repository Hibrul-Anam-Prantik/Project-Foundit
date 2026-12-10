<?php

namespace Database\Factories;

use App\Models\BinItem;
use App\Models\StorageBin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BinItem>
 */
class BinItemFactory extends Factory
{
    protected $model = BinItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Create a bin automatically unless the test passes one in.
            'storage_bin_id' => StorageBin::factory(),
            'item_name' => fake()->words(3, true),
            'note' => null,
        ];
    }
}
