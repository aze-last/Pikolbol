<?php

namespace Tests\Concurrency\CustomerA;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Mail\BookingNotificationMail;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * S1 scenarios: hold-creation races (GAPS 1B, 1C, 2A, 2C) proven or disproven
 * under real multi-process parallel load. Workers are separate PHP processes
 * hitting the committed rows in pikolbol_qa_a; assertions read the real DB.
 */
class HoldRaceTest extends QaRaceTestCase
{
    /**
     * S1a (GAP 1B/1C surface): two players race the SAME explicit court + slot.
     * Exactly one may win; the loser must see a friendly SlotConflictException,
     * the DB must stay consistent, and exactly one booking.created audit row
     * and one winner notification may exist.
     */
    public function test_s1a_same_slot_hold_race_produces_exactly_one_winner(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();
            $playerOne = User::factory()->player()->create(['phone' => '+639171111111', 'name' => 'Racer One']);
            $playerTwo = User::factory()->player()->create(['phone' => '+639172222222', 'name' => 'Racer Two']);

            $plan = fn (User $player): array => [
                'action' => 'createBooking',
                'actor_id' => $player->id,
                'params' => [
                    'customer_name' => $player->name,
                    'customer_phone' => $player->phone,
                    'court_id' => (int) $court->id,
                    'start_at' => '2026-01-12 02:00:00',
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers([$plan($playerOne), $plan($playerTwo)]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(1, $succeeded, 'Expected exactly ONE winner in the same-slot hold race.'."\n".$this->workerSummary($workers));
            $this->assertCount(1, $failed, 'Expected exactly ONE loser in the same-slot hold race.'."\n".$this->workerSummary($workers));

            $loser = $failed[0];
            $this->assertSame(
                SlotConflictException::class,
                $loser['exception_class'],
                'Loser must receive SlotConflictException.'."\n".$this->workerSummary($workers)
            );
            $loserMessage = (string) $loser['exception_message'];
            $this->assertFriendlyExceptionMessage($loserMessage, 'S1a loser');
            $this->assertStringContainsStringIgnoringCase('occupied', $loserMessage);

            $winnerBooking = $succeeded[0]['booking'] ?? null;
            $this->assertIsArray($winnerBooking);
            $this->assertSame('pending_payment', $winnerBooking['status']);
            $this->assertSame(2, $winnerBooking['slots_count']);

            // Committed DB state
            $this->assertSame(1, Booking::query()->count(), 'bookings count must be exactly 1.');
            $this->assertSame(2, BookingSlot::query()->count(), 'booking_slots count must be exactly 2.');
            $this->assertNoDuplicateSlotRows('S1a: duplicate (court_id, slot_start) rows.');
            $this->assertNoOrphanBookings('S1a: orphan booking without slots (loser leaked partial state).');
            $this->assertSame(
                1,
                AuditLog::query()->where('action', 'booking.created')->count(),
                'audit log must contain exactly one booking.created row.'
            );

            // Winner's mailable: exactly one booking notification, nothing for the loser.
            $this->assertContains(BookingNotificationMail::class, $succeeded[0]['mail'] ?? []);
            $this->assertSame([], array_values(array_filter($failed[0]['mail'] ?? [])), 'Loser must not receive any mailable.');
        });

        $this->addToAssertionCount(1); // iterations completed
    }

    /**
     * S1b part 1 (GAP 1B): cap=2, one pre-existing unpaid hold for user U, then
     * TWO parallel holds by the SAME user on different non-conflicting slots.
     * Exactly one may succeed; the loser must be blocked by the hold cap.
     */
    public function test_s1b_two_parallel_holds_by_same_user_respect_max_active_cap(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Setting::query()->updateOrCreate(['key' => 'max_active_bookings_per_player'], ['value' => '2']);
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();
            $player = User::factory()->player()->create(['phone' => '+639173333333', 'name' => 'Cap Racer']);

            $this->seedPendingPaymentHold($player, $court, '2026-01-12 02:00:00');

            $plan = fn (string $startAt): array => [
                'action' => 'createBooking',
                'actor_id' => (int) $player->id,
                'params' => [
                    'customer_name' => $player->name,
                    'customer_phone' => $player->phone,
                    'court_id' => (int) $court->id,
                    'start_at' => $startAt,
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers([
                $plan('2026-01-12 04:00:00'),
                $plan('2026-01-12 06:00:00'),
            ]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(1, $succeeded, 'Exactly one of two parallel same-user holds may pass the cap.'."\n".$this->workerSummary($workers));
            $this->assertCount(1, $failed, 'The other parallel hold must be blocked.'."\n".$this->workerSummary($workers));

            $loser = $failed[0];
            $this->assertSame(
                BookingRuleException::class,
                $loser['exception_class'],
                'Cap loser must receive BookingRuleException.'."\n".$this->workerSummary($workers)
            );
            $this->assertStringContainsStringIgnoringCase(
                'unpaid court holds',
                (string) $loser['exception_message'],
                'Cap rejection must use the friendly human message.'
            );

            $this->assertSame(
                2,
                Booking::query()->where('user_id', $player->id)->where('status', BookingStatus::PendingPayment)->count(),
                'Final PendingPayment count for the user must be exactly 2.'
            );
            $this->assertNoDuplicateSlotRows('S1b: duplicate slot rows.');
        });
    }

    /**
     * S1b part 2: cap=2, one pre-existing hold, THREE parallel holds by the
     * same user. Only one of the three may succeed (final cap == 2).
     */
    public function test_s1b_three_parallel_holds_by_same_user_allow_only_one_more(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Setting::query()->updateOrCreate(['key' => 'max_active_bookings_per_player'], ['value' => '2']);
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();
            $player = User::factory()->player()->create(['phone' => '+639174444444', 'name' => 'Triple Racer']);

            $this->seedPendingPaymentHold($player, $court, '2026-01-12 02:00:00');

            $plan = fn (string $startAt): array => [
                'action' => 'createBooking',
                'actor_id' => (int) $player->id,
                'params' => [
                    'customer_name' => $player->name,
                    'customer_phone' => $player->phone,
                    'court_id' => (int) $court->id,
                    'start_at' => $startAt,
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers([
                $plan('2026-01-12 04:00:00'),
                $plan('2026-01-12 06:00:00'),
                $plan('2026-01-12 08:00:00'),
            ]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(1, $succeeded, 'With cap=2 and 1 existing hold, only ONE of three parallel holds may succeed.'."\n".$this->workerSummary($workers));
            $this->assertCount(2, $failed, 'The other two parallel holds must be blocked.'."\n".$this->workerSummary($workers));

            foreach ($failed as $loser) {
                $this->assertSame(
                    BookingRuleException::class,
                    $loser['exception_class'],
                    'Cap losers must receive BookingRuleException.'."\n".$this->workerSummary($workers)
                );
                $this->assertStringContainsStringIgnoringCase(
                    'unpaid court holds',
                    (string) $loser['exception_message']
                );
            }

            $this->assertSame(
                2,
                Booking::query()->where('user_id', $player->id)->where('status', BookingStatus::PendingPayment)->count(),
                'Final PendingPayment count for the user must be exactly 2 (1 pre-existing + 1 winner).'
            );
            $this->assertNoDuplicateSlotRows('S1b: duplicate slot rows.');
        });
    }

    /**
     * S1d (GAP 2A): six active courts, no court_id (auto-assign), six parallel
     * workers on the same slot. All six must succeed on DISTINCT courts —
     * proving there is no take(5) candidate cap. Two extra sequential-batch
     * workers must then both fail with the "no available courts" conflict.
     */
    public function test_s1d_auto_assign_exhaustion_all_six_succeed_then_extras_fail(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                foreach (range(1, 6) as $i) {
                    Court::factory()
                        ->create([
                            'type' => $i % 2 === 1 ? CourtType::Indoor : CourtType::Outdoor,
                            'is_active' => true,
                            'sort_order' => $i,
                        ]);
                }
            });

            $players = [];
            foreach (range(1, 6) as $i) {
                $players[] = User::factory()->player()->create([
                    'phone' => '+63917555555'.($i - 1),
                    'name' => 'Auto Racer '.$i,
                ]);
            }

            $plan = fn (User $player): array => [
                'action' => 'createBooking',
                'actor_id' => (int) $player->id,
                'params' => [
                    'customer_name' => $player->name,
                    'customer_phone' => $player->phone,
                    'start_at' => '2026-01-12 02:00:00',
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers(array_map($plan, $players));
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(6, $succeeded, 'All six auto-assigned holds must succeed (no take(5) cap).'."\n".$this->workerSummary($workers));
            $this->assertCount(0, $failed, 'No auto-assigned hold may fail while a free court exists.'."\n".$this->workerSummary($workers));

            $distinctCourts = (int) DB::table('bookings')->distinct()->count('court_id');
            $this->assertSame(6, $distinctCourts, 'Each winner must sit on a DISTINCT court.');

            $this->assertSame(6, Booking::query()->count());
            $this->assertSame(12, BookingSlot::query()->count());
            $this->assertNoDuplicateSlotRows('S1d: duplicate (court_id, slot_start) rows.');
            $this->assertNoOrphanBookings('S1d: orphan bookings.');

            // Second batch: the venue is now full; both extras must fail cleanly.
            $extraPlayers = [
                User::factory()->player()->create(['phone' => '+639175555556', 'name' => 'Extra Racer 7']),
                User::factory()->player()->create(['phone' => '+639175555557', 'name' => 'Extra Racer 8']),
            ];

            $extras = $this->spawnWorkers(array_map($plan, $extraPlayers));
            $this->assertNoWorkerDeadlocks($extras);
            $this->assertBarrierWithin100ms($extras);

            [$extraSucceeded, $extraFailed] = $this->partitionResults($extras);

            $this->assertCount(0, $extraSucceeded, 'No extra hold may succeed once all six courts are taken.'."\n".$this->workerSummary($extras));
            $this->assertCount(2, $extraFailed);

            foreach ($extraFailed as $loser) {
                $this->assertSame(
                    SlotConflictException::class,
                    $loser['exception_class'],
                    'Exhaustion loser must receive SlotConflictException.'."\n".$this->workerSummary($extras)
                );
                $this->assertSame(
                    'No available courts for the requested time',
                    $loser['exception_message'],
                    'Exhaustion message must be the friendly no-courts message.'
                );
                $this->assertFriendlyExceptionMessage((string) $loser['exception_message'], 'S1d extras');
            }

            $this->assertSame(6, Booking::query()->count(), 'bookings count must remain 6 after the failed extras.');
            $this->assertSame(12, BookingSlot::query()->count());
        });
    }

    /**
     * S1e (GAP 2C): buffer_minutes=2 with a Confirmed booking 02:00-03:00 on
     * court C. Two parallel holds of C at exactly 03:00 (inside the buffer)
     * must BOTH fail with the cleanup-buffer conflict (zero successes) because
     * the candidate court row is locked inside the transaction before the
     * buffer overlap check. Positive control: buffer=0 lets 03:00 succeed.
     */
    public function test_s1e_cleanup_buffer_blocks_adjacent_holds_for_both_racers(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Setting::query()->updateOrCreate(['key' => 'buffer_minutes'], ['value' => '2']);
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            $court = Court::query()->sole();

            $preExisting = Booking::factory()->confirmed()->create([
                'court_id' => (int) $court->id,
                'start_at' => '2026-01-12 02:00:00',
                'end_at' => '2026-01-12 03:00:00',
                'source' => BookingSource::Staff,
                'total_centavos' => 30000,
            ]);
            BookingSlot::query()->create(['booking_id' => $preExisting->id, 'court_id' => $court->id, 'slot_start' => '2026-01-12 02:00:00']);
            BookingSlot::query()->create(['booking_id' => $preExisting->id, 'court_id' => $court->id, 'slot_start' => '2026-01-12 02:30:00']);

            $playerOne = User::factory()->player()->create(['phone' => '+639176666661', 'name' => 'Buffer Racer One']);
            $playerTwo = User::factory()->player()->create(['phone' => '+639176666662', 'name' => 'Buffer Racer Two']);

            $plan = fn (User $player): array => [
                'action' => 'createBooking',
                'actor_id' => (int) $player->id,
                'params' => [
                    'customer_name' => $player->name,
                    'customer_phone' => $player->phone,
                    'court_id' => (int) $court->id,
                    'start_at' => '2026-01-12 03:00:00',
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online->value,
                ],
            ];

            $workers = $this->spawnWorkers([$plan($playerOne), $plan($playerTwo)]);
            $this->assertNoWorkerDeadlocks($workers);
            $this->assertBarrierWithin100ms($workers);

            [$succeeded, $failed] = $this->partitionResults($workers);

            $this->assertCount(0, $succeeded, 'ZERO successes allowed: 03:00 sits inside the 2-minute cleanup buffer of the 02:00-03:00 booking.'."\n".$this->workerSummary($workers));
            $this->assertCount(2, $failed);

            foreach ($failed as $loser) {
                $this->assertSame(
                    SlotConflictException::class,
                    $loser['exception_class'],
                    'Buffer losers must receive SlotConflictException.'."\n".$this->workerSummary($workers)
                );
                $this->assertStringContainsStringIgnoringCase(
                    'cleanup buffer',
                    (string) $loser['exception_message'],
                    'Buffer rejection must use the friendly cleanup-buffer message.'
                );
                $this->assertFriendlyExceptionMessage((string) $loser['exception_message'], 'S1e');
            }

            // DB unchanged: only the pre-existing booking + its two slots remain.
            $this->assertSame(1, Booking::query()->count());
            $this->assertSame(2, BookingSlot::query()->count());

            // Verification query: no OTHER holding booking may sit inside the
            // buffered window [03:00 - buffer, 04:00 + buffer] of the attempted hold.
            $violators = Booking::query()
                ->where('court_id', $court->id)
                ->whereIn('status', $this->holdingStatusValues())
                ->where('start_at', '<', CarbonImmutable::parse('2026-01-12 04:00:00', 'UTC')->addMinutes(2))
                ->where('end_at', '>', CarbonImmutable::parse('2026-01-12 03:00:00', 'UTC')->subMinutes(2))
                ->whereKeyNot($preExisting->id)
                ->count();
            $this->assertSame(0, $violators, 'A booking violating the buffer condition was committed.');

            // Positive control: with buffer_minutes=0 the adjacent 03:00 hold succeeds.
            Setting::query()->where('key', 'buffer_minutes')->update(['value' => '0']);

            $service = app(BookingService::class);
            $control = $service->createBooking([
                'customer_name' => $playerOne->name,
                'customer_phone' => $playerOne->phone,
                'court_id' => (int) $court->id,
                'start_at' => CarbonImmutable::parse('2026-01-12 03:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
            ], $playerOne->fresh());

            $this->assertSame(2, Booking::query()->count(), 'Positive control hold must succeed when buffer_minutes=0.');
            $this->assertSame(4, BookingSlot::query()->count(), 'Control hold is 60 minutes, so 2 pre-existing + 2 control slots.');
            $this->assertSame('pending_payment', $control->status->value);
            $this->assertNoDuplicateSlotRows('S1e positive control: duplicate slot rows.');
        });
    }

    /** Seed one PendingPayment online hold (with its slot rows) for a player. */
    private function seedPendingPaymentHold(User $player, Court $court, string $startAt): Booking
    {
        $start = CarbonImmutable::parse($startAt, 'UTC');

        $booking = Booking::factory()
            ->pendingPayment()
            ->online()
            ->create([
                'user_id' => (int) $player->id,
                'customer_name' => $player->name,
                'customer_phone' => $player->phone,
                'court_id' => (int) $court->id,
                'start_at' => $start,
                'end_at' => $start->addMinutes(60),
                'total_centavos' => 30000,
                'hold_expires_at' => CarbonImmutable::parse(self::TEST_NOW, 'UTC')->addMinutes(30),
            ]);

        BookingSlot::query()->create(['booking_id' => $booking->id, 'court_id' => $court->id, 'slot_start' => $start]);
        BookingSlot::query()->create(['booking_id' => $booking->id, 'court_id' => $court->id, 'slot_start' => $start->addMinutes(30)]);

        return $booking;
    }
}
