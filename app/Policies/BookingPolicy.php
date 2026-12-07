<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->is_active && ($user->isStaffOrAdmin() || $booking->user_id === $user->id);
    }

    public function createWalkIn(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function checkIn(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function extend(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function move(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function markNoShow(User $user, Booking $booking): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->is_active && ($user->isStaffOrAdmin() || $booking->user_id === $user->id);
    }
}
