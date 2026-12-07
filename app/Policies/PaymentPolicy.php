<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function viewProof(User $user, Payment $payment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isStaffOrAdmin()) {
            return true;
        }

        return $payment->booking !== null && $payment->booking->user_id === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function record(User $user): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }

    public function refund(User $user, Payment $payment): bool
    {
        return $user->is_active && $user->isStaffOrAdmin();
    }
}
