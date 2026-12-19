<?php

namespace Tests\Concurrency\CustomerB;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

use function PHPUnit\Framework\assertCount;
use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertTrue;

/**
 * R1 + R2: high-contention hold collisions under real multi-process load.
 */
#[Group('customer-b-qa')]
class ContentionRaceTest extends TestCase
{
    use RaceHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        Harness::boot();
    }

    private function baseSettings(int $maxActive = 3): array
    {
        return [
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => (string) $maxActive,
            'max_advance_days' => '7',
            'payment_hold_minutes' => '30',
            'default_price_per_hour_centavos' => '30000',
            'buffer_minutes' => '0',
        ];
    }

    /**
     * R1 — 2 active courts, 8 parallel Online holds (8 distinct users), same
     * start/duration, auto-assign (no court_id). Exactly 2 must win (one per
     * court), the other 6 must fail with a friendly SlotConflictException.
     */
    public function test_r1_eight_parallel_holds_on_two_courts_produce_exactly_two_wins(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->baseSettings(), 2);
            $players = [];

            for ($i = 0; $i < 8; $i++) {
                $players[] = User::factory()->player()->create([
                    'name' => 'Racer '.chr(65 + $i),
                ]);
            }

            $plans = [];
            foreach ($players as $index => $player) {
                $plans[] = [
                    'action' => 'createBooking',
                    'actor_id' => $player->id,
                    'data' => [
                        'customer_name' => $player->name,
                        'customer_phone' => $player->phone,
                        'court_id' => null,
                        'court_preference' => null,
                        'start_at' => '2026-01-12 02:00:00',
                        'duration_minutes' => 60,
                        'source' => BookingSource::Online->value,
                    ],
                ];
            }

            return [
                'plans' => $plans,
                'context' => [
                    'court_ids' => array_map(fn ($c) => $c->id, $courts),
                    'player_ids' => array_map(fn ($p) => $p->id, $players),
                ],
            ];
        });

        $results = $run['results'];
        $context = $run['context'];
        $iterations = $run['iterations'];

        $this->assertBarrierAlignment($results);

        $winners = array_values(array_filter($results, fn (array $r): bool => $r['ok'] === true));
        $losers = array_values(array_filter($results, fn (array $r): bool => $r['ok'] !== true));

        // Exactly 2 succeed — one per court, with distinct court ids.
        assertCount(2, $winners, 'Expected exactly 2 successful holds out of 8 parallel racers. Results: '.json_encode($results));
        assertCount(6, $losers, 'Expected exactly 6 losing holds out of 8 parallel racers. Results: '.json_encode($results));

        $winnerCourtIds = array_map(fn (array $r): int => (int) $r['booking']['court_id'], $winners);
        assertCount(2, array_unique($winnerCourtIds), 'Winners must occupy distinct courts. Got: '.json_encode($winnerCourtIds));
        assertTrue(
            count(array_intersect($winnerCourtIds, $context['court_ids'])) === 2,
            'Winner court ids must be among the seeded active courts.'
        );

        // Every loser is a friendly SlotConflictException — never raw SQL.
        foreach ($losers as $loser) {
            assertSame(
                SlotConflictException::class,
                $loser['exception_class'],
                "Loser worker {$loser['worker']} threw {$loser['exception_class']}: {$loser['exception_message']}"
            );
            assertSame('Requested court slots are already occupied', $loser['exception_message']);
            assertTrue(
                ! str_contains((string) $loser['exception_message'], 'SQLSTATE')
                && ! str_contains((string) $loser['exception_message'], 'Integrity constraint'),
                'Conflict message must be friendly, not raw SQL: '.$loser['exception_message']
            );
        }

        // DB row-count invariants.
        assertSame(2, (int) DB::table('bookings')->count(), 'bookings must contain exactly the 2 winning holds.');
        assertSame(4, (int) DB::table('booking_slots')->count(), 'Two 60-minute holds = 4 slot rows.');

        $dupes = DB::table('booking_slots')
            ->selectRaw('court_id, slot_start, COUNT(*) as c')
            ->groupBy('court_id', 'slot_start')
            ->havingRaw('COUNT(*) > 1')
            ->count();
        assertSame(0, (int) $dupes, 'Zero duplicate (court_id, slot_start) rows allowed.');

        $orphans = DB::table('bookings')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('booking_slots')
                ->whereColumn('booking_slots.booking_id', 'bookings.id'))
            ->count();
        assertSame(0, (int) $orphans, 'Zero orphan bookings (bookings without slots) allowed.');

        // Statuses + hold windows of winners.
        foreach ($winners as $winner) {
            assertSame(BookingStatus::PendingPayment->value, $winner['booking']['status']);
            assertSame(2, $winner['booking']['slots_count']);
            assertSame(30000, $winner['booking']['total_centavos'], '60 minutes at 30000 centavos/hour = 30000 centavos.');
        }

        // Mailables: exactly one bookingCreated per winner.
        $mailCount = 0;
        foreach ($results as $result) {
            foreach ($result['mail'] as $entry) {
                if ($entry['type'] === BookingNotificationMail::class) {
                    $mailCount += (int) $entry['count'];
                }
            }
        }
        assertSame(2, $mailCount, 'Exactly one queued BookingNotificationMail per successful hold (afterCommit).');

        fwrite(STDERR, sprintf(
            "[R1] iterations=%d winners=%d losers=%d max_barrier_delta=%.1fms\n",
            $iterations, count($winners), count($losers), $this->lastBarrierDeltaMs($results)
        ));
    }

    /**
     * R2 — per-user cap under a 3-way race: cap=2, user already has 1 active
     * PendingPayment hold; 3 parallel holds on distinct free slots. Exactly 1
     * must succeed; losers report the friendly "unpaid court holds" rule.
     */
    public function test_r2_per_user_cap_is_enforced_under_three_way_race(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->baseSettings(maxActive: 2), 1);
            $user = User::factory()->player()->create(['name' => 'Cap Racer']);

            // Pre-seeded active hold: 1 of the 2 allowed PendingPayment holds.
            Booking::factory()
                ->pendingPayment()
                ->online()
                ->create([
                    'user_id' => $user->id,
                    'court_id' => $courts[0]->id,
                    'customer_name' => $user->name,
                    'customer_phone' => $user->phone,
                    'start_at' => '2026-01-12 02:00:00',
                    'end_at' => '2026-01-12 03:00:00',
                    'hold_expires_at' => '2026-01-12 00:30:00',
                    'total_centavos' => 60000,
                ]);

            $plans = [];
            foreach (['04:00:00', '06:00:00', '08:00:00'] as $slotStart) {
                $plans[] = [
                    'action' => 'createBooking',
                    'actor_id' => $user->id,
                    'data' => [
                        'customer_name' => $user->name,
                        'customer_phone' => $user->phone,
                        'court_id' => $courts[0]->id,
                        'start_at' => '2026-01-12 '.$slotStart,
                        'duration_minutes' => 60,
                        'source' => BookingSource::Online->value,
                    ],
                ];
            }

            return [
                'plans' => $plans,
                'context' => ['user_id' => $user->id, 'court_id' => $courts[0]->id],
            ];
        });

        $results = $run['results'];
        $context = $run['context'];
        $iterations = $run['iterations'];

        $this->assertBarrierAlignment($results);

        $winners = array_values(array_filter($results, fn (array $r): bool => $r['ok'] === true));
        $losers = array_values(array_filter($results, fn (array $r): bool => $r['ok'] !== true));

        assertCount(1, $winners, 'Exactly 1 of 3 parallel holds must pass the cap. Results: '.json_encode($results));
        assertCount(2, $losers, 'Exactly 2 of 3 parallel holds must lose the cap race.');

        foreach ($losers as $loser) {
            assertSame(
                BookingRuleException::class,
                $loser['exception_class'],
                "Loser worker {$loser['worker']} threw {$loser['exception_class']}: {$loser['exception_message']}"
            );
            assertTrue(
                str_contains((string) $loser['exception_message'], 'unpaid court holds'),
                'Cap rejection must be the friendly unpaid-holds message: '.$loser['exception_message']
            );
        }

        // Final PendingPayment count for the user is exactly 2 (1 seeded + 1 new).
        $pending = Booking::query()
            ->where('user_id', $context['user_id'])
            ->where('status', BookingStatus::PendingPayment)
            ->count();
        assertSame(2, $pending, 'User must end with exactly 2 PendingPayment holds.');

        assertSame(2, (int) DB::table('booking_slots')->count(), 'Seeded hold has no slot rows; the 1 winner books 2 half-hour slots.');

        // No double awarding: distinct start slots.
        $distinctSlots = DB::table('booking_slots')
            ->where('court_id', $context['court_id'])
            ->distinct()
            ->count('slot_start');
        assertSame(2, (int) $distinctSlots, 'Slots must be distinct (no duplicate (court_id, slot_start)).');

        // Only one of the two new holds materialized as PendingPayment with a future hold window.
        $activeHolds = Booking::query()
            ->where('user_id', $context['user_id'])
            ->where('status', BookingStatus::PendingPayment)
            ->where('hold_expires_at', '>', '2026-01-12 00:00:00')
            ->count();
        assertSame(2, $activeHolds, 'Active (non-expired) PendingPayment holds for user must be exactly 2.');

        fwrite(STDERR, sprintf(
            "[R2] iterations=%d winners=%d losers=%d max_barrier_delta=%.1fms\n",
            $iterations, count($winners), count($losers), $this->lastBarrierDeltaMs($results)
        ));
    }

    /**
     * Latest max t_start delta of the last run (diagnostic output only).
     *
     * @param  list<array<string,mixed>>  $results
     */
    private function lastBarrierDeltaMs(array $results): float
    {
        $starts = array_map(fn (array $r): float => (float) $r['t_start'], $results);
        $max = 0.0;
        for ($i = 0; $i < count($starts); $i++) {
            for ($j = $i + 1; $j < count($starts); $j++) {
                $max = max($max, abs($starts[$i] - $starts[$j]) * 1000.0);
            }
        }

        return $max;
    }
}
