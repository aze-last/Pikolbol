<?php

namespace App\Policies;

use App\Models\User;

class PageSectionPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->is_active && $actor->isAdmin();
    }
}
