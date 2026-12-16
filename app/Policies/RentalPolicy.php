<?php

namespace App\Policies;

use App\Models\BookingRental;
use App\Models\User;

class RentalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function manage(User $user, ?BookingRental $rental = null): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function attachToBooking(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }
}
