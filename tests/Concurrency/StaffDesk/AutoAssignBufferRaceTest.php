<?php

namespace Tests\Concurrency\StaffDesk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\SlotConflictException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\BookingService;
use Carbon\CarbonImmutable;

class AutoAssignBufferRaceTest extends ConcurrencyBaseTest
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->warmupWorker();
    }

    /**
     * L6 (GAP 2A): 7 parallel Staff auto-assign holds must land on 7 distinct
     * courts — proving the take(5) retry cap was removed — and the 8th hold
     * must surface SlotConflictException('No available courts...').
     */
    public function test_l6_auto_assign_exhausts_all_seven_courts_parallel(): void
    {
        $this->runRace('L6_auto_assign_exhaustion', function (): void {
            $start = CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC');

            $plans = [];

            foreach (range(1, 7) as $i) {
                $plans[] = [
                    'action' => 'createBooking',
                    'actor_id' => $this->staff->id,
                    'worker' => 'W'.$i,
                    'data' => [
                        'customer_name' => 'Auto Player '.$i,
                        'customer_phone' => '09171111'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                        'start_at' => $start->format('Y-m-d H:i:s'),
                        'duration_minutes' => 60,
                        'source' => BookingSource::Staff->value,
                    ],
                ];
            }

            $results = $this->spawnWorkers($plans);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $failures = array_values(array_filter($results, fn (array $r): bool => ! (bool) $r['ok']));

            $this->assertCount(
                0,
                $failures,
                'All 7 parallel auto-assign holds must succeed on distinct courts (take(5) cap removed). Failures: '.json_encode($failures)
            );

            $this->assertSame(7, Booking::query()->count(), 'bookings count must be exactly 7.');
            $this->assertSame(14, BookingSlot::query()->count(), '7 bookings x 2 slots = 14 rows.');

            $duplicateSlotPairs = BookingSlot::query()
                ->selectRaw('court_id, slot_start, COUNT(*) as aggregate')
                ->groupBy('court_id', 'slot_start')
                ->havingRaw('COUNT(*) > 1')
                ->count();

            $this->assertSame(0, $duplicateSlotPairs, 'Zero duplicate booking_slots rows allowed.');

            $distinctCourts = BookingSlot::query()->distinct()->pluck('court_id')->unique()->count();
            $this->assertSame(7, $distinctCourts, 'The 7 winners must occupy 7 distinct courts.');

            // 8th auto-assign hold must fail with a clean domain exception.
            try {
                app(BookingService::class)->createBooking([
                    'customer_name' => 'Eighth Player',
                    'customer_phone' => '09172222001',
                    'start_at' => $start,
                    'duration_minutes' => 60,
                    'source' => BookingSource::Staff,
                ], $this->staff);

                $this->fail('Expected the 8th auto-assign hold to throw SlotConflictException.');
            } catch (SlotConflictException $e) {
                $this->assertStringContainsString(
                    'No available courts for the requested time',
                    $e->getMessage(),
                    '8th hold must surface the exhaustion message.'
                );
            }

            $this->assertSame(7, Booking::query()->count(), 'The failed 8th hold must leave bookings at 7.');
        });
    }

    /**
     * L7 (GAP 2C): two parallel staff holds on the same court immediately
     * after a confirmed booking (buffer_minutes=2) must BOTH be rejected by
     * the cleanup-buffer check under the serialized court row lock.
     */
    public function test_l7_parallel_adjacent_holds_blocked_by_cleanup_buffer(): void
    {
        $this->settingOverrides = ['buffer_minutes' => '2'];

        $this->runRace('L7_buffer_lock_race', function (): void {
            $confirmed = Booking::factory()->create([
                'status' => BookingStatus::Confirmed,
                'source' => BookingSource::Staff,
                'court_id' => $this->courtC->id,
                'start_at' => '2026-01-13 02:00:00',
                'end_at' => '2026-01-13 03:00:00',
            ]);

            foreach (['2026-01-13 02:00:00', '2026-01-13 02:30:00'] as $slotStart) {
                BookingSlot::query()->create([
                    'booking_id' => $confirmed->id,
                    'court_id' => $this->courtC->id,
                    'slot_start' => $slotStart,
                ]);
            }

            $results = $this->spawnWorkers([
                [
                    'action' => 'createBooking',
                    'actor_id' => $this->staff->id,
                    'worker' => 'W1',
                    'data' => [
                        'customer_name' => 'Buffer Racer One',
                        'customer_phone' => '09173333001',
                        'court_id' => $this->courtC->id,
                        'start_at' => '2026-01-13 03:00:00',
                        'duration_minutes' => 60,
                        'source' => BookingSource::Staff->value,
                    ],
                ],
                [
                    'action' => 'createBooking',
                    'actor_id' => $this->staff->id,
                    'worker' => 'W2',
                    'data' => [
                        'customer_name' => 'Buffer Racer Two',
                        'customer_phone' => '09173333002',
                        'court_id' => $this->courtC->id,
                        'start_at' => '2026-01-13 03:00:00',
                        'duration_minutes' => 60,
                        'source' => BookingSource::Staff->value,
                    ],
                ],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            foreach ($results as $result) {
                $this->assertFalse((bool) $result['ok'], 'Both adjacent holds must fail under buffer_minutes=2. Result: '.json_encode($result));
                $this->assertSame(
                    SlotConflictException::class,
                    $result['exception_class'],
                    'Buffer loser must throw SlotConflictException. Result: '.json_encode($result)
                );
                $this->assertStringContainsString(
                    'cleanup buffer',
                    (string) $result['exception_message'],
                    'Buffer failure must mention the cleanup buffer. Result: '.json_encode($result)
                );
            }

            // DB truth: bookings/slots unchanged.
            $this->assertSame(1, Booking::query()->count(), 'Only the seeded confirmed booking may exist.');
            $this->assertSame(2, BookingSlot::query()->count(), 'Only the 2 seeded slots may exist.');

            // Replicate the buffer-overlap condition for the attempted 03:00 holds:
            // exactly 1 row (the seed) — no failed hold leaked through.
            $newStart = CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC');
            $newEnd = CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC');
            $bufferMinutes = 2;

            $overlapRows = Booking::query()
                ->where('court_id', $this->courtC->id)
                ->whereIn('status', ['pending_payment', 'pending_verification', 'confirmed', 'checked_in'])
                ->where('start_at', '<', $newEnd->copy()->addMinutes($bufferMinutes))
                ->where('end_at', '>', $newStart->copy()->subMinutes($bufferMinutes))
                ->count();

            $this->assertSame(
                1,
                $overlapRows,
                'Buffer-overlap verification: only the original confirmed booking may match.'
            );
        });
    }

    /**
     * L7 positive control: with buffer_minutes=0 the adjacent 03:00 hold succeeds.
     */
    public function test_l7_positive_control_zero_buffer_allows_adjacent_hold(): void
    {
        $confirmed = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Staff,
            'court_id' => $this->courtC->id,
            'start_at' => '2026-01-13 02:00:00',
            'end_at' => '2026-01-13 03:00:00',
        ]);

        foreach (['2026-01-13 02:00:00', '2026-01-13 02:30:00'] as $slotStart) {
            BookingSlot::query()->create([
                'booking_id' => $confirmed->id,
                'court_id' => $this->courtC->id,
                'slot_start' => $slotStart,
            ]);
        }

        $adjacent = app(BookingService::class)->createBooking([
            'customer_name' => 'Adjacent Control',
            'customer_phone' => '09174444001',
            'court_id' => $this->courtC->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $this->staff);

        $this->assertSame(BookingStatus::Confirmed, $adjacent->status);
        $this->assertSame('2026-01-13T04:00:00+00:00', $adjacent->end_at->toIso8601String());
        $this->assertSame(2, $adjacent->slots()->count(), 'Adjacent hold must reserve its 2 own slots.');
        $this->assertSame(4, BookingSlot::query()->count(), 'Seed 2 + new 2 slots.');
    }

    /**
     * L8 (GAP 1C): two parallel Online holds on the same court/slot — exactly
     * one commits; the loser surfaces SlotConflictException (never a raw
     * QueryException), and no orphan rows survive in either direction.
     */
    public function test_l8_parallel_same_slot_online_holds_leave_no_orphans(): void
    {
        $this->runRace('L8_same_slot_orphan_check', function (): void {
            $plan = fn (string $worker, string $phone): array => [
                'action' => 'createBooking',
                'actor_id' => $this->player->id,
                'worker' => $worker,
                'data' => [
                    'customer_name' => 'Orphan Racer '.$worker,
                    'customer_phone' => $phone,
                    'court_id' => $this->courtA->id,
                    'start_at' => '2026-01-13 02:00:00',
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                    'user_id' => $this->player->id,
                ],
            ];

            $results = $this->spawnWorkers([$plan('W1', '09175555001'), $plan('W2', '09175555002')]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $winners = array_values(array_filter($results, fn (array $r): bool => (bool) $r['ok']));
            $losers = array_values(array_filter($results, fn (array $r): bool => ! (bool) $r['ok']));

            $this->assertCount(1, $winners, 'Exactly one parallel same-slot hold may commit. Results: '.json_encode($results));
            $this->assertCount(1, $losers, 'Exactly one hold must lose. Results: '.json_encode($results));

            $loser = $losers[0];

            $this->assertSame(
                SlotConflictException::class,
                $loser['exception_class'],
                'Loser must surface SlotConflictException, never QueryException/500. Loser: '.json_encode($loser)
            );
            $this->assertStringContainsString(
                'already occupied',
                (string) $loser['exception_message'],
                'Duplicate-key loser must map to the occupied-slots message. Loser: '.json_encode($loser)
            );

            $this->assertSame(1, Booking::query()->count(), 'bookings count must be exactly 1.');
            $this->assertSame(2, BookingSlot::query()->count(), 'booking_slots count must be exactly 2.');

            $bookingsWithoutSlots = Booking::query()->whereDoesntHave('slots')->count();
            $slotsWithoutBooking = BookingSlot::query()->whereDoesntHave('booking')->count();

            $this->assertSame(0, $bookingsWithoutSlots, 'No booking row without slots.');
            $this->assertSame(0, $slotsWithoutBooking, 'No slot row without booking.');

            $this->assertSame(
                1,
                AuditLog::query()->where('action', 'booking.created')->where('subject_type', Booking::class)->count(),
                'Exactly one booking.created audit row.'
            );

            $this->assertNoOrphanSlots();
        });
    }
}
