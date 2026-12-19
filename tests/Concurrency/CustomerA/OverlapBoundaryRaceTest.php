<?php

namespace Tests\Concurrency\CustomerA;

use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Tests\Concurrency\CustomerA\QaRaceTestCase as BaseCase;

/**
 * Post-UI-update regression race: overlapping (not identical) holds and a
 * mid-booking extension that crosses the AFTERNOON → EVENING period
 * boundary (Manila hour < 17 = afternoon, >= 17 = evening).
 */
class OverlapBoundaryRaceTest extends BaseCase
{
    /** 2026-01-12 08:30 UTC = 4:30 PM Manila. */
    private const START_430 = '2026-01-12 08:30:00';

    /** 2026-01-12 09:00 UTC = 5:00 PM Manila (hour 17 → EVENING period). */
    private const START_500 = '2026-01-12 09:00:00';

    private Court $court;

    protected function seedCourt(): void
    {
        $this->court = Court::query()->create([
            'name' => 'Court Overlap',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_o1_overlapping_holds_430_530_vs_500_600_exactly_one_wins(): void
    {
        $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                $this->seedCourt();
            });

            $playerA = User::factory()->player()->create(['name' => 'Ada Overlap']);
            $playerB = User::factory()->player()->create(['name' => 'Ben Overlap']);

            // A holds 4:30–5:30 PM; B holds 5:00–6:00 PM — a 30-minute overlap,
            // with B's start in the EVENING bucket and A's in AFTERNOON.
            $workers = $this->spawnWorkers([
                [
                    'action' => 'createBooking',
                    'params' => [
                        'customer_name' => 'Ada Overlap',
                        'customer_phone' => '09171110001',
                        'court_id' => $this->court->id,
                        'start_at' => self::START_430,
                        'duration_minutes' => 60,
                        'source' => 'online',
                    ],
                    'actor_id' => $playerA->id,
                ],
                [
                    'action' => 'createBooking',
                    'params' => [
                        'customer_name' => 'Ben Overlap',
                        'customer_phone' => '09171110002',
                        'court_id' => $this->court->id,
                        'start_at' => self::START_500,
                        'duration_minutes' => 60,
                        'source' => 'online',
                    ],
                    'actor_id' => $playerB->id,
                ],
            ]);

            $this->assertBarrierWithin100ms($workers);
            $this->assertNoWorkerDeadlocks($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(1, $succeeded, $this->workerSummary($workers));
            $this->assertCount(1, $failed, $this->workerSummary($workers));
            $this->assertSame(
                SlotConflictException::class,
                $failed[0]['exception_class'] ?? null,
                $this->workerSummary($workers)
            );
            $this->assertFriendlyExceptionMessage(
                (string) ($failed[0]['exception_message'] ?? ''),
                'O1 overlap loser'
            );

            $this->assertSame(1, Booking::query()->count());
            $this->assertSame(2, BookingSlot::query()->count());
            $this->assertNoDuplicateSlotRows('O1: overlapping race produced duplicate slot rows.');
            $this->assertNoOrphanBookings('O1: overlapping race produced orphan bookings.');
        }, 3);
    }

    public function test_o2_extend_30_across_afternoon_evening_boundary_is_consistent_under_race(): void
    {
        // Deterministic control first: a clean extend(30) from 4:30–5:30 PM
        // must add the 5:30 PM slot (hour 17 → evening bucket) and land at 6:00 PM.
        $this->resetScenario(function (): void {
            $this->seedCourt();
        });

        $staff = User::factory()->staff()->create();
        $player = User::factory()->player()->create();

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Boundary Ada',
            'customer_phone' => '09171110003',
            'court_id' => $this->court->id,
            'start_at' => self::START_430,
            'duration_minutes' => 60,
            'source' => 'online',
        ], $player);

        $extended = app(BookingService::class)->extend($booking, 30, $staff);

        $this->assertSame('2026-01-12T10:00:00+00:00', $extended->end_at->toIso8601String());
        $this->assertSame(3, $extended->slots()->count());
        $this->assertNotNull(
            BookingSlot::query()
                ->where('court_id', $this->court->id)
                ->where('slot_start', CarbonImmutable::parse('2026-01-12 09:30:00', 'UTC'))
                ->first(),
            'Cross-boundary extension must reserve the 5:30 PM (evening) slot.'
        );

        // Now the race: A's extend(30) vs B creating 5:30–6:30 PM on the same court.
        $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                $this->seedCourt();
            });

            $playerA = User::factory()->player()->create();
            $playerB = User::factory()->player()->create();

            $base = app(BookingService::class)->createBooking([
                'customer_name' => 'Ada Racer',
                'customer_phone' => '09171110004',
                'court_id' => $this->court->id,
                'start_at' => self::START_430,
                'duration_minutes' => 60,
                'source' => 'online',
            ], $playerA);

            $workers = $this->spawnWorkers([
                [
                    'action' => 'extend',
                    'booking_id' => $base->id,
                    'minutes' => 30,
                    'actor_id' => $playerA->id,
                ],
                [
                    'action' => 'createBooking',
                    'params' => [
                        'customer_name' => 'Ben Racer',
                        'customer_phone' => '09171110005',
                        'court_id' => $this->court->id,
                        'start_at' => '2026-01-12 09:30:00', // 5:30 PM — the contested evening slot
                        'duration_minutes' => 60,
                        'source' => 'online',
                    ],
                    'actor_id' => $playerB->id,
                ],
            ]);

            $this->assertBarrierWithin100ms($workers);
            $this->assertNoWorkerDeadlocks($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $extendResult = null;
            $createResult = null;

            foreach ($workers as $worker) {
                if (($worker['plan']['action'] ?? '') === 'extend') {
                    $extendResult = $worker;
                } else {
                    $createResult = $worker;
                }
            }

            $this->assertNotNull($extendResult);
            $this->assertNotNull($createResult);

            $freshBase = $base->fresh();
            $this->assertNotNull($freshBase);

            if (($extendResult['ok'] ?? false) === true) {
                // Extend won the boundary slot: B must have lost cleanly.
                $this->assertFalse($createResult['ok'] ?? true, $this->workerSummary($workers));
                $this->assertSame('2026-01-12T10:00:00+00:00', $freshBase->end_at->toIso8601String());
                $this->assertSame(1, Booking::query()->count());
                $this->assertSame(3, $freshBase->slots()->count());
            } else {
                // B won the 5:30 PM slot: extend must have failed without mutating A.
                $this->assertTrue($createResult['ok'] ?? false, $this->workerSummary($workers));
                $this->assertContains(
                    $extendResult['exception_class'] ?? '',
                    [SlotConflictException::class, BookingRuleException::class],
                    $this->workerSummary($workers)
                );
                $this->assertFriendlyExceptionMessage(
                    (string) ($extendResult['exception_message'] ?? ''),
                    'O2 boundary extend loser'
                );
                $this->assertSame('2026-01-12T09:30:00+00:00', $freshBase->end_at->toIso8601String());
                $this->assertSame(2, Booking::query()->count());
                $this->assertSame(2, $freshBase->slots()->count());
            }

            // Invariants hold in both branches: no overlaps, no dupes, no orphans.
            $overlaps = Booking::query()
                ->from('bookings as b1')
                ->join('bookings as b2', function ($join): void {
                    $join
                        ->on('b1.court_id', '=', 'b2.court_id')
                        ->on('b1.id', '<', 'b2.id');
                })
                ->whereColumn('b1.start_at', '<', 'b2.end_at')
                ->whereColumn('b2.start_at', '<', 'b1.end_at')
                ->count();

            $this->assertSame(0, $overlaps, 'O2: overlapping committed bookings found.');
            $this->assertNoDuplicateSlotRows('O2: boundary race produced duplicate slot rows.');
            $this->assertNoOrphanBookings('O2: boundary race produced orphan bookings.');
        }, 3);
    }
}
