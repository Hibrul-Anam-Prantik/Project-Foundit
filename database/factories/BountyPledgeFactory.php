<?php

namespace Database\Factories;

use App\Models\BountyPledge;
use App\Models\LostReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BountyPledge>
 */
class BountyPledgeFactory extends Factory
{
    protected $model = BountyPledge::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(['role' => 'student']),
            'lost_report_id' => LostReport::factory(),
            'amount' => fake()->randomElement([200, 500, 1000, 1500]),
            'currency' => 'BDT',
            'message' => 'Reward offered upon verified return at Campus Security desk.',
            'status' => BountyPledge::STATUS_ACTIVE,
            'pledged_at' => now(),
        ];
    }
}
