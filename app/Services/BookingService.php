<?php

namespace App\Services;

use App\Contracts\Notifier;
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
        public AuditLogger $audit,
        public ?Notifier $notifier = null
    ) {}

    private function notifier(): Notifier
    {
        return $this->notifier ?? app(Notifier::class);
    }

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
                $sqlState = (string) $e->getCode();
                $driverCode = (int) ($e->errorInfo[1] ?? 0);
                $message = strtolower($e->getMessage());
                $isDuplicateKey = $driverCode === 1062
                    || $driverCode === 19
                    || $sqlState === '23505'
                    || $sqlState === '19'
                    || str_contains($message, 'unique constraint')
                    || str_contains($message, 'duplicate entry');

                if ($isDuplicateKey) {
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
        ?int $excludeBookingId = null,
        bool $strictPreference = false
    ): Collection {
        $slotMinutes = $this->settings->getInt('slot_minutes', 30);
        $bufferMinutes = $this->settings->getInt('buffer_minutes', 0);

        $start = CarbonImmutable::instance($startUtc)->utc();
        $end = $start->copy()->addMinutes($durationMinutes);

        $slotTimes = $this->slotTimesForRange($start, $durationMinutes);

        $manilaDate = $start->setTimezone('Asia/Manila')->format('Y-m-d');

        $allCourts = Court::where('is_active', true)
            ->when($strictPreference && $preference !== null, fn ($q) => $q->where('type', $preference))
            ->get();

        // Filter out courts closed by Closure on Manila date
        $closedCourtIds = Closure::whereDate('date', $manilaDate)
            ->where(function ($q): void {
                $q->whereNull('court_id')->orWhereNotNull('court_id');
            })
            ->get(['court_id']);

        $hasVenueClosure = $closedCourtIds->contains(fn ($closure): bool => $closure->court_id === null);
        $specificClosedIds = $closedCourtIds->pluck('court_id')->filter()->all();

        $filteredCourts = $hasVenueClosure
            ? collect()
            : $allCourts->reject(fn ($court): bool => in_array($court->id, $specificClosedIds, true));

        // Check neighbor slots to pack bookings adjacent to existing reservations and avoid fragmented gaps
        $prevSlot = $start->subMinutes($slotMinutes);
        $neighborCourts = BookingSlot::query()
            ->whereIn('slot_start', [$prevSlot, $end])
            ->when($excludeBookingId, fn ($q) => $q->where('booking_id', '!=', $excludeBookingId))
            ->pluck('court_id')
            ->filter(fn ($id): bool => is_int($id) || is_string($id))
            ->flip();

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

        // Order: preference first, neighbor gap-packing next, then sort_order, then id
        $sortedCourts = $availableCourts->sortBy(function ($court) use ($preference, $neighborCourts): array {
            $prefScore = ($preference !== null && $court->type === $preference) ? 0 : 1;
            $gapScore = $neighborCourts->has($court->id) ? 0 : 1;

            return [$prefScore, $gapScore, $court->sort_order, $court->id];
        });

        return new Collection($sortedCourts->values()->all());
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

        $allowExtendedDuration = (bool) ($data['allow_extended_duration'] ?? false)
            && (($data['source'] ?? null) === BookingSource::Staff);

        if ($durationMinutes < $minBookingMinutes || (! $allowExtendedDuration && $durationMinutes > $maxBookingMinutes)) {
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

        if ($source === BookingSource::Online) {
            if ($actor !== null && ! $actor->is_active) {
                throw new BookingRuleException('This account is blocked from online booking.');
            }

            if (User::where('phone', $data['customer_phone'])->where('is_active', false)->exists()) {
                throw new BookingRuleException('This account is blocked from online booking.');
            }
        }

        // Determine court
        $courtId = $data['court_id'] ?? null;
        $candidateCourts = new Collection;

        if ($courtId !== null) {
            $court = Court::where('is_active', true)->find($courtId);

            if ($court === null) {
                throw new BookingRuleException('Selected court is not active');
            }

            $this->assertWindowOpen($court, $startUtc, $startUtc->copy()->addMinutes($durationMinutes));
            $candidateCourts->push($court);
        } else {
            $candidateCourts = $this->findAvailableCourts(
                $startUtc,
                $durationMinutes,
                $data['court_preference'] ?? $data['court_type'] ?? null,
                $data['exclude_booking_id'] ?? null,
                (bool) ($data['strict_preference'] ?? false)
            );

            if ($candidateCourts->isEmpty()) {
                throw new SlotConflictException('No available courts for the requested time');
            }

            $this->assertWindowOpen($candidateCourts->first(), $startUtc, $startUtc->copy()->addMinutes($durationMinutes));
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
        }

        // Store user_id
        $userId = $data['user_id'] ?? (
            $source === BookingSource::Online && $actor !== null ? $actor->id : null
        );

        $lastConflict = null;
        $bufferMinutes = $this->settings->getInt('buffer_minutes', 0);

        foreach ($candidateCourts as $court) {
            $this->assertWindowOpen($court, $startUtc, $startUtc->copy()->addMinutes($durationMinutes));

            $totalCentavos = $this->pricing->quoteRangeCentavos(
                $court,
                $startUtc,
                $durationMinutes
            );

            try {
                $created = DB::transaction(function () use (
                    $data,
                    $actor,
                    $startUtc,
                    $durationMinutes,
                    $source,
                    $court,
                    $userId,
                    $totalCentavos,
                    $bufferMinutes
                ) {
                    if ($bufferMinutes > 0) {
                        Court::query()->lockForUpdate()->findOrFail($court->id);
                        $endUtc = $startUtc->copy()->addMinutes($durationMinutes);
                        $hasBufferOverlap = Booking::where('court_id', $court->id)
                            ->whereIn('status', [
                                BookingStatus::PendingPayment,
                                BookingStatus::PendingVerification,
                                BookingStatus::Confirmed,
                                BookingStatus::CheckedIn,
                            ])
                            ->where('start_at', '<', $endUtc->addMinutes($bufferMinutes))
                            ->where('end_at', '>', $startUtc->subMinutes($bufferMinutes))
                            ->exists();

                        if ($hasBufferOverlap) {
                            throw new SlotConflictException('Requested court slots conflict with cleanup buffer');
                        }
                    }

                    if ($source === BookingSource::Online && $userId !== null) {
                        User::query()->lockForUpdate()->find($userId);

                        $activeBookingsCount = Booking::where('user_id', $userId)
                            ->where('status', BookingStatus::PendingPayment)
                            ->where('hold_expires_at', '>', now('UTC'))
                            ->count();

                        $maxActiveBookings = $this->settings->getInt('max_active_bookings_per_player', 3);

                        if ($activeBookingsCount >= $maxActiveBookings) {
                            throw new BookingRuleException(
                                "You already have {$maxActiveBookings} unpaid court holds in progress. Complete payment or cancel one in Find My Booking before holding another slot."
                            );
                        }
                    }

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

                    $this->reserveSlots($booking, $court, $startUtc, $durationMinutes);
                    $this->audit->log($actor, 'booking.created', $booking);

                    $booking->load(['court', 'slots']);

                    return $booking;
                });

                DB::afterCommit(fn () => $this->notifier()->bookingCreated($created));

                return $created;
            } catch (SlotConflictException $e) {
                $lastConflict = $e;
                if ($courtId !== null) {
                    throw $e;
                }
            }
        }

        throw $lastConflict ?? new SlotConflictException('No available courts for the requested time');
    }

    public function checkIn(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $actor): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== BookingStatus::Confirmed) {
                throw new BookingRuleException('Booking must be confirmed to check in');
            }

            $locked->status = BookingStatus::CheckedIn;
            $locked->checked_in_at = now('UTC');
            $locked->save();

            $this->audit->log($actor, 'booking.checked_in', $locked);

            return $locked;
        });
    }

    public function extend(
        Booking $booking,
        int $additionalMinutes,
        User $actor,
        bool $overrideMax = false
    ): Booking {
        if ($additionalMinutes <= 0) {
            throw new BookingRuleException('Additional minutes must be greater than 0');
        }

        if (! $overrideMax && ! $this->settings->getBool('extension_allowed', true)) {
            throw new BookingRuleException('Court extensions are currently disabled.');
        }

        $maxBookingMinutes = $this->settings->getInt('max_booking_minutes', 120);

        return DB::transaction(function () use (
            $booking,
            $additionalMinutes,
            $actor,
            $overrideMax,
            $maxBookingMinutes
        ) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->status->holdsSlots()) {
                throw new BookingRuleException('Booking does not hold slots');
            }

            $lockedStart = CarbonImmutable::instance($locked->start_at)->utc();
            $lockedEnd = CarbonImmutable::instance($locked->end_at)->utc();
            $currentDuration = (int) $lockedStart->diffInMinutes($lockedEnd);

            if (! $overrideMax && ($currentDuration + $additionalMinutes) > $maxBookingMinutes) {
                throw new BookingRuleException(
                    "Extended duration exceeds maximum of {$maxBookingMinutes} minutes"
                );
            }

            $court = $locked->court;
            $newEnd = $lockedEnd->addMinutes($additionalMinutes);

            // Validate extended window
            $this->assertWindowOpen($court, $lockedStart, $newEnd);

            // Quote extra centavos
            $totalCentavos = $this->pricing->quoteRangeCentavos(
                $court,
                $lockedEnd,
                $additionalMinutes
            );

            // Insert new BookingSlot rows catching QueryException -> SlotConflictException
            $this->reserveSlots($locked, $court, $lockedEnd, $additionalMinutes);

            // Update end_at and total_centavos
            $locked->end_at = $newEnd;
            $locked->total_centavos += $totalCentavos;
            $locked->save();

            // Log booking.extended via AuditLogger
            $this->audit->log($actor, 'booking.extended', $locked);

            return $locked;
        });
    }

    public function move(
        Booking $booking,
        ?Court $targetCourt,
        CarbonInterface $newStartUtc,
        ?User $actor = null,
        bool $viaPublicToken = false
    ): Booking {
        if (! $booking->status->holdsSlots()) {
            throw new BookingRuleException('Booking does not hold slots');
        }

        $this->assertPlayerAuthorizationAndCutoff($booking, $actor, $viaPublicToken, 'Move');

        // Calculate duration to preserve (start before end!)
        $durationMinutes = (int) $booking->start_at->diffInMinutes($booking->end_at);

        $start = CarbonImmutable::instance($newStartUtc)->utc();
        $end = $start->addMinutes($durationMinutes);

        if ($actor === null || ! $actor->isStaffOrAdmin()) {
            if ($start->lt(now('UTC'))) {
                throw new BookingRuleException('New start time cannot be in the past');
            }

            $maxAdvanceDays = $this->settings->getInt('max_advance_days', 7);
            if ($start->gt(CarbonImmutable::now('UTC')->addDays($maxAdvanceDays))) {
                throw new BookingRuleException('Booking cannot be moved beyond '.$maxAdvanceDays.' days in advance');
            }
        }

        if ($targetCourt === null) {
            $candidates = $this->findAvailableCourts(
                $start,
                $durationMinutes,
                $booking->court?->type,
                $booking->id
            );

            if ($candidates->isEmpty()) {
                throw new SlotConflictException('No available courts for the requested time');
            }

            $targetCourt = $candidates->first();
        }

        if (! $targetCourt->is_active) {
            throw new BookingRuleException('Target court is not active');
        }

        // Validate window against operating hours and closures
        $this->assertWindowOpen($targetCourt, $start, $end);

        $moved = DB::transaction(function () use (
            $booking,
            $targetCourt,
            $start,
            $end,
            $actor,
            $durationMinutes
        ) {
            $previousTotal = $booking->total_centavos;

            // Delete old slots
            $booking->slots()->delete();
            $booking->unsetRelation('slots');

            // Insert new BookingSlot rows catching QueryException -> SlotConflictException
            // which rolls back transaction
            $this->reserveSlots($booking, $targetCourt, $start, $durationMinutes);

            // Update booking court_id, start_at, end_at and recompute price for the new window
            $booking->court_id = $targetCourt->id;
            $booking->start_at = $start;
            $booking->end_at = $end;
            $booking->total_centavos = $this->pricing->quoteRangeCentavos(
                $targetCourt,
                $start,
                $durationMinutes
            );
            $booking->save();

            // Log booking.moved via AuditLogger
            $this->audit->log(
                $actor,
                'booking.moved',
                $booking,
                ['total_centavos' => $previousTotal],
                ['total_centavos' => $booking->total_centavos]
            );

            return $booking->fresh(['court', 'slots']);
        });

        $this->notifier()->bookingMoved($moved);

        return $moved;
    }

    public function cancel(
        Booking $booking,
        ?User $actor = null,
        ?string $reason = null,
        bool $viaPublicToken = false
    ): Booking {
        $cancelled = DB::transaction(function () use (
            $booking,
            $actor,
            $reason,
            $viaPublicToken
        ) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->status->holdsSlots()) {
                throw new BookingRuleException('Booking does not hold slots');
            }

            $this->assertPlayerAuthorizationAndCutoff($locked, $actor, $viaPublicToken, 'Cancellation');

            // Set Cancelled, cancelled_at, cancel_reason
            $locked->status = BookingStatus::Cancelled;
            $locked->cancelled_at = now('UTC');
            $locked->cancel_reason = $reason;
            $locked->save();

            // Delete slots
            $locked->slots()->delete();
            $locked->unsetRelation('slots');

            // Log booking.cancelled via AuditLogger
            $this->audit->log($actor, 'booking.cancelled', $locked);

            return $locked;
        });

        $this->notifier()->bookingCancelled($cancelled, $reason);

        return $cancelled;
    }

    /**
     * @throws BookingRuleException
     */
    private function assertPlayerAuthorizationAndCutoff(
        Booking $booking,
        ?User $actor,
        bool $viaPublicToken,
        string $actionLabel
    ): void {
        if ($actor !== null && $actor->isStaffOrAdmin()) {
            return;
        }

        if ($actor !== null && $booking->user_id !== null && $booking->user_id !== $actor->id) {
            throw new BookingRuleException('You can only modify your own bookings');
        }

        if ($actor !== null && $booking->user_id === null && ! $viaPublicToken) {
            throw new BookingRuleException('You can only modify your own bookings');
        }

        if ($actor === null && $booking->user_id !== null && ! $viaPublicToken) {
            throw new BookingRuleException('You can only modify your own bookings');
        }

        $cancelCutoffHours = $this->settings->getInt('cancel_cutoff_hours', 2);
        $cutoffTime = $booking->start_at->copy()->subHours($cancelCutoffHours);

        if (now('UTC')->gt($cutoffTime)) {
            throw new BookingRuleException(
                $actionLabel.' cutoff of '.$cancelCutoffHours.' hours has passed'
            );
        }
    }

    public function markNoShow(Booking $booking, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== BookingStatus::Confirmed) {
                throw new BookingRuleException('Booking must be confirmed to mark as no-show');
            }

            $locked->status = BookingStatus::NoShow;
            $locked->save();

            // Delete slots atomically with the status change
            $locked->slots()->delete();
            $locked->unsetRelation('slots');

            // Log booking.no_show via AuditLogger (actor = $actor, which can be null)
            $this->audit->log($actor, 'booking.no_show', $locked);

            return $locked;
        });
    }

    public function expireHold(Booking $booking): Booking
    {
        $expired = DB::transaction(function () use ($booking): ?Booking {
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->where('status', BookingStatus::PendingPayment)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return null;
            }

            $locked->status = BookingStatus::Expired;
            $locked->save();

            // Delete slots
            $locked->slots()->delete();
            $locked->unsetRelation('slots');

            // Log booking.expired with $actor = null
            $this->audit->log(null, 'booking.expired', $locked);

            return $locked;
        });

        return $expired ?? ($booking->fresh() ?? $booking);
    }
}
