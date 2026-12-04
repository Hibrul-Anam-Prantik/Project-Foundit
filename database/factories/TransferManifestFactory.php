<?php

namespace Database\Factories;

use App\Models\TransferManifest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransferManifest>
 */
class TransferManifestFactory extends Factory
{
    protected $model = TransferManifest::class;

    public function definition(): array
    {
        return [
            'manifest_number' => 'TM-' . fake()->unique()->numerify('######'),
            'coordinator_id' => User::factory()->state(['role' => 'coordinator']),
            'class_name' => fake()->randomElement(['Class 10-A', 'CS 4B', 'Grade 12']),
            'security_desk' => 'Main Security Desk',
            'notes' => fake()->optional()->sentence(),
            'status' => TransferManifest::STATUS_DRAFT,
        ];
    }
}
