<?php

namespace App\Policies;

use App\Models\ClaimRequest;
use App\Models\User;

/**
 * Authorization policy for R17 (Claim Requests).
 *
 * Auto-discovered by Laravel (`ClaimRequest` -> `ClaimRequestPolicy`),
 * avoiding edits to AuthServiceProvider.php.
 */
class ClaimRequestPolicy
{
    /**
     * Students view their own claims; security staff view the review queue.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['student', 'security'], true);
    }

    /**
     * Only the claimant or security staff can inspect a claim and its proof.
     */
    public function view(User $user, ClaimRequest $claimRequest): bool
    {
        if ($user->role === 'security') {
            return true;
        }

        return $user->role === 'student' && $user->id === $claimRequest->claimant_id;
    }

    /**
     * Only students can submit ownership claims.
     */
    public function create(User $user): bool
    {
        return $user->role === 'student';
    }

    /**
     * Only the owning student can update evidence while the claim is still pending.
     */
    public function update(User $user, ClaimRequest $claimRequest): bool
    {
        return $user->role === 'student'
            && $user->id === $claimRequest->claimant_id
            && $claimRequest->isPending();
    }

    /**
     * Only the owning student can cancel their pending claim.
     */
    public function cancel(User $user, ClaimRequest $claimRequest): bool
    {
        return $user->role === 'student'
            && $user->id === $claimRequest->claimant_id
            && $claimRequest->isPending();
    }

    /**
     * Only security staff can approve or reject claims.
     */
    public function review(User $user, ClaimRequest $claimRequest): bool
    {
        return $user->role === 'security';
    }
}
