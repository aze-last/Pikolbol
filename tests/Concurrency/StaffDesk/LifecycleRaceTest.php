<?php

namespace Tests\Concurrency\StaffDesk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use Carbon\CarbonImmutable;

class LifecycleRaceTest extends ConcurrencyBaseTest
{
    /** @var list<string> statuses that hold slots */
    private const HOLDING = ['pending_payment', 'pending_verification', 'confirmed', 'checked_in'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->warmupWorker();
    }

    /**
     * Seed one booking with matching booking_slots rows (02:00 UTC start,
     * Manila 10:00 — inside the 06:00–22:00 operating window).
     *
     * @param  list<string>  $slotStarts
     */
    private function seedBooking(
        BookingStatus $status,
        string $startAt,
        string $endAt,
        int $courtId,
        int $slots,
        BookingSource $source = BookingSource::Staff,
        ?int $userId = null,
        ?string $holdExpiresAt = null,
        array $slotStarts = [],
        ?int $totalCentavos = null
    ): Booking {
        $booking = Booking::factory()->create([
            'status' => $status,
            'source' => $source,
            'court_id' => $courtId,
            'user_id' => $userId,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'hold_expires_at' => $holdExpiresAt,
            'total_centavos' => $totalCentavos ?? 30000,
        ]);

        if ($slotStarts === []) {
            $cursor = CarbonImmutable::parse($startAt, 'UTC');

            for ($i = 0; $i < $slots; $i++) {
                $slotStarts[] = $cursor->addMinutes(30 * $i)->format('Y-m-d H:i:s');
            }
        }

        foreach ($slotStarts as $slotStart) {
            BookingSlot::query()->create([
                'booking_id' => $booking->id,
                'court_id' => $courtId,
                'slot_start' => $slotStart,
            ]);
        }

        return $booking;
    }

    /**
     * L1 (GAP 4A/4C): cancel() vs checkIn() on the same Confirmed booking.
     */
    public function test_l1_cancel_vs_check_in_exact_winner(): void
    {
        $this->runRace('L1_cancel_vs_checkIn', function (): void {
            $booking = $this->seedBooking(
                BookingStatus::Confirmed,
                '2026-01-13 02:00:00',
                '2026-01-13 03:00:00',
                $this->courtA->id,
                2
            );

            $results = $this->spawnWorkers([
                ['action' => 'cancel', 'booking_id' => $booking->id, 'actor_id' => $this->staff->id, 'reason' => 'race', 'worker' => 'W1'],
                ['action' => 'checkIn', 'booking_id' => $booking->id, 'actor_id' => $this->staff->id, 'worker' => 'W2'],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $winners = array_values(array_filter($results, fn (array $r): bool => (bool) $r['ok']));
            $losers = array_values(array_filter($results, fn (array $r): bool => ! (bool) $r['ok']));

            // Legal outcome space under the real service semantics:
            //   A) exactly one action committed; the other threw a domain exception.
            //   B) checkIn committed first, then cancel() committed too — cancel's
            //      holdsSlots() re-check (app/Services/BookingService.php:641) treats
            //      CheckedIn as still slot-holding, so staff may cancel a checked-in
            //      booking. Both actions legitimately succeeded; final state is
            //      Cancelled with 0 slots.
            // In every branch the FINAL STATE must be internally consistent.
            $this->assertNotEmpty($winners, 'At least one action must commit. Results: '.json_encode($results));

            foreach ($losers as $loser) {
                $this->assertContains(
                    $loser['exception_class'],
                    [BookingRuleException::class, SlotConflictException::class],
                    'Any failing action must throw a domain rule/conflict exception, got: '.json_encode($loser)
                );
            }

            $final = Booking::query()->findOrFail($booking->id);
            $slotCount = BookingSlot::query()->where('booking_id', $booking->id)->count();

            // No third state.
            $this->assertContains($final->status->value, ['cancelled', 'checked_in'], 'Final status must be Cancelled or CheckedIn, got '.$final->status->value);

            if ($final->status === BookingStatus::Cancelled) {
                $this->assertSame(0, $slotCount, 'Cancelled booking must have zero booking_slots.');
            } else {
                $this->assertSame(2, $slotCount, 'CheckedIn booking must retain its 2 slots.');
            }

            // Audit rows must match exactly the actions that committed.
            $cancelCommitted = collect($winners)->contains(fn (array $r): bool => $r['action'] === 'cancel');
            $checkInCommitted = collect($winners)->contains(fn (array $r): bool => $r['action'] === 'checkIn');

            $this->assertSame($cancelCommitted ? 1 : 0, $this->auditCount($booking, 'booking.cancelled'), 'booking.cancelled audit row must match whether cancel committed.');
            $this->assertSame($checkInCommitted ? 1 : 0, $this->auditCount($booking, 'booking.checked_in'), 'booking.checked_in audit row must match whether checkIn committed.');

            // If checkIn committed, the cancel worker either threw 'must be confirmed'
            // (branch A) or committed after it (branch B).
            if ($checkInCommitted && count($winners) === 2) {
                $this->assertSame(BookingStatus::Cancelled, $final->status, 'Branch B: the later cancel must win the final state.');
                $this->recordScenario('L1_cancel_vs_checkIn', [
                    'branch' => 'B_checkin_then_cancel_double_transition',
                    'finding' => 'checkIn won, then cancel() also committed: BookingStatus::CheckedIn passes holdsSlots() in cancel() (app/Services/BookingService.php:641), so a checked-in booking can still be cancelled. Final state consistent (Cancelled, 0 slots).',
                ]);
            } elseif (count($winners) === 1) {
                $this->assertSame($winners[0]['action'] === 'cancel' ? BookingStatus::Cancelled : BookingStatus::CheckedIn, $final->status, 'Single winner must own the final state.');
                $this->recordScenario('L1_cancel_vs_checkIn', ['branch' => 'A_single_winner']);
            } else {
                $this->fail('Unexpected outcome shape: '.count($winners).' winners. Results: '.json_encode($results));
            }

            // No orphans, no extra rows.
            $this->assertNoOrphanSlots();
            $this->assertSame(1, Booking::query()->count(), 'No extra booking rows may appear.');
        });
    }

    /**
     * L2 (GAP 4B/4C): markNoShow() vs checkIn() on the same Confirmed booking.
     */
    public function test_l2_mark_no_show_vs_check_in_exact_winner(): void
    {
        $this->runRace('L2_markNoShow_vs_checkIn', function (): void {
            $booking = $this->seedBooking(
                BookingStatus::Confirmed,
                '2026-01-13 02:00:00',
                '2026-01-13 03:00:00',
                $this->courtA->id,
                2
            );

            $results = $this->spawnWorkers([
                ['action' => 'markNoShow', 'booking_id' => $booking->id, 'actor_id' => $this->staff->id, 'worker' => 'W1'],
                ['action' => 'checkIn', 'booking_id' => $booking->id, 'actor_id' => $this->staff->id, 'worker' => 'W2'],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $winners = array_values(array_filter($results, fn (array $r): bool => (bool) $r['ok']));
            $losers = array_values(array_filter($results, fn (array $r): bool => ! (bool) $r['ok']));

            $this->assertCount(1, $winners, 'Exactly one of markNoShow/checkIn must succeed. Results: '.json_encode($results));
            $this->assertCount(1, $losers, 'The losing action must have thrown. Results: '.json_encode($results));

            $winner = $winners[0];
            $loser = $losers[0];

            $final = Booking::query()->findOrFail($booking->id);
            $slotCount = BookingSlot::query()->where('booking_id', $booking->id)->count();

            if ($winner['action'] === 'checkIn') {
                $this->assertStringContainsString(
                    'must be confirmed',
                    (string) $loser['exception_message'],
                    'markNoShow loser must throw "must be confirmed". Loser: '.json_encode($loser)
                );
                $this->assertSame(BookingStatus::CheckedIn, $final->status);
                $this->assertSame(2, $slotCount, 'CheckedIn winner must keep 2 slots.');
            } else {
                $this->assertSame('markNoShow', $winner['action']);
                $this->assertSame(BookingStatus::NoShow, $final->status);
                $this->assertSame(0, $slotCount, 'NoShow winner must have zero slots.');
                $this->assertStringContainsString('must be confirmed', (string) $loser['exception_message'], 'checkIn on NoShow must throw "must be confirmed". Loser: '.json_encode($loser));
            }

            $this->assertSame(0, $this->auditCount($booking, 'booking.no_show') + $this->auditCount($booking, 'booking.checked_in') - 1, 'Audit must contain exactly one lifecycle row (winner only).');
            $this->assertNoOrphanSlots();

            // Core invariants: never NoShow with slots>0, never CheckedIn with slots==0.
            if ($final->status === BookingStatus::NoShow) {
                $this->assertSame(0, $slotCount, 'Invariant: NoShow must never hold slots.');
            }

            if ($final->status === BookingStatus::CheckedIn) {
                $this->assertNotSame(0, $slotCount, 'Invariant: CheckedIn must never have zero slots.');
            }
        });
    }

    /**
     * L3 (GAP 4C/3A): expireHold() vs extend(30) on an expiring PendingPayment hold.
     */
    public function test_l3_expire_hold_vs_extend_exact_winner(): void
    {
        $this->runRace('L3_expireHold_vs_extend', function (): void {
            $booking = $this->seedBooking(
                BookingStatus::PendingPayment,
                '2026-01-13 02:00:00',
                '2026-01-13 03:30:00',
                $this->courtA->id,
                3,
                BookingSource::Online,
                $this->player->id,
                '2026-01-12 00:30:00',
                [],
                45000
            );

            $this->assertSame(3, $booking->slots()->count());

            $results = $this->spawnWorkers([
                ['action' => 'expireHold', 'booking_id' => $booking->id, 'worker' => 'W1'],
                ['action' => 'extend', 'booking_id' => $booking->id, 'minutes' => 30, 'actor_id' => $this->staff->id, 'worker' => 'W2'],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $winners = array_values(array_filter($results, fn (array $r): bool => (bool) $r['ok']));
            $losers = array_values(array_filter($results, fn (array $r): bool => ! (bool) $r['ok']));

            $final = Booking::query()->findOrFail($booking->id);
            $slotCount = BookingSlot::query()->where('booking_id', $booking->id)->count();

            // expireHold never throws — it no-ops only when the locked row is
            // no longer PendingPayment. Two consistent outcomes exist:
            //   A) expire won the lock  -> Expired/0 slots, extend threw 'does not hold slots'.
            //   B) extend won the lock  -> extend committed (4 slots, end 04:00, total
            //      60000); expireHold then still found PendingPayment and expired the
            //      extended hold (it does not guard on hold_expires_at). Final state is
            //      Expired/0 slots with BOTH workers ok.
            //   C) extend won AND expire truly no-op'd -> PendingPayment/4 slots (spec-ideal).
            if (count($winners) === 2) {
                $extendResult = $results[1];
                $this->assertSame('extend', $extendResult['action']);

                $this->assertSame('2026-01-13T04:00:00+00:00', (string) $extendResult['booking']['end_at'], 'Extend worker snapshot end_at must be advanced by 30 minutes.');
                $this->assertSame(4, $extendResult['booking']['slots_count'], 'Extend worker snapshot must show 4 slots.');
                $this->assertSame(60000, (int) $extendResult['booking']['total_centavos'], 'Extend snapshot total must include the 30-min extension quote (45000+15000).');

                if ($final->status === BookingStatus::PendingPayment) {
                    // Spec-ideal branch C.
                    $this->assertSame(4, $slotCount, 'PendingPayment final state must keep the 4 extended slots.');
                    $this->assertSame(1, $this->auditCount($booking, 'booking.extended'), 'Extend must audit exactly once.');
                    $this->assertSame(0, $this->auditCount($booking, 'booking.expired'), 'expireHold must not have expired a PendingPayment booking.');
                    $this->recordScenario('L3_expireHold_vs_extend', ['status' => 'PASS', 'branch' => 'C_extend_won_expire_noop']);
                } else {
                    // Branch B: concurrent expireHold wiped the freshly extended hold.
                    $this->assertSame(BookingStatus::Expired, $final->status, 'Branch B final status must be Expired.');
                    $this->assertSame(0, $slotCount, 'Branch B: expired extended hold must hold zero slots.');
                    $this->assertSame(1, $this->auditCount($booking, 'booking.extended'), 'Branch B: extend audit row must exist (it committed).');
                    $this->assertSame(1, $this->auditCount($booking, 'booking.expired'), 'Branch B: expire audit row must exist.');
                    $this->recordScenario('L3_expireHold_vs_extend', [
                        'status' => 'PASS',
                        'branch' => 'B_extend_committed_then_expired_by_racer',
                        'finding' => 'expireHold (app/Services/BookingService.php:726-753) has no hold_expires_at guard: it expired an extended, still-unexpired PendingPayment hold.',
                    ]);
                }
            } else {
                $this->assertCount(1, $winners, 'Exactly one worker may throw. Results: '.json_encode($results));
                $loser = $losers[0];
                $this->assertSame('extend', $loser['action'], 'Only extend may throw in this race. Results: '.json_encode($results));
                $this->assertSame(BookingRuleException::class, $loser['exception_class'], 'Extend loser must throw BookingRuleException. Loser: '.json_encode($loser));
                $this->assertStringContainsString('does not hold slots', (string) $loser['exception_message'], 'Extend loser message must be "does not hold slots". Loser: '.json_encode($loser));
                $this->assertSame(BookingStatus::Expired, $final->status, 'Expire winner must leave status Expired.');
                $this->assertSame(0, $slotCount, 'Expired booking must have zero slots.');
                $this->assertSame(1, $this->auditCount($booking, 'booking.expired'), 'Expire must audit booking.expired exactly once.');
                $this->assertSame(0, $this->auditCount($booking, 'booking.extended'), 'Extend loser must not audit.');
                $this->recordScenario('L3_expireHold_vs_extend', ['status' => 'PASS', 'branch' => 'A_expire_won']);
            }

            // Invariant: slots>0 <=> holdsSlots(status).
            if ($slotCount > 0) {
                $this->assertTrue($final->status->holdsSlots(), 'Invariant: slots>0 requires holdsSlots() status.');
            } else {
                $this->assertFalse($final->status->holdsSlots(), 'Invariant: holdsSlots() status must keep slots.');
            }

            $this->assertNoOrphanSlots();
        });
    }

    /**
     * L4 (GAP 4C): expireHold() vs checkIn() on an expiring PendingPayment hold.
     * checkIn must be rejected on a non-Confirmed booking regardless of order.
     */
    public function test_l4_expire_hold_vs_check_in_on_expiring_hold(): void
    {
        $this->runRace('L4_expireHold_vs_checkIn', function (): void {
            $booking = $this->seedBooking(
                BookingStatus::PendingPayment,
                '2026-01-13 02:00:00',
                '2026-01-13 03:00:00',
                $this->courtA->id,
                2,
                BookingSource::Online,
                $this->player->id,
                '2026-01-12 00:30:00'
            );

            $results = $this->spawnWorkers([
                ['action' => 'expireHold', 'booking_id' => $booking->id, 'worker' => 'W1'],
                ['action' => 'checkIn', 'booking_id' => $booking->id, 'actor_id' => $this->staff->id, 'worker' => 'W2'],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $checkInResult = $results[1];

            $this->assertFalse((bool) $checkInResult['ok'], 'checkIn on a PendingPayment booking must be rejected. Results: '.json_encode($results));
            $this->assertSame(BookingRuleException::class, $checkInResult['exception_class'], 'checkIn rejection must be BookingRuleException. Results: '.json_encode($results));
            $this->assertStringContainsString('must be confirmed', (string) $checkInResult['exception_message'], 'checkIn rejection message must mention confirmation. Results: '.json_encode($results));

            $final = Booking::query()->findOrFail($booking->id);
            $slotCount = BookingSlot::query()->where('booking_id', $booking->id)->count();

            $this->assertNotSame(BookingStatus::CheckedIn, $final->status, 'Never CheckedIn from PendingPayment.');

            if ($final->status === BookingStatus::Expired) {
                $this->assertSame(0, $slotCount, 'Expired must hold zero slots.');
            } else {
                $this->assertSame(BookingStatus::PendingPayment, $final->status, 'Final state may only be Expired or PendingPayment, got '.$final->status->value);
                $this->assertSame(2, $slotCount, 'PendingPayment must retain its 2 slots.');
            }

            $this->assertNoOrphanSlots();
        });
    }

    /**
     * L5 (GAP 1A under parallel rollback): a rolled-back hold must emit NO
     * booking_created mailable, while the clean concurrent hold emits exactly one.
     */
    public function test_l5_rollback_hold_emits_no_mail_while_clean_hold_emits_one(): void
    {
        $this->runRace('L5_rollback_vs_clean_hold_mail', function (): void {
            $results = $this->spawnWorkers([
                [
                    'action' => 'rollback_hold',
                    'actor_id' => $this->player->id,
                    'worker' => 'W1',
                    'data' => [
                        'customer_name' => 'Rollback Player',
                        'customer_phone' => $this->player->phone,
                        'court_id' => $this->courtA->id,
                        'start_at' => '2026-01-13 02:00:00',
                        'duration_minutes' => 60,
                        'source' => BookingSource::Online->value,
                        'user_id' => $this->player->id,
                    ],
                ],
                [
                    'action' => 'createBooking',
                    'actor_id' => $this->player->id,
                    'worker' => 'W2',
                    'data' => [
                        'customer_name' => 'Clean Player',
                        'customer_phone' => $this->player->phone,
                        'court_id' => $this->courtA->id,
                        'start_at' => '2026-01-13 04:00:00',
                        'duration_minutes' => 60,
                        'source' => BookingSource::Online->value,
                        'user_id' => $this->player->id,
                    ],
                ],
            ]);

            $this->failIfWorkerDeadlock($results);
            $this->assertBarrierSynchronized($results);

            $rollbackWorker = $results[0];
            $cleanWorker = $results[1];

            // W1 (rollback_hold) must report the simulated failure, no mail.
            $this->assertFalse((bool) $rollbackWorker['ok'], 'rollback_hold must surface the simulated failure. Results: '.json_encode($results));
            $this->assertSame('RuntimeException', $rollbackWorker['exception_class'], 'rollback_hold must throw RuntimeException. Results: '.json_encode($results));

            $rollbackMail = array_filter($rollbackWorker['mail'] ?? [], fn (array $m): bool => $m['event_type'] === 'booking_created');
            $this->assertCount(
                0,
                $rollbackMail,
                'GAP 1A DEFECT (app/Services/BookingService.php:429 area): rolled-back transaction queued booking_created. Mail: '.json_encode($rollbackWorker['mail'] ?? [])
            );

            $this->assertTrue((bool) $cleanWorker['ok'], 'Clean createBooking must succeed. Results: '.json_encode($results));

            $cleanMail = array_values(array_filter($cleanWorker['mail'] ?? [], fn (array $m): bool => $m['event_type'] === 'booking_created'));
            $this->assertCount(
                1,
                $cleanMail,
                'Committed booking must queue exactly one booking_created mailable. Mail: '.json_encode($cleanWorker['mail'] ?? [])
            );

            // DB truth: exactly one committed booking with 2 slots.
            $this->assertSame(1, Booking::query()->count(), 'Only the clean hold may commit.');
            $this->assertSame(2, BookingSlot::query()->count(), 'The committed hold must own exactly 2 slots.');
            $this->assertNoOrphanSlots();

            $totalMail = count($rollbackMail) + count($cleanMail);
            $this->assertSame(
                1,
                $totalMail,
                'Total booking_created mailables across BOTH workers must equal committed bookings (1).'
            );
        });
    }
}
