<?php

namespace Tests\Concurrency\CustomerA;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;

/**
 * S3 scenarios: extension races (GAPS 3A, 3B) proven or disproven under real
 * multi-process parallel load.
 */
class ExtendRaceTest extends QaRaceTestCase
{
    /**
     * S3a variant 1 (GAP 3A): A holds 04:00-05:00, B holds 05:00-05:30. TWO
     * workers both call extend(A, 30) at the same epoch. Both must fail with
     * SlotConflictException, and A must remain byte-identical
     * (end_at 05:00, same total_centavos, still 2 slots).
     */
    public function test_s3a_parallel_extend_into_occupied_slot_fails_and_preserves_booking(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                // seedAdjacentBookings creates the court itself.
            });
            $context = $this->seedAdjacentBookings(withNeighbour: true);

            $preEnd = $context['aBooking']->end_at->toIso8601String();
            $preTotal = (int) $context['aBooking']->total_centavos;

            $plan = [
                'action' => 'extend',
                'booking_id' => (int) $context['aBooking']->id,
                'minutes' => 30,
                'actor_id' => (int) $context['playerA']->id,
                'override_max' => false,
            ];

            $workers = $this->spawnWorkers([$plan, ['worker' => 'w2'] + $plan]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(0, $succeeded, 'No parallel extend may succeed into B\'s occupied 05:00 slot.'."\n".$this->workerSummary($workers));
            $this->assertCount(2, $failed);

            foreach ($failed as $loser) {
                $this->assertSame(
                    SlotConflictException::class,
                    $loser['exception_class'],
                    'Both racing extends must fail with SlotConflictException.'."\n".$this->workerSummary($workers)
                );
                $this->assertFriendlyExceptionMessage((string) $loser['exception_message'], 'S3a variant 1');
            }

            $fresh = $context['aBooking']->fresh();
            $this->assertNotNull($fresh);
            $this->assertSame($preEnd, $fresh->end_at->toIso8601String(), 'end_at must be byte-identical after failed extends.');
            $this->assertSame($preTotal, (int) $fresh->total_centavos, 'total_centavos must be unchanged after failed extends.');
            $this->assertSame(2, $fresh->slots()->count(), 'A must still hold exactly 2 slots.');
            $this->assertSame(0, $this->auditCount('booking.extended'), 'No booking.extended audit row may be written.');

            // B untouched.
            $b = $context['bBooking']->fresh();
            $this->assertNotNull($b);
            $this->assertSame('2026-01-12T05:30:00+00:00', $b->end_at->toIso8601String());
            $this->assertSame(1, $b->slots()->count());

            $this->assertNoDuplicateSlotRows('S3a: duplicate slot rows.');
        });
    }

    /**
     * S3a variant 2 (GAP 3A): extend(A, +30) races B's createBooking for the
     * same 05:00 slot. Exactly one winner; invariants:
     *   - B succeeded  <=>  A.end_at == 05:00 (extend lost the slot)
     *   - B failed     <=>  A.end_at == 05:30 (extend won the slot)
     *   - never overlapping slot rows, never partial state.
     */
    public function test_s3a_extend_versus_create_race_produces_exactly_one_winner(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                // seedAdjacentBookings creates the court itself.
            });
            $context = $this->seedAdjacentBookings(withNeighbour: false);
            $preEnd = $context['aBooking']->end_at->toIso8601String();
            $preTotal = (int) $context['aBooking']->total_centavos;

            $extendPlan = [
                'action' => 'extend',
                'booking_id' => (int) $context['aBooking']->id,
                'minutes' => 30,
                'actor_id' => (int) $context['playerA']->id,
                'override_max' => false,
            ];

            $createPlan = [
                'action' => 'createBooking',
                'actor_id' => (int) $context['playerB']->id,
                'params' => [
                    'customer_name' => $context['playerB']->name,
                    'customer_phone' => $context['playerB']->phone,
                    'court_id' => (int) $context['court']->id,
                    'start_at' => '2026-01-12 05:00:00',
                    'duration_minutes' => 30,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers([$extendPlan, $createPlan]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(1, $succeeded, 'Exactly one of {extend, createBooking} may win the 05:00 slot.'."\n".$this->workerSummary($workers));
            $this->assertCount(1, $failed);

            $fresh = $context['aBooking']->fresh();
            $this->assertNotNull($fresh);

            $bSucceeded = $succeeded[0]['action'] === 'createBooking';
            $bBookingRows = Booking::query()->where('user_id', $context['playerB']->id)->count();

            if ($bSucceeded) {
                $this->assertSame(1, $bBookingRows, "B's createBooking won, so B's booking must exist.");
                $this->assertSame($preEnd, $fresh->end_at->toIso8601String(), "B won the slot, so A's end_at must remain 05:00.");
                $this->assertSame($preTotal, (int) $fresh->total_centavos, "B won the slot, so A's total must be unchanged.");
                $this->assertSame(2, $fresh->slots()->count());
                $this->assertSame(SlotConflictException::class, $failed[0]['exception_class']);
                $this->assertSame('extend', $failed[0]['action']);
                $this->assertSame(0, $this->auditCount('booking.extended'));
            } else {
                $this->assertSame('extend', $succeeded[0]['action'], 'The winner must be the extend.');
                $this->assertSame(0, $bBookingRows, "Extend won the slot, so B's createBooking must have failed.");
                $this->assertSame('2026-01-12T05:30:00+00:00', $fresh->end_at->toIso8601String(), "Extend won, so A's end_at must be 05:30.");
                $this->assertGreaterThan($preTotal, (int) $fresh->total_centavos, 'Extend winner must add the 30-minute quote.');
                $this->assertSame(3, $fresh->slots()->count(), 'Extend winner must hold 3 slots.');
                $this->assertSame(SlotConflictException::class, $failed[0]['exception_class']);
                $this->assertSame('createBooking', $failed[0]['action']);
                $this->assertSame(1, $this->auditCount('booking.extended'));
            }

            $this->assertSame($bSucceeded ? 2 : 1, Booking::query()->count(), 'Booking rows: A\'s setup booking plus B\'s booking iff B won the slot.');
            $this->assertNoDuplicateSlotRows('S3a variant 2: overlapping slot rows.');
            $this->assertNoOrphanBookings('S3a variant 2: orphan bookings.');
        });
    }

    /**
     * S3b (GAP 3B): extension_allowed=false. A player extend must be rejected
     * with the friendly BookingRuleException. Recorded actual behavior for the
     * staff path: the service signature has an $overrideMax escape hatch, but
     * the only production caller (FrontDesk Calendar) never passes it, so a
     * staff actor without the override is blocked by the same setting; with
     * overrideMax=true the service proceeds into a free window.
     */
    public function test_s3b_extension_disabled_blocks_player_and_unoverridden_staff(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Setting::query()->updateOrCreate(['key' => 'extension_allowed'], ['value' => 'false']);
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();
            $player = User::factory()->player()->create(['phone' => '+639177777771', 'name' => 'Ext Racer']);
            $staff = User::factory()->staff()->create(['phone' => '+639177777772', 'name' => 'Front Desk']);

            $service = app(BookingService::class);
            $booking = $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => $player->phone,
                'court_id' => (int) $court->id,
                'start_at' => CarbonImmutable::parse('2026-01-12 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
            ], $player);

            $preEnd = $booking->end_at->toIso8601String();
            $preTotal = (int) $booking->total_centavos;

            try {
                $service->extend($booking, 30, $player);
                $this->fail('Expected BookingRuleException when extension_allowed=false (player path).');
            } catch (BookingRuleException $e) {
                $this->assertStringContainsStringIgnoringCase(
                    'extensions are currently disabled',
                    $e->getMessage(),
                    'Player rejection must use the friendly extension-disabled message.'
                );
            }

            try {
                // Mirrors the real production caller (app/Livewire/FrontDesk/Calendar.php:232),
                // which never passes $overrideMax.
                $service->extend($booking, 30, $staff);
                $this->fail('Expected BookingRuleException when extension_allowed=false (staff path without override).');
            } catch (BookingRuleException $e) {
                $this->assertStringContainsStringIgnoringCase('extensions are currently disabled', $e->getMessage());
            }

            $fresh = $booking->fresh();
            $this->assertNotNull($fresh);
            $this->assertSame($preEnd, $fresh->end_at->toIso8601String(), 'end_at unchanged after blocked extends.');
            $this->assertSame($preTotal, (int) $fresh->total_centavos, 'total_centavos unchanged after blocked extends.');
            $this->assertSame(2, $fresh->slots()->count());
            $this->assertSame(0, $this->auditCount('booking.extended'));

            // Recorded actual behavior: the service-level $overrideMax=true path
            // bypasses the setting and extends into the free 03:00-03:30 window.
            $extended = $service->extend($booking, 30, $staff, true);
            $this->assertSame('2026-01-12T03:30:00+00:00', $extended->end_at->toIso8601String());
            $this->assertSame(3, $extended->slots()->count());
            $this->assertGreaterThan($preTotal, (int) $extended->total_centavos);
            $this->assertSame(1, $this->auditCount('booking.extended'));
        }, times: 1);
    }

    /**
     * S3c (GAP 3A stale-read): a Confirmed booking is raced by cancel() and
     * extend(+30) at the same epoch. The booking row lock serializes them, so
     * the terminal state must be consistent:
     *   - status == Cancelled, slots == 0 in EVERY outcome;
     *   - total_centavos unchanged (extend lost / ran after cancel released
     *     slots) XOR total + 30-minute quote (extend committed before cancel);
     *   - audit trail matches: booking.extended exists iff total changed;
     *   - exactly one booking.cancelled audit row; no partial state.
     */
    public function test_s3c_cancel_versus_extend_race_reaches_consistent_terminal_state(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();
            $staff = User::factory()->staff()->create(['phone' => '+639178888881', 'name' => 'Desk Clerk']);

            $service = app(BookingService::class);
            $booking = $service->createBooking([
                'customer_name' => 'Confirmed Racer',
                'customer_phone' => '+639178888882',
                'court_id' => (int) $court->id,
                'start_at' => CarbonImmutable::parse('2026-01-12 04:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Staff,
            ], $staff);

            $this->assertSame(BookingStatus::Confirmed, $booking->status);
            $preTotal = (int) $booking->total_centavos;

            $cancelPlan = [
                'action' => 'cancel',
                'booking_id' => (int) $booking->id,
                'actor_id' => (int) $staff->id,
                'reason' => 'Raced cancellation',
            ];

            $extendPlan = [
                'action' => 'extend',
                'booking_id' => (int) $booking->id,
                'minutes' => 30,
                'actor_id' => (int) $staff->id,
                'override_max' => false,
            ];

            $workers = $this->spawnWorkers([$cancelPlan, $extendPlan]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $fresh = $booking->fresh();
            $this->assertNotNull($fresh);
            $finalTotal = (int) $fresh->total_centavos;

            // Hard invariants regardless of which worker won the row lock.
            $this->assertSame(
                BookingStatus::Cancelled,
                $fresh->status,
                'Terminal status must be Cancelled.'."\n".$this->workerSummary($workers)
            );
            $this->assertSame(0, $fresh->slots()->count(), 'Cancelled booking must hold zero slots.');
            $this->assertSame(0, BookingSlot::query()->count(), 'No slot rows may survive the race.');
            $this->assertSame(1, Booking::query()->count(), 'No extra booking rows may be created.');
            $this->assertSame(1, $this->auditCount('booking.cancelled'), 'Exactly one booking.cancelled audit row.');

            $extendApplied = $finalTotal !== $preTotal;

            // Consistency: extend committed before cancel  <=>  total grew.
            $extendSucceeded = collect($succeeded)->contains(fn (array $w): bool => $w['action'] === 'extend');
            $this->assertSame(
                $extendApplied,
                $extendSucceeded,
                'total_centavos growth must exactly mirror a committed extend.'
            );
            $this->assertSame(
                (int) $extendApplied,
                $this->auditCount('booking.extended'),
                'booking.extended audit row must exist iff the extend committed.'
            );

            if ($extendSucceeded) {
                // Extend won the row lock, cancel ran after it: recorded outcome
                // (both effects applied in a serialized, non-overlapping order).
                $this->assertSame($preTotal + 15000, $finalTotal, 'Extended total must be pre + 30-minute quote (15000).');
                $extendResult = collect($succeeded)->first(fn (array $w): bool => $w['action'] === 'extend');
                $this->assertSame('2026-01-12T05:30:00+00:00', $extendResult['booking']['end_at']);
                $this->assertSame(3, $extendResult['booking']['slots_count']);
            } else {
                // Cancel won the row lock; extend must have thrown the stale-read rule.
                $this->assertSame($preTotal, $finalTotal, 'Cancelled booking total must be unchanged when extend lost.');
                $extendFailure = collect($failed)->first(fn (array $w): bool => $w['action'] === 'extend');
                $this->assertNotNull($extendFailure, 'The extend worker must be the failure.');
                $this->assertSame(
                    BookingRuleException::class,
                    $extendFailure['exception_class'],
                    'Stale extend against a cancelled booking must throw BookingRuleException.'
                );
                $this->assertStringContainsStringIgnoringCase(
                    'does not hold slots',
                    (string) $extendFailure['exception_message']
                );
            }
        });
    }

    /**
     * Shared fixture: court, playerA's 04:00-05:00 online hold, and optionally
     * playerB's adjacent 05:00-05:30 hold. min_booking_minutes is lowered to 30
     * because the scenario's adjacent hold is 30 minutes long.
     *
     * @return array{court: Court, playerA: User, playerB: User, aBooking: Booking, bBooking: ?Booking}
     */
    private function seedAdjacentBookings(bool $withNeighbour): array
    {
        Setting::query()->updateOrCreate(['key' => 'min_booking_minutes'], ['value' => '30']);

        $court = Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
        $playerA = User::factory()->player()->create(['phone' => '+639179999991', 'name' => 'Extender A']);
        $playerB = User::factory()->player()->create(['phone' => '+639179999992', 'name' => 'Neighbour B']);

        $service = app(BookingService::class);

        $aBooking = $service->createBooking([
            'customer_name' => $playerA->name,
            'customer_phone' => $playerA->phone,
            'court_id' => (int) $court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerA);

        $bBooking = null;

        if ($withNeighbour) {
            $bBooking = $service->createBooking([
                'customer_name' => $playerB->name,
                'customer_phone' => $playerB->phone,
                'court_id' => (int) $court->id,
                'start_at' => CarbonImmutable::parse('2026-01-12 05:00:00', 'UTC'),
                'duration_minutes' => 30,
                'source' => BookingSource::Online,
            ], $playerB);
        }

        return [
            'court' => $court,
            'playerA' => $playerA,
            'playerB' => $playerB,
            'aBooking' => $aBooking,
            'bBooking' => $bBooking,
        ];
    }
}
