<?php

namespace App\Policies;

use App\Models\User;

class UserProfilePolicy
{
    public function updateProfile(User $actor, User $target): bool
    {
        if (! $actor->is_active) {
            return false;
        }

        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->isStaffOrAdmin() && $actor->id === $target->id;
    }
}
