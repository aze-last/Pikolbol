<?php

namespace App\Policies;

use App\Models\OpenPlaySession;
use App\Models\User;

class OpenPlayPolicy
{
    public function manage(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function join(User $user, OpenPlaySession $session): bool
    {
        return $user->is_active;
    }
}
