<?php

namespace Database\Factories;

use App\Models\ClaimRequest;
use App\Models\FoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ClaimRequest>
 */
class ClaimRequestFactory extends Factory
{
    protected $model = ClaimRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'found_item_id' => FoundItem::factory(),
            'claimant_id' => User::factory(['role' => 'student']),
            'reviewed_by' => null,
            'proof_description' => 'Serial ending in 94B2 with small scratch near the clasp.',
            'proof_file_path' => null,
            'status' => ClaimRequest::STATUS_PENDING,
            'review_notes' => null,
            'reviewed_at' => null,
        ];
    }
}
