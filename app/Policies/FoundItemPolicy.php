<?php

namespace App\Policies;

use App\Models\FoundItem;
use App\Models\User;

/**
 * Authorization policy for R6 (Found Items).
 *
 * Auto-discovered by Laravel (`FoundItem` -> `FoundItemPolicy`),
 * avoiding edits to AuthServiceProvider.php.
 */
class FoundItemPolicy
{
    /**
     * Students and security staff (and admin) can browse found items.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['student', 'security', 'admin'], true);
    }

    /**
     * Students, security staff, and admins can view a found item record.
     */
    public function view(User $user, FoundItem $foundItem): bool
    {
        return in_array($user->role, ['student', 'security', 'admin'], true);
    }

    /**
     * Students and security staff can register found items.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['student', 'security'], true);
    }

    /**
     * Security staff can update any found item; students can update their own posts.
     */
    public function update(User $user, FoundItem $foundItem): bool
    {
        if ($user->role === 'security') {
            return true;
        }

        return $user->role === 'student' && $user->id === $foundItem->reporter_id;
    }

    /**
     * Security staff can delete any found item; students can delete their own posts.
     */
    public function delete(User $user, FoundItem $foundItem): bool
    {
        if ($user->role === 'security') {
            return true;
        }

        return $user->role === 'student' && $user->id === $foundItem->reporter_id;
    }
}
