<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\OpenPlaySignup;
use App\Models\Payment;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\UploadedFile;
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

    /**
     * @param  array{name: string, phone: string, email?: ?string, staff_notes?: ?string}  $data
     */
    public function updateProfile(
        User $customer,
        array $data,
        ?UploadedFile $photo,
        User $actor,
        AvatarService $avatars
    ): User {
        if ($customer->role !== UserRole::Player) {
            throw new InvalidArgumentException('Only customer player accounts can be edited from this directory.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($data['phone']);
        if (User::query()->where('phone', $normalizedPhone)->where('id', '!=', $customer->id)->exists()) {
            throw new InvalidArgumentException('Phone number is already registered to another account.');
        }

        $cleanEmail = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;
        if ($cleanEmail !== null && User::query()->where('email', $cleanEmail)->where('id', '!=', $customer->id)->exists()) {
            throw new InvalidArgumentException('Email address is already in use.');
        }

        $before = $customer->only(['name', 'phone', 'email', 'staff_notes', 'avatar_path']);

        if ($photo !== null) {
            $customer->avatar_path = $avatars->store($photo, $customer->avatar_path);
        }

        $customer->name = trim($data['name']);
        $customer->phone = $normalizedPhone;
        $customer->email = $cleanEmail;
        $customer->staff_notes = isset($data['staff_notes']) && trim((string) $data['staff_notes']) !== ''
            ? trim((string) $data['staff_notes'])
            : null;
        $customer->save();

        $this->audit->log(
            $actor,
            'customer.updated',
            $customer,
            $before,
            $customer->fresh()->only(['name', 'phone', 'email', 'staff_notes', 'avatar_path'])
        );

        return $customer->fresh();
    }

    public function merge(User $primary, User $duplicate, User $actor): User
    {
        if ($primary->id === $duplicate->id) {
            throw new InvalidArgumentException('Cannot merge a customer into themselves.');
        }

        if ($primary->role !== UserRole::Player || $duplicate->role !== UserRole::Player) {
            throw new InvalidArgumentException('Only customer player accounts can be merged.');
        }

        return DB::transaction(function () use ($primary, $duplicate, $actor): User {
            $lockedPrimary = User::query()->lockForUpdate()->findOrFail($primary->id);
            $lockedDup = User::query()->lockForUpdate()->findOrFail($duplicate->id);

            $before = [
                'primary_id' => $lockedPrimary->id,
                'duplicate_id' => $lockedDup->id,
                'duplicate_phone' => $lockedDup->phone,
            ];

            $movedBookings = Booking::query()
                ->where('user_id', $lockedDup->id)
                ->update(['user_id' => $lockedPrimary->id]);

            $existingSessions = OpenPlaySignup::query()
                ->where('user_id', $lockedPrimary->id)
                ->pluck('session_id')
                ->all();

            OpenPlaySignup::query()
                ->where('user_id', $lockedDup->id)
                ->whereIn('session_id', $existingSessions)
                ->delete();

            OpenPlaySignup::query()
                ->where('user_id', $lockedDup->id)
                ->update(['user_id' => $lockedPrimary->id]);

            if ($lockedDup->staff_notes) {
                $lockedPrimary->staff_notes = trim(($lockedPrimary->staff_notes ? $lockedPrimary->staff_notes."\n" : '')."[Merged #{$lockedDup->id}] ".$lockedDup->staff_notes);
            }
            if (! $lockedPrimary->email && $lockedDup->email) {
                $lockedPrimary->email = $lockedDup->email;
                $lockedDup->email = null;
            }
            $lockedPrimary->save();

            $lockedDup->name = 'Merged into #'.$lockedPrimary->id;
            $lockedDup->phone = '+000'.$lockedDup->id.'_merged_'.Str::lower(Str::random(6));
            $lockedDup->email = null;
            $lockedDup->is_active = false;
            $lockedDup->blocked_at = now('UTC');
            $lockedDup->blocked_reason = 'Merged into customer #'.$lockedPrimary->id;
            $lockedDup->save();

            $this->audit->log($actor, 'customer.merged', $lockedPrimary, $before, [
                'moved_bookings' => $movedBookings,
                'merged_duplicate_id' => $lockedDup->id,
            ]);

            return $lockedPrimary->fresh();
        });
    }
}
