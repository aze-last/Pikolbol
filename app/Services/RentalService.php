<?php

namespace App\Services;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Exceptions\RentalRuleException;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\RentalItem;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RentalService
{
    public function __construct(
        public SettingService $settings,
        public AuditLogger $audit,
    ) {}

    public function availableStockForWindow(
        RentalItem $item,
        CarbonInterface $startUtc,
        CarbonInterface $dueUtc,
        ?int $excludeRentalId = null,
    ): int {
        $start = CarbonImmutable::instance($startUtc)->utc();
        $due = CarbonImmutable::instance($dueUtc)->utc();

        $overlappingQty = (int) BookingRental::query()
            ->where('rental_item_id', $item->id)
            ->whereIn('status', [
                BookingRentalStatus::Reserved->value,
                BookingRentalStatus::Out->value,
                BookingRentalStatus::Late->value,
            ])
            ->when($excludeRentalId !== null, fn ($q) => $q->where('id', '!=', $excludeRentalId))
            ->get(['qty', 'status', 'start_at', 'issued_at', 'created_at', 'due_at'])
            ->filter(function (BookingRental $rental) use ($start, $due): bool {
                if ($rental->status === BookingRentalStatus::Late) {
                    return true;
                }

                if (! $rental->due_at->gt($start)) {
                    return false;
                }

                $effectiveStart = $rental->start_at ?? $rental->issued_at ?? $rental->created_at;

                return $effectiveStart === null || $effectiveStart->lt($due);
            })
            ->sum('qty');

        return max(0, $item->stock_total - $overlappingQty);
    }

    public function calculatePriceCentavos(
        RentalItem $item,
        int $qty,
        CarbonInterface $startUtc,
        CarbonInterface $dueUtc,
    ): int {
        $start = CarbonImmutable::instance($startUtc)->utc();
        $due = CarbonImmutable::instance($dueUtc)->utc();

        if ($due->lte($start)) {
            throw new RentalRuleException('Rental return time must be after start time.');
        }

        $minutes = (int) max(1, $start->diffInMinutes($due));
        $blockMinutes = max(1, $item->block_minutes);
        $blocks = (int) ceil($minutes / $blockMinutes);

        return $qty * $blocks * $item->price_per_block_centavos;
    }

    public function attachToBooking(
        RentalItem $item,
        Booking $booking,
        int $qty,
        ?User $actor = null,
        ?CarbonInterface $dueAt = null,
    ): BookingRental {
        if ($qty <= 0) {
            throw new RentalRuleException('Rental quantity must be at least 1.');
        }

        if (! $item->is_active) {
            throw new RentalRuleException('This rental item is currently inactive.');
        }

        $startUtc = CarbonImmutable::instance($booking->start_at)->utc();
        $bookingEndUtc = CarbonImmutable::instance($booking->end_at)->utc();
        $resolvedDueUtc = $dueAt !== null ? CarbonImmutable::instance($dueAt)->utc() : $bookingEndUtc;

        if ($resolvedDueUtc->gt($bookingEndUtc)) {
            throw new RentalRuleException('Rental due time cannot exceed booking end time.');
        }

        if ($resolvedDueUtc->lte($startUtc)) {
            throw new RentalRuleException('Rental due time must be after booking start time.');
        }

        return DB::transaction(function () use ($item, $booking, $qty, $actor, $startUtc, $resolvedDueUtc): BookingRental {
            $lockedItem = RentalItem::query()->lockForUpdate()->findOrFail($item->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $lockedBooking->status->holdsSlots()) {
                throw new RentalRuleException('Cannot attach rentals to a cancelled or expired booking.');
            }

            if (
                $lockedBooking->status === BookingStatus::PendingPayment
                && $lockedBooking->hold_expires_at !== null
                && CarbonImmutable::instance($lockedBooking->hold_expires_at)->utc()->lte(CarbonImmutable::now('UTC'))
            ) {
                throw new RentalRuleException('Booking hold has expired; gear can no longer be attached.');
            }

            $this->assertStockAvailable($lockedItem, $qty, $startUtc, $resolvedDueUtc);

            $priceCentavos = $this->calculatePriceCentavos($lockedItem, $qty, $startUtc, $resolvedDueUtc);
            $depositCentavos = ($lockedItem->deposit_centavos ?? 0) * $qty;

            $rental = BookingRental::create([
                'booking_id' => $lockedBooking->id,
                'rental_item_id' => $lockedItem->id,
                'customer_name' => $lockedBooking->customer_name,
                'customer_phone' => $lockedBooking->customer_phone,
                'qty' => $qty,
                'price_centavos' => $priceCentavos,
                'deposit_centavos' => $depositCentavos,
                'start_at' => $startUtc,
                'due_at' => $resolvedDueUtc,
                'status' => BookingRentalStatus::Reserved,
                'late_fee_centavos' => 0,
                'fee_waived' => false,
            ]);

            $lockedBooking->total_centavos += $priceCentavos;
            $lockedBooking->save();

            $this->audit->log($actor, 'rental.attached', $rental, null, [
                'booking_id' => $lockedBooking->id,
                'rental_item_id' => $lockedItem->id,
                'qty' => $qty,
                'price_centavos' => $priceCentavos,
            ]);

            return $rental->fresh(['booking', 'rentalItem']);
        });
    }

    public function attachLateAddon(
        RentalItem $item,
        Booking $booking,
        int $qty,
        ?User $actor = null,
        ?CarbonInterface $now = null,
    ): BookingRental {
        if ($qty <= 0) {
            throw new RentalRuleException('Rental quantity must be at least 1.');
        }

        if (! $item->is_active) {
            throw new RentalRuleException('This rental item is currently inactive.');
        }

        $nowUtc = $now !== null ? CarbonImmutable::instance($now)->utc() : CarbonImmutable::now('UTC');
        $mode = (string) $this->settings->get('rental_addon_pricing_mode', 'remaining');

        return DB::transaction(function () use ($item, $booking, $qty, $actor, $nowUtc, $mode): BookingRental {
            $lockedItem = RentalItem::query()->lockForUpdate()->findOrFail($item->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $lockedBooking->status->holdsSlots()) {
                throw new RentalRuleException('Cannot add gear to a cancelled or expired booking.');
            }

            $bookingStartUtc = CarbonImmutable::instance($lockedBooking->start_at)->utc();
            $bookingEndUtc = CarbonImmutable::instance($lockedBooking->end_at)->utc();

            if ($nowUtc->gte($bookingEndUtc)) {
                throw new RentalRuleException('Booking has already ended; gear can no longer be added.');
            }

            if (
                $lockedBooking->status === BookingStatus::PendingPayment
                && $lockedBooking->hold_expires_at !== null
                && CarbonImmutable::instance($lockedBooking->hold_expires_at)->utc()->lte($nowUtc)
            ) {
                throw new RentalRuleException('Booking hold has expired; gear can no longer be added.');
            }

            $chargeStartUtc = ($mode === 'full' || $nowUtc->lt($bookingStartUtc))
                ? $bookingStartUtc
                : $nowUtc;

            $this->assertStockAvailable($lockedItem, $qty, $chargeStartUtc, $bookingEndUtc);

            $priceCentavos = $this->calculatePriceCentavos($lockedItem, $qty, $chargeStartUtc, $bookingEndUtc);
            $depositCentavos = ($lockedItem->deposit_centavos ?? 0) * $qty;

            $rental = BookingRental::create([
                'booking_id' => $lockedBooking->id,
                'rental_item_id' => $lockedItem->id,
                'customer_name' => $lockedBooking->customer_name,
                'customer_phone' => $lockedBooking->customer_phone,
                'qty' => $qty,
                'price_centavos' => $priceCentavos,
                'deposit_centavos' => $depositCentavos,
                'start_at' => $chargeStartUtc,
                'added_at' => $nowUtc,
                'added_by' => $actor?->id,
                'payment_id' => null,
                'due_at' => $bookingEndUtc,
                'status' => BookingRentalStatus::Reserved,
                'late_fee_centavos' => 0,
                'fee_waived' => false,
            ]);

            $lockedBooking->total_centavos += $priceCentavos;
            $lockedBooking->save();

            $this->audit->log($actor, 'rental.addon_added', $rental, null, [
                'booking_id' => $lockedBooking->id,
                'rental_item_id' => $lockedItem->id,
                'qty' => $qty,
                'price_centavos' => $priceCentavos,
                'added_at' => $nowUtc->toIso8601String(),
                'added_by' => $actor?->id,
            ]);

            return $rental->fresh(['booking', 'rentalItem']);
        });
    }

    public function createWalkInRental(
        RentalItem $item,
        int $qty,
        string $customerName,
        string $customerPhone,
        CarbonInterface $dueAt,
        User $staff,
        bool $issueNow = true,
    ): BookingRental {
        if ($qty <= 0) {
            throw new RentalRuleException('Rental quantity must be at least 1.');
        }

        if (! $item->is_active) {
            throw new RentalRuleException('This rental item is currently inactive.');
        }

        $trimmedName = trim($customerName);
        if ($trimmedName === '') {
            throw new RentalRuleException('Customer name is required.');
        }

        try {
            $normalizedPhone = PhoneNormalizer::normalize($customerPhone);
        } catch (InvalidArgumentException $e) {
            throw new RentalRuleException('Invalid customer phone number.');
        }

        $startUtc = CarbonImmutable::now('UTC');
        $dueUtc = CarbonImmutable::instance($dueAt)->utc();

        if ($dueUtc->lte($startUtc)) {
            throw new RentalRuleException('Rental due time must be in the future.');
        }

        return DB::transaction(function () use ($item, $qty, $trimmedName, $normalizedPhone, $startUtc, $dueUtc, $staff, $issueNow): BookingRental {
            $lockedItem = RentalItem::query()->lockForUpdate()->findOrFail($item->id);
            $this->assertStockAvailable($lockedItem, $qty, $startUtc, $dueUtc);

            $priceCentavos = $this->calculatePriceCentavos($lockedItem, $qty, $startUtc, $dueUtc);
            $depositCentavos = ($lockedItem->deposit_centavos ?? 0) * $qty;

            $rental = BookingRental::create([
                'booking_id' => null,
                'rental_item_id' => $lockedItem->id,
                'customer_name' => $trimmedName,
                'customer_phone' => $normalizedPhone,
                'qty' => $qty,
                'price_centavos' => $priceCentavos,
                'deposit_centavos' => $depositCentavos,
                'start_at' => $startUtc,
                'due_at' => $dueUtc,
                'status' => $issueNow ? BookingRentalStatus::Out : BookingRentalStatus::Reserved,
                'issued_at' => $issueNow ? $startUtc : null,
                'late_fee_centavos' => 0,
                'fee_waived' => false,
            ]);

            $this->audit->log($staff, 'rental.created', $rental, null, [
                'rental_item_id' => $lockedItem->id,
                'qty' => $qty,
                'status' => $rental->status->value,
            ]);

            return $rental->fresh(['rentalItem']);
        });
    }

    public function issue(BookingRental $rental, User $staff): BookingRental
    {
        return DB::transaction(function () use ($rental, $staff): BookingRental {
            $locked = BookingRental::query()->lockForUpdate()->findOrFail($rental->id);

            if ($locked->status !== BookingRentalStatus::Reserved) {
                throw new RentalRuleException('Only reserved rentals can be issued.');
            }

            $before = ['status' => $locked->status->value];

            $locked->status = BookingRentalStatus::Out;
            $locked->issued_at = now('UTC');
            $locked->save();

            $this->audit->log($staff, 'rental.issued', $locked, $before, [
                'status' => $locked->status->value,
                'issued_at' => $locked->issued_at?->toIso8601String(),
            ]);

            return $locked->fresh(['booking', 'rentalItem']);
        });
    }

    public function computeLateFeeCentavos(BookingRental $rental, ?CarbonInterface $asOf = null): int
    {
        if ($rental->fee_waived) {
            return 0;
        }

        $rental->loadMissing('rentalItem');
        $item = $rental->rentalItem;
        if ($item === null || $item->late_fee_per_block_centavos <= 0) {
            return 0;
        }

        $graceMinutes = $this->settings->getInt('rental_grace_minutes', 5);
        $cutoff = CarbonImmutable::instance($rental->due_at)->utc()->addMinutes($graceMinutes);

        $endTime = $asOf !== null
            ? CarbonImmutable::instance($asOf)->utc()
            : ($rental->returned_at !== null
                ? CarbonImmutable::instance($rental->returned_at)->utc()
                : CarbonImmutable::now('UTC'));

        if ($endTime->lte($cutoff)) {
            return 0;
        }

        $overdueMinutes = (int) max(1, $cutoff->diffInMinutes($endTime));
        $blockMinutes = max(1, $item->block_minutes);
        $blocks = (int) ceil($overdueMinutes / $blockMinutes);

        return $blocks * $item->late_fee_per_block_centavos * $rental->qty;
    }

    public function returnRental(BookingRental $rental, User $staff, bool $refundDeposit = false): BookingRental
    {
        return DB::transaction(function () use ($rental, $staff, $refundDeposit): BookingRental {
            $locked = BookingRental::query()->with('rentalItem')->lockForUpdate()->findOrFail($rental->id);

            if (! in_array($locked->status, [BookingRentalStatus::Out, BookingRentalStatus::Late], true)) {
                throw new RentalRuleException('Only checked-out or late rentals can be returned.');
            }

            $before = [
                'status' => $locked->status->value,
                'late_fee_centavos' => $locked->late_fee_centavos,
            ];

            $now = CarbonImmutable::now('UTC');
            $locked->returned_at = $now;
            $locked->late_fee_centavos = $this->computeLateFeeCentavos($locked, $now);
            $locked->status = BookingRentalStatus::Returned;

            if ($refundDeposit && $locked->deposit_centavos > 0) {
                $locked->deposit_refunded_at = $now;
            }

            $locked->save();

            $this->audit->log($staff, 'rental.returned', $locked, $before, [
                'status' => $locked->status->value,
                'late_fee_centavos' => $locked->late_fee_centavos,
                'deposit_refunded' => $locked->deposit_refunded_at !== null,
            ]);

            return $locked->fresh(['booking', 'rentalItem']);
        });
    }

    public function waiveLateFee(BookingRental $rental, User $staff, string $reason): BookingRental
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new RentalRuleException('A reason is required to waive a late fee.');
        }

        return DB::transaction(function () use ($rental, $staff, $trimmedReason): BookingRental {
            $locked = BookingRental::query()->lockForUpdate()->findOrFail($rental->id);

            $before = [
                'late_fee_centavos' => $locked->late_fee_centavos,
                'fee_waived' => $locked->fee_waived,
            ];

            $locked->fee_waived = true;
            $locked->late_fee_centavos = 0;
            $locked->note = $trimmedReason;
            $locked->save();

            $this->audit->log($staff, 'rental.fee_waived', $locked, $before, [
                'late_fee_centavos' => 0,
                'fee_waived' => true,
                'reason' => $trimmedReason,
            ]);

            return $locked->fresh(['booking', 'rentalItem']);
        });
    }

    public function markLostOrDamaged(
        BookingRental $rental,
        BookingRentalStatus $targetStatus,
        int $chargeCentavos,
        string $note,
        User $staff,
    ): BookingRental {
        if (! in_array($targetStatus, [BookingRentalStatus::Lost, BookingRentalStatus::Damaged], true)) {
            throw new RentalRuleException('Status must be Lost or Damaged.');
        }

        if ($chargeCentavos < 0) {
            throw new RentalRuleException('Charge amount cannot be negative.');
        }

        $trimmedNote = trim($note);
        if ($trimmedNote === '') {
            throw new RentalRuleException('A note is required when marking an item lost or damaged.');
        }

        return DB::transaction(function () use ($rental, $targetStatus, $chargeCentavos, $trimmedNote, $staff): BookingRental {
            $locked = BookingRental::query()->lockForUpdate()->findOrFail($rental->id);

            if (! $locked->status->holdsStock()) {
                throw new RentalRuleException('This rental has already been closed.');
            }

            $before = ['status' => $locked->status->value];

            $locked->status = $targetStatus;
            $locked->charge_centavos = $chargeCentavos;
            $locked->note = $trimmedNote;
            $locked->returned_at = now('UTC');
            $locked->save();

            $this->audit->log($staff, 'rental.lost_or_damaged', $locked, $before, [
                'status' => $locked->status->value,
                'charge_centavos' => $chargeCentavos,
                'note' => $trimmedNote,
            ]);

            return $locked->fresh(['booking', 'rentalItem']);
        });
    }

    public function markOverdueRentalsAsLate(?CarbonInterface $asOf = null): int
    {
        $now = $asOf !== null ? CarbonImmutable::instance($asOf)->utc() : CarbonImmutable::now('UTC');
        $graceMinutes = $this->settings->getInt('rental_grace_minutes', 5);
        $cutoff = $now->subMinutes($graceMinutes);

        $overdueRentals = BookingRental::query()
            ->with('rentalItem')
            ->whereIn('status', [BookingRentalStatus::Out->value, BookingRentalStatus::Late->value])
            ->where('due_at', '<=', $cutoff)
            ->get();

        $updated = 0;

        foreach ($overdueRentals as $rental) {
            DB::transaction(function () use ($rental, $now, &$updated): void {
                $locked = BookingRental::query()->with('rentalItem')->lockForUpdate()->find($rental->id);
                if ($locked === null || ! in_array($locked->status, [BookingRentalStatus::Out, BookingRentalStatus::Late], true)) {
                    return;
                }

                $wasOut = $locked->status === BookingRentalStatus::Out;
                $newFee = $this->computeLateFeeCentavos($locked, $now);

                if (! $wasOut && $locked->late_fee_centavos === $newFee) {
                    return;
                }

                $before = [
                    'status' => $locked->status->value,
                    'late_fee_centavos' => $locked->late_fee_centavos,
                ];

                $locked->status = BookingRentalStatus::Late;
                $locked->late_fee_centavos = $newFee;
                $locked->save();

                if ($wasOut) {
                    $this->audit->log(null, 'rental.marked_late', $locked, $before, [
                        'status' => $locked->status->value,
                        'late_fee_centavos' => $newFee,
                    ]);
                }

                $updated++;
            });
        }

        return $updated;
    }

    private function assertStockAvailable(
        RentalItem $item,
        int $qty,
        CarbonImmutable $startUtc,
        CarbonImmutable $dueUtc,
        ?int $excludeRentalId = null,
    ): void {
        $available = $this->availableStockForWindow($item, $startUtc, $dueUtc, $excludeRentalId);

        if ($qty > $available) {
            throw new RentalRuleException(
                "Only {$available} {$item->name} left for the selected window."
            );
        }
    }
}
