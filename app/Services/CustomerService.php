<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CustomerService
{
    public function __construct(public AuditLogger $audit) {}

    public function updateNotes(User $customer, ?string $notes, User $actor): User
    {
        $before = ['staff_notes' => $customer->staff_notes];
        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        $customer->staff_notes = $cleanNotes;
        $customer->save();

        $this->audit->log($actor, 'customer.notes_updated', $customer, $before, [
            'staff_notes' => $customer->staff_notes,
        ]);

        return $customer->fresh();
    }

    public function block(User $customer, string $reason, User $admin): User
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('A block reason is required.');
        }

        if ($customer->role !== UserRole::Player) {
            throw new InvalidArgumentException('Only customer player accounts can be blocked from this directory.');
        }

        $before = [
            'is_active' => $customer->is_active,
            'blocked_at' => $customer->blocked_at?->toIso8601String(),
        ];

        $customer->is_active = false;
        $customer->blocked_at = now('UTC');
        $customer->blocked_reason = $trimmed;
        $customer->save();

        $this->audit->log($admin, 'customer.blocked', $customer, $before, [
            'is_active' => false,
            'blocked_reason' => $trimmed,
        ]);

        return $customer->fresh();
    }

    public function unblock(User $customer, User $admin): User
    {
        $before = [
            'is_active' => $customer->is_active,
            'blocked_reason' => $customer->blocked_reason,
        ];

        $customer->is_active = true;
        $customer->blocked_at = null;
        $customer->blocked_reason = null;
        $customer->save();

        $this->audit->log($admin, 'customer.unblocked', $customer, $before, [
            'is_active' => true,
        ]);

        return $customer->fresh();
    }

    public function anonymize(User $customer, User $admin): User
    {
        if ($customer->role !== UserRole::Player) {
            throw new InvalidArgumentException('Only customer player accounts can be anonymized.');
        }

        return DB::transaction(function () use ($customer, $admin): User {
            $lockedCustomer = User::query()->lockForUpdate()->findOrFail($customer->id);
            $before = [
                'name' => $lockedCustomer->name,
                'is_active' => $lockedCustomer->is_active,
            ];

            $bookingIds = Booking::query()
                ->where('user_id', $lockedCustomer->id)
                ->pluck('id');

            if ($bookingIds->isNotEmpty()) {
                $proofPaths = Payment::query()
                    ->whereIn('booking_id', $bookingIds)
                    ->whereNotNull('proof_path')
                    ->pluck('proof_path');

                foreach ($proofPaths as $path) {
                    if ($path !== '' && Storage::disk('local')->exists($path)) {
                        Storage::disk('local')->delete($path);
                    }
                }

                Payment::query()
                    ->whereIn('booking_id', $bookingIds)
                    ->update(['proof_path' => null]);

                Booking::query()
                    ->whereIn('id', $bookingIds)
                    ->update([
                        'customer_name' => 'Anonymized Customer',
                        'customer_phone' => 'ANONYMIZED',
                        'notes' => null,
                    ]);

                BookingRental::query()
                    ->whereIn('booking_id', $bookingIds)
                    ->update([
                        'customer_name' => 'Anonymized Customer',
                        'customer_phone' => 'ANONYMIZED',
                    ]);
            }

            $lockedCustomer->name = 'Anonymized Customer #'.$lockedCustomer->id;
            $lockedCustomer->phone = '+000'.$lockedCustomer->id.'_'.Str::lower(Str::random(8));
            $lockedCustomer->email = null;
            $lockedCustomer->password = Hash::make(Str::random(40));
            $lockedCustomer->skill_level = null;
            $lockedCustomer->staff_notes = null;
            $lockedCustomer->is_active = false;
            $lockedCustomer->blocked_at = now('UTC');
            $lockedCustomer->blocked_reason = 'Anonymized';
            $lockedCustomer->save();

            $this->audit->log($admin, 'customer.anonymized', $lockedCustomer, $before, [
                'anonymized_id' => $lockedCustomer->id,
            ]);

            return $lockedCustomer->fresh();
        });
    }
}
