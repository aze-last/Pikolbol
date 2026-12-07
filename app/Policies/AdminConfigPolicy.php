<?php

namespace App\Policies;

use App\Models\User;

class AdminConfigPolicy
{
    public function manage(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
