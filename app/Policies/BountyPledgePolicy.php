<?php

namespace App\Policies;

use App\Models\BountyPledge;
use App\Models\User;

/**
 * Authorization policy for R10 (Bounty Pledges).
 *
 * Auto-discovered by Laravel (`BountyPledge` -> `BountyPledgePolicy`),
 * avoiding edits to AuthServiceProvider.php.
 */
class BountyPledgePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['student', 'security', 'admin'], true);
    }

    public function view(User $user, BountyPledge $bountyPledge): bool
    {
        return in_array($user->role, ['student', 'security', 'admin'], true);
    }

    public function create(User $user): bool
    {
        return $user->role === 'student';
    }

    public function update(User $user, BountyPledge $bountyPledge): bool
    {
        return $user->role === 'student' && $user->id === $bountyPledge->user_id;
    }

    public function delete(User $user, BountyPledge $bountyPledge): bool
    {
        return $user->role === 'student' && $user->id === $bountyPledge->user_id;
    }
}
