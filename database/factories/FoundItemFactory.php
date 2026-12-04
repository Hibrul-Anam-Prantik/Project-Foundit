<?php

namespace Database\Factories;

use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FoundItem>
 */
class FoundItemFactory extends Factory
{
    protected $model = FoundItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'item_name' => fake()->randomElement([
                'Silver Casio Wristwatch',
                'Black Dell Laptop Sleeve',
                'Water Bottle with Stickers',
                'USB-C Flash Drive 64GB',
                'Prescription Eyeglasses Case',
            ]),
            'category' => fake()->randomElement(array_keys(FoundItem::DEFAULT_CATEGORIES)),
            'item_condition' => fake()->randomElement(array_keys(FoundItem::CONDITIONS)),
            'description' => fake()->paragraph(2),
            'found_date' => fake()->dateTimeBetween('-10 days', 'now')->format('Y-m-d'),
            'location' => fake()->randomElement(FoundItem::DEFAULT_LOCATIONS),
            'photo_path' => null,
            'status' => FoundItem::STATUS_AVAILABLE,
            'lost_report_id' => null,
        ];
    }
}
