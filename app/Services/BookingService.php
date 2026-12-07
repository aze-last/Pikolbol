<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        public PricingService $pricing,
        public SettingService $settings,
        public AuditLogger $audit
    ) {}

    /**
     * @return list<CarbonImmutable>
     */
    public function slotTimesForRange(CarbonInterface $startUtc, int $durationMinutes): array
    {
        $slotMinutes = $this->settings->getInt('slot_minutes', 30);

        if ($durationMinutes <= 0) {
            throw new BookingRuleException('Duration must be greater than 0');
        }

        if ($durationMinutes % $slotMinutes !== 0) {
            throw new BookingRuleException(
                "Duration must be a multiple of {$slotMinutes} minutes"
            );
        }

        if ($startUtc->minute % $slotMinutes !== 0 || $startUtc->second !== 0) {
            throw new BookingRuleException(
                "Start time must align to {$slotMinutes}-minute boundary"
            );
        }

        $slots = [];
        $end = $startUtc->copy()->addMinutes($durationMinutes);
        $cursor = $startUtc->copy();

        while ($cursor->lt($end)) {
            $slots[] = $cursor->copy();
            $cursor = $cursor->addMinutes($slotMinutes);
        }

        return $slots;
    }

    /**
     * @throws BookingRuleException
     */
    private function assertWindowOpen(Court $court, CarbonImmutable $startUtc, CarbonImmutable $endUtc): void
    {
        $startManila = $startUtc->setTimezone('Asia/Manila');
        $endManila = $endUtc->setTimezone('Asia/Manila');

        $hours = OperatingHour::where('day_of_week', $startManila->dayOfWeek)->first();

        if ($hours === null || $hours->is_closed) {
            throw new BookingRuleException('Venue is closed on this day');
        }

        $dayStart = $startManila->startOfDay();

        $openAt = $dayStart->setTimeFromTimeString($hours->open_time);

        $closeAt = in_array($hours->close_time, ['24:00', '24:00:00'], true)
            ? $dayStart->addDay()
            : $dayStart->setTimeFromTimeString($hours->close_time);

        if ($startManila->lt($openAt) || $endManila->gt($closeAt)) {
            throw new BookingRuleException('Booking outside operating hours');
        }

        $isCourtClosed = Closure::whereDate('date', $startManila->format('Y-m-d'))
            ->where(function ($q) use ($court): void {
                $q->whereNull('court_id')->orWhere('court_id', $court->id);
            })
            ->exists();

        if ($isCourtClosed) {
            throw new BookingRuleException('Court is closed on this date');
        }
    }

    /**
     * @throws SlotConflictException
     */
    private function reserveSlots(Booking $booking, Court $court, CarbonImmutable $startUtc, int $durationMinutes): void
    {
        $slots = $this->slotTimesForRange($startUtc, $durationMinutes);

        foreach ($slots as $slotStart) {
            try {
                BookingSlot::create([
                    'booking_id' => $booking->id,
                    'court_id' => $court->id,
                    'slot_start' => $slotStart,
                ]);
            } catch (QueryException $e) {
                if (
                    in_array((string) $e->getCode(), ['23000', '23505', '19'], true)
                    || str_contains(strtolower($e->getMessage()), 'unique')
                    || str_contains(strtolower($e->getMessage()), 'duplicate')
                ) {
                    throw new SlotConflictException('Requested court slots are already occupied');
                }
                throw $e;
            }
        }
    }

    /**
     * @throws BookingRuleException
     */
    private function findAvailableCourts(
        CarbonInterface $startUtc,
        int $durationMinutes,
        ?CourtType $preference = null,
        ?int $excludeBookingId = null
    ): Collection {
        $slotMinutes = $this->settings->getInt('slot_minutes', 30);
        $bufferMinutes = $this->settings->getInt('buffer_minutes', 0);

        $start = CarbonImmutable::instance($startUtc)->utc();
        $end = $start->copy()->addMinutes($durationMinutes);

        $slotTimes = $this->slotTimesForRange($start, $durationMinutes);

        $manilaDate = $start->setTimezone('Asia/Manila')->format('Y-m-d');

        $allCourts = Court::where('is_active', true)->get();

        // Order: preference first, then sort_order, then id
        $sortedCourts = $allCourts->sortBy(function ($court) use ($preference) {
            $prefScore = ($preference !== null && $court->type === $preference) ? 0 : 1;

            return [$prefScore, $court->sort_order, $court->id];
        });

        // Filter out courts closed by Closure on Manila date
        $filteredCourts = $sortedCourts->filter(function ($court) use ($manilaDate) {
            $isClosed = Closure::whereDate('date', $manilaDate)
                ->where(function ($q) use ($court) {
                    $q->whereNull('court_id')->orWhere('court_id', $court->id);
                })
                ->exists();

            return ! $isClosed;
        });

        // Filter out courts with overlapping BookingSlots (including buffer)
        $availableCourts = $filteredCourts->filter(function ($court) use (
            $start,
            $end,
            $bufferMinutes,
            $excludeBookingId,
            $slotTimes
        ) {
            if ($bufferMinutes === 0) {
                $hasOverlap = BookingSlot::where('court_id', $court->id)
                    ->whereIn('slot_start', $slotTimes)
                    ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId))
                    ->exists();
            } else {
                $hasOverlap = Booking::where('court_id', $court->id)
                    ->whereIn('status', [
                        BookingStatus::PendingPayment,
                        BookingStatus::PendingVerification,
                        BookingStatus::Confirmed,
                        BookingStatus::CheckedIn,
                    ])
                    ->where('start_at', '<', $end->addMinutes($bufferMinutes))
                    ->where('end_at', '>', $start->subMinutes($bufferMinutes))
                    ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId))
                    ->exists();
            }

            return ! $hasOverlap;
        });

        return new Collection($availableCourts->values()->all());
    }

    public function createBooking(array $data, ?User $actor = null): Booking
    {
        // Normalize customer_phone
        if (isset($data['customer_phone'])) {
            try {
                $data['customer_phone'] = (new PhoneNormalizer)->normalize($data['customer_phone']);
            } catch (\InvalidArgumentException $e) {
                throw new BookingRuleException('Invalid customer phone number');
            }
        }

        // Validate start_at and duration_minutes against min/max booking minutes
        $minBookingMinutes = $this->settings->getInt('min_booking_minutes', 60);
        $maxBookingMinutes = $this->settings->getInt('max_booking_minutes', 120);

        if (! isset($data['start_at'])) {
            throw new BookingRuleException('start_at is required');
        }

        $startUtc = CarbonImmutable::parse($data['start_at'], 'UTC')->utc();
        $durationMinutes = (int) ($data['duration_minutes'] ?? 0);

        if ($durationMinutes < $minBookingMinutes || $durationMinutes > $maxBookingMinutes) {
            throw new BookingRuleException(
                "Duration must be between {$minBookingMinutes} and {$maxBookingMinutes} minutes"
            );
        }

        // Validate operating hours and venue-wide closure BEFORE looking up available courts
        $startManila = $startUtc->setTimezone('Asia/Manila');

        $hours = OperatingHour::where('day_of_week', $startManila->dayOfWeek)->first();

        if ($hours === null || $hours->is_closed) {
            throw new BookingRuleException('Venue is closed on this day');
        }

        $isVenueClosed = Closure::whereDate('date', $startManila->format('Y-m-d'))
            ->whereNull('court_id')
            ->exists();

        if ($isVenueClosed) {
            throw new BookingRuleException('Venue is closed on this date');
        }

        // Determine source and court
        $source = $data['source'] ?? BookingSource::Online;

        // Determine court
        $courtId = $data['court_id'] ?? null;
        $court = null;

        if ($courtId !== null) {
            $court = Court::where('is_active', true)->find($courtId);

            if ($court === null) {
                throw new BookingRuleException('Selected court is not active');
            }

            $this->assertWindowOpen($court, $startUtc, $startUtc->copy()->addMinutes($durationMinutes));
        } else {
            $availableCourts = $this->findAvailableCourts(
                $startUtc,
                $durationMinutes,
                $data['court_preference'] ?? $data['court_type'] ?? null,
                $data['exclude_booking_id'] ?? null
            );

            if ($availableCourts->isEmpty()) {
                throw new SlotConflictException('No available courts for the requested time');
            }

            // Prefer the first court from available results
            $court = $availableCourts->first();

            $this->assertWindowOpen($court, $startUtc, $startUtc->copy()->addMinutes($durationMinutes));
        }

        // Source-specific validations
        if ($source === BookingSource::Online) {
            // start_at not in the past
            if ($startUtc->lt(now('UTC'))) {
                throw new BookingRuleException('Start time cannot be in the past');
            }

            // not beyond max_advance_days
            $maxAdvanceDays = $this->settings->getInt('max_advance_days', 7);
            $maxAdvance = CarbonImmutable::now('UTC')->addDays($maxAdvanceDays);

            if ($startUtc->gt($maxAdvance)) {
                throw new BookingRuleException(
                    'Booking cannot be made more than '.$maxAdvanceDays.' days in advance'
                );
            }

            // if user_id is non-null, check active holding bookings count
            $userId = $data['user_id'] ?? (
                $source === BookingSource::Online && $actor !== null ? $actor->id : null
            );

            if ($userId !== null) {
                $activeBookingsCount = Booking::where('user_id', $userId)
                    ->where('status', BookingStatus::PendingPayment)
                    ->where('hold_expires_at', '>', now('UTC'))
                    ->count();

                $maxActiveBookings = $this->settings->getInt('max_active_bookings_per_player', 3);

                if ($activeBookingsCount >= $maxActiveBookings) {
                    throw new BookingRuleException(
                        'Maximum active bookings per player reached'
                    );
                }
            }
        }

        // Store user_id
        $userId = $data['user_id'] ?? (
            $source === BookingSource::Online && $actor !== null ? $actor->id : null
        );

        // Quote total centavos
        $totalCentavos = $this->pricing->quoteRangeCentavos(
            $court,
            $startUtc,
            $durationMinutes
        );

        // DB transaction
        return DB::transaction(function () use (
            $data,
            $actor,
            $startUtc,
            $durationMinutes,
            $source,
            $court,
            $userId,
            $totalCentavos

        ) {
            // Create Booking
            $booking = Booking::create([
                'user_id' => $userId,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? '',
                'court_id' => $court->id,
                'start_at' => $startUtc,
                'end_at' => $startUtc->copy()->addMinutes($durationMinutes),
                'status' => $source === BookingSource::Staff ? BookingStatus::Confirmed : BookingStatus::PendingPayment,
                'source' => $source,
                'total_centavos' => $totalCentavos,
                'hold_expires_at' => $source === BookingSource::Staff
                    ? null
                    : now('UTC')->addMinutes(
                        $this->settings->getInt('payment_hold_minutes', 30)
                    ),
            ]);

            // Insert BookingSlot rows
            $this->reserveSlots($booking, $court, $startUtc, $durationMinutes);

            // Log booking.created via AuditLogger
            $this->audit->log($actor, 'booking.created', $booking);

            // Return fresh booking with court and slots
            $booking->load(['court', 'slots']);

            return $booking;
        });
    }

    public function checkIn(Booking $booking, User $actor): Booking
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw new BookingRuleException('Booking must be confirmed to check in');
        }

        $booking->status = BookingStatus::CheckedIn;
        $booking->checked_in_at = now('UTC');
        $booking->save();

        $this->audit->log($actor, 'booking.checked_in', $booking);

        return $booking;
    }

    public function extend(
        Booking $booking,
        int $additionalMinutes,
        User $actor,
        bool $overrideMax = false
    ): Booking {
        if (! $booking->status->holdsSlots()) {
            throw new BookingRuleException('Booking does not hold slots');
        }

        if ($additionalMinutes <= 0) {
            throw new BookingRuleException('Additional minutes must be greater than 0');
        }

        $maxBookingMinutes = $this->settings->getInt('max_booking_minutes', 120);

        // Calculate current duration in minutes (start before end!)
        $currentDuration = (int) $booking->start_at->diffInMinutes($booking->end_at);

        if (! $overrideMax && ($currentDuration + $additionalMinutes) > $maxBookingMinutes) {
            throw new BookingRuleException(
                "Extended duration exceeds maximum of {$maxBookingMinutes} minutes"
            );
        }

        $court = $booking->court;
        $newEnd = CarbonImmutable::instance($booking->end_at)->utc()->addMinutes($additionalMinutes);

        // Validate extended window
        $this->assertWindowOpen($court, CarbonImmutable::instance($booking->start_at)->utc(), $newEnd);

        // Quote extra centavos
        $totalCentavos = $this->pricing->quoteRangeCentavos(
            $court,
            $booking->end_at,
            $additionalMinutes
        );

        return DB::transaction(function () use (
            $booking,
            $additionalMinutes,
            $actor,
            $totalCentavos,
            $court,
            $newEnd

        ) {
            // Insert new BookingSlot rows catching QueryException -> SlotConflictException
            $this->reserveSlots($booking, $court, CarbonImmutable::instance($booking->end_at)->utc(), $additionalMinutes);

            // Update end_at and total_centavos
            $booking->end_at = $newEnd;
            $booking->total_centavos += $totalCentavos;
            $booking->save();

            // Log booking.extended via AuditLogger
            $this->audit->log($actor, 'booking.extended', $booking);

            return $booking;
        });
    }

    public function move(
        Booking $booking,
        Court $targetCourt,
        CarbonInterface $newStartUtc,
        User $actor
    ): Booking {
        if (! $booking->status->holdsSlots()) {
            throw new BookingRuleException('Booking does not hold slots');
        }

        if (! $targetCourt->is_active) {
            throw new BookingRuleException('Target court is not active');
        }

        // Calculate duration to preserve (start before end!)
        $durationMinutes = (int) $booking->start_at->diffInMinutes($booking->end_at);

        $start = CarbonImmutable::instance($newStartUtc)->utc();
        $end = $start->addMinutes($durationMinutes);

        // Validate window against operating hours and closures
        $this->assertWindowOpen($targetCourt, $start, $end);

        return DB::transaction(function () use (
            $booking,
            $targetCourt,
            $start,
            $end,
            $actor,
            $durationMinutes

        ) {
            // Delete old slots
            $booking->slots()->delete();

            // Insert new BookingSlot rows catching QueryException -> SlotConflictException
            // which rolls back transaction
            $this->reserveSlots($booking, $targetCourt, $start, $durationMinutes);

            // Update booking court_id, start_at, end_at
            $booking->court_id = $targetCourt->id;
            $booking->start_at = $start;
            $booking->end_at = $end;
            $booking->save();

            // Log booking.moved via AuditLogger
            $this->audit->log($actor, 'booking.moved', $booking);

            return $booking;
        });
    }

    public function cancel(
        Booking $booking,
        User $actor,
        ?string $reason = null
    ): Booking {
        if (! $booking->status->holdsSlots()) {
            throw new BookingRuleException('Booking does not hold slots');
        }

        // If not staff/admin, requires user_id match and cutoff check
        if (! $actor->isStaffOrAdmin()) {
            if ($booking->user_id !== $actor->id) {
                throw new BookingRuleException('You can only cancel your own bookings');
            }

            $cancelCutoffHours = $this->settings->getInt('cancel_cutoff_hours', 2);
            $cutoffTime = $booking->start_at->copy()
                ->subHours($cancelCutoffHours);

            if (now('UTC')->gt($cutoffTime)) {
                throw new BookingRuleException(
                    'Cancellation cutoff of '.$cancelCutoffHours.' hours has passed'
                );
            }
        }

        return DB::transaction(function () use (
            $booking,
            $actor,
            $reason
        ) {
            // Set Cancelled, cancelled_at, cancel_reason
            $booking->status = BookingStatus::Cancelled;
            $booking->cancelled_at = now('UTC');
            $booking->cancel_reason = $reason;
            $booking->save();

            // Delete slots
            $booking->slots()->delete();

            // Log booking.cancelled via AuditLogger
            $this->audit->log($actor, 'booking.cancelled', $booking);

            return $booking;
        });
    }

    public function markNoShow(Booking $booking, ?User $actor = null): Booking
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw new BookingRuleException('Booking must be confirmed to mark as no-show');
        }

        $booking->status = BookingStatus::NoShow;
        $booking->save();

        // Delete slots
        $booking->slots()->delete();

        // Log booking.no_show via AuditLogger (actor = $actor, which can be null)
        $this->audit->log($actor, 'booking.no_show', $booking);

        return $booking;
    }

    public function expireHold(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::PendingPayment) {
            throw new BookingRuleException('Booking must be in PendingPayment status to expire hold');
        }

        $booking->status = BookingStatus::Expired;
        $booking->save();

        // Delete slots
        $booking->slots()->delete();

        // Log booking.expired with $actor = null
        $this->audit->log(null, 'booking.expired', $booking);

        return $booking;
    }
}
