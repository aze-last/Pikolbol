<?php

namespace App\Services;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\RentalItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CustomerAvailabilityService
{
    public function __construct(
        private SettingService $settings,
    ) {}

    /**
     * @return array{
     *     date: string,
     *     duration_minutes: int,
     *     preference: string,
     *     first_available: array<string, mixed>|null,
     *     periods: array{morning: list<array<string, mixed>>, afternoon: list<array<string, mixed>>, evening: list<array<string, mixed>>},
     *     rental_items: list<array<string, mixed>>
     * }
     *
     * @throws BookingRuleException
     */
    public function dayAvailability(string $manilaDate, int $durationMinutes, ?CourtType $preference = null): array
    {
        $slotMinutes = max(15, $this->settings->getInt('slot_minutes', 30));
        $minDuration = $this->settings->getInt('min_booking_minutes', 60);
        $maxDuration = $this->settings->getInt('max_booking_minutes', 120);
        $maxAdvanceDays = $this->settings->getInt('max_advance_days', 7);
        $bufferMinutes = $this->settings->getInt('buffer_minutes', 0);
        $defaultRate = $this->settings->getInt('default_price_per_hour_centavos', 30000);

        if ($durationMinutes < $minDuration || $durationMinutes > $maxDuration || ($durationMinutes % $slotMinutes) !== 0) {
            throw new BookingRuleException(
                "Duration must be between {$minDuration} and {$maxDuration} minutes in {$slotMinutes}-minute steps."
            );
        }

        $targetDayManila = CarbonImmutable::createFromFormat('Y-m-d', $manilaDate, 'Asia/Manila');

        if ($targetDayManila === false) {
            throw new BookingRuleException('Invalid date format.');
        }

        $targetDayManila = $targetDayManila->startOfDay();
        $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();

        if ($targetDayManila->lt($todayManila)) {
            throw new BookingRuleException('Cannot query availability for past dates.');
        }

        if ($targetDayManila->gt($todayManila->addDays($maxAdvanceDays))) {
            throw new BookingRuleException("Availability is open up to {$maxAdvanceDays} days in advance.");
        }

        $rentalItems = $this->publicRentalItemsSummary($targetDayManila);

        $hours = OperatingHour::query()
            ->where('day_of_week', $targetDayManila->dayOfWeek)
            ->first();

        $empty = [
            'date' => $manilaDate,
            'duration_minutes' => $durationMinutes,
            'preference' => $preference?->value ?? 'any',
            'first_available' => null,
            'periods' => [
                'morning' => [],
                'afternoon' => [],
                'evening' => [],
            ],
            'rental_items' => $rentalItems,
        ];

        if ($hours === null || $hours->is_closed) {
            return $empty;
        }

        $closures = Closure::query()
            ->whereDate('date', $manilaDate)
            ->get(['court_id']);

        if ($closures->contains(fn (Closure $closure): bool => $closure->court_id === null)) {
            return $empty;
        }

        $closedCourtIds = $closures->pluck('court_id')->filter()->all();

        $courts = Court::query()
            ->where('is_active', true)
            ->when($preference !== null, fn ($q) => $q->where('type', $preference))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->reject(fn (Court $court): bool => in_array($court->id, $closedCourtIds, true))
            ->values();

        if ($courts->isEmpty()) {
            return $empty;
        }

        $openManila = $targetDayManila->setTimeFromTimeString($hours->open_time);
        $closeManila = in_array($hours->close_time, ['24:00', '24:00:00'], true)
            ? $targetDayManila->addDay()
            : $targetDayManila->setTimeFromTimeString($hours->close_time);

        $openUtc = $openManila->utc();
        $closeUtc = $closeManila->utc();

        $occupiedSlotsByCourt = BookingSlot::query()
            ->whereIn('court_id', $courts->pluck('id'))
            ->where('slot_start', '>=', $openUtc->subMinutes($slotMinutes))
            ->where('slot_start', '<', $closeUtc->addMinutes($slotMinutes))
            ->get(['court_id', 'slot_start'])
            ->groupBy('court_id')
            ->map(function (Collection $rows): array {
                $lookup = [];
                foreach ($rows as $row) {
                    $lookup[$row->slot_start->utc()->format('Y-m-d H:i:s')] = true;
                }

                return $lookup;
            });

        $bufferWindowsByCourt = [];
        if ($bufferMinutes > 0) {
            $activeBookings = Booking::query()
                ->whereIn('court_id', $courts->pluck('id'))
                ->whereIn('status', [
                    BookingStatus::PendingPayment,
                    BookingStatus::PendingVerification,
                    BookingStatus::Confirmed,
                    BookingStatus::CheckedIn,
                ])
                ->where('start_at', '<', $closeUtc->addMinutes($bufferMinutes))
                ->where('end_at', '>', $openUtc->subMinutes($bufferMinutes))
                ->get(['court_id', 'start_at', 'end_at']);

            foreach ($activeBookings as $booking) {
                $bufferWindowsByCourt[$booking->court_id][] = [
                    $booking->start_at->utc()->getTimestamp() - ($bufferMinutes * 60),
                    $booking->end_at->utc()->getTimestamp() + ($bufferMinutes * 60),
                ];
            }
        }

        $priceRules = PriceRule::query()
            ->where(fn ($q) => $q->whereNull('day_of_week')->orWhere('day_of_week', $targetDayManila->dayOfWeek))
            ->orderByDesc('priority')
            ->orderByRaw('CASE WHEN court_id IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('id')
            ->get();

        $nowUtc = CarbonImmutable::now('UTC');
        $slotsPerBooking = intdiv($durationMinutes, $slotMinutes);
        $periods = ['morning' => [], 'afternoon' => [], 'evening' => []];
        $firstAvailable = null;

        for ($cursor = $openManila; $cursor->addMinutes($durationMinutes)->lte($closeManila); $cursor = $cursor->addMinutes($slotMinutes)) {
            $slotStartUtc = $cursor->utc();

            if ($slotStartUtc->lt($nowUtc)) {
                continue;
            }

            $slotEndUtc = $slotStartUtc->addMinutes($durationMinutes);
            $slotKeys = [];
            for ($i = 0; $i < $slotsPerBooking; $i++) {
                $slotKeys[] = $slotStartUtc->addMinutes($i * $slotMinutes)->format('Y-m-d H:i:s');
            }

            $prevKey = $slotStartUtc->subMinutes($slotMinutes)->format('Y-m-d H:i:s');
            $nextKey = $slotEndUtc->format('Y-m-d H:i:s');

            $availableCandidates = [];

            foreach ($courts as $court) {
                $courtMap = $occupiedSlotsByCourt->get($court->id, []);
                $blocked = false;

                foreach ($slotKeys as $key) {
                    if (isset($courtMap[$key])) {
                        $blocked = true;
                        break;
                    }
                }

                if (! $blocked && $bufferMinutes > 0 && isset($bufferWindowsByCourt[$court->id])) {
                    $startTs = $slotStartUtc->getTimestamp();
                    $endTs = $slotEndUtc->getTimestamp();
                    foreach ($bufferWindowsByCourt[$court->id] as [$winStart, $winEnd]) {
                        if ($startTs < $winEnd && $endTs > $winStart) {
                            $blocked = true;
                            break;
                        }
                    }
                }

                if ($blocked) {
                    continue;
                }

                $gapScore = (isset($courtMap[$prevKey]) || isset($courtMap[$nextKey])) ? 0 : 1;
                $availableCandidates[] = [
                    'court' => $court,
                    'gap_score' => $gapScore,
                ];
            }

            if ($availableCandidates === []) {
                continue;
            }

            usort($availableCandidates, function (array $a, array $b): int {
                return [$a['gap_score'], $a['court']->sort_order, $a['court']->id]
                    <=> [$b['gap_score'], $b['court']->sort_order, $b['court']->id];
            });

            /** @var Court $selectedCourt */
            $selectedCourt = $availableCandidates[0]['court'];
            $priceCentavos = $this->quoteInMemory($selectedCourt, $cursor, $durationMinutes, $slotMinutes, $priceRules, $defaultRate);

            $entry = [
                'start_at' => $slotStartUtc->toIso8601String(),
                'start_at_manila' => $cursor->toIso8601String(),
                'end_at_manila' => $cursor->addMinutes($durationMinutes)->toIso8601String(),
                'label' => $cursor->format('g:i A'),
                'price_centavos' => $priceCentavos,
                'available_courts_count' => count($availableCandidates),
            ];

            if ($firstAvailable === null) {
                $firstAvailable = $entry;
            }

            $hour = (int) $cursor->format('H');
            if ($hour < 12) {
                $periods['morning'][] = $entry;
            } elseif ($hour < 17) {
                $periods['afternoon'][] = $entry;
            } else {
                $periods['evening'][] = $entry;
            }
        }

        return [
            'date' => $manilaDate,
            'duration_minutes' => $durationMinutes,
            'preference' => $preference?->value ?? 'any',
            'first_available' => $firstAvailable,
            'periods' => $periods,
            'rental_items' => $rentalItems,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function nearestAlternatives(CarbonImmutable $requestedStartUtc, int $durationMinutes, ?CourtType $preference = null, int $limit = 4): array
    {
        $manilaStart = $requestedStartUtc->setTimezone('Asia/Manila');

        try {
            $day = $this->dayAvailability($manilaStart->format('Y-m-d'), $durationMinutes, $preference);
        } catch (BookingRuleException) {
            return [];
        }

        $allSlots = array_merge(
            $day['periods']['morning'],
            $day['periods']['afternoon'],
            $day['periods']['evening']
        );

        $targetTs = $requestedStartUtc->getTimestamp();

        usort($allSlots, function (array $a, array $b) use ($targetTs): int {
            $diffA = abs(CarbonImmutable::parse($a['start_at'])->getTimestamp() - $targetTs);
            $diffB = abs(CarbonImmutable::parse($b['start_at'])->getTimestamp() - $targetTs);

            return $diffA <=> $diffB;
        });

        return array_slice($allSlots, 0, $limit);
    }

    /**
     * @param  Collection<int, PriceRule>  $rules
     */
    private function quoteInMemory(
        Court $court,
        CarbonImmutable $startManila,
        int $durationMinutes,
        int $slotMinutes,
        Collection $rules,
        int $defaultRate
    ): int {
        $total = 0;

        for ($elapsed = 0; $elapsed < $durationMinutes; $elapsed += $slotMinutes) {
            $cursor = $startManila->addMinutes($elapsed);
            $time = $cursor->format('H:i');
            $step = min($slotMinutes, $durationMinutes - $elapsed);

            $rate = $defaultRate;
            foreach ($rules as $rule) {
                if ($rule->court_id !== null && $rule->court_id !== $court->id) {
                    continue;
                }
                if ($rule->start_time <= $time && $rule->end_time > $time) {
                    $rate = (int) $rule->price_per_hour_centavos;
                    break;
                }
            }

            $total += intdiv($rate * $step, 60);
        }

        return $total;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function publicRentalItemsSummary(CarbonImmutable $dayManila): array
    {
        $items = RentalItem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $dayStartUtc = $dayManila->startOfDay()->utc();
        $dayEndUtc = $dayManila->addDay()->startOfDay()->utc();

        $maxReservedByItem = BookingRental::query()
            ->whereIn('rental_item_id', $items->pluck('id'))
            ->whereIn('status', [BookingRentalStatus::Reserved, BookingRentalStatus::Out])
            ->whereHas('booking', function ($q) use ($dayStartUtc, $dayEndUtc): void {
                $q->whereIn('status', [
                    BookingStatus::PendingPayment,
                    BookingStatus::PendingVerification,
                    BookingStatus::Confirmed,
                    BookingStatus::CheckedIn,
                ])->where('start_at', '<', $dayEndUtc)
                    ->where('end_at', '>', $dayStartUtc);
            })
            ->selectRaw('rental_item_id, SUM(qty) as total_qty')
            ->groupBy('rental_item_id')
            ->pluck('total_qty', 'rental_item_id');

        return $items->map(function (RentalItem $item) use ($maxReservedByItem): array {
            $used = (int) ($maxReservedByItem[$item->id] ?? 0);

            return [
                'code' => $item->code,
                'name' => $item->name,
                'price_per_block_centavos' => $item->price_per_block_centavos,
                'block_minutes' => $item->block_minutes,
                'deposit_centavos' => $item->deposit_centavos,
                'stock_total' => $item->stock_total,
                'available_qty' => max(0, $item->stock_total - $used),
            ];
        })->values()->all();
    }
}
