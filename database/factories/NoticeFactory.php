<?php

namespace Database\Factories;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Notice>
 */
class NoticeFactory extends Factory
{
    protected $model = Notice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Notices are published by security, so default to that role.
            'posted_by_id' => User::factory()->state(['role' => 'security']),
            'title' => fake()->sentence(5),
            'body' => fake()->paragraph(3),
            'is_pinned' => false,
            'posted_at' => now(),
        ];
    }
}
