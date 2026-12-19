<?php

namespace Tests\Concurrency\CustomerB;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\RentalRuleException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Models\User;
use App\Services\PricingService;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

use function PHPUnit\Framework\assertCount;
use function PHPUnit\Framework\assertSame;
use function PHPUnit\Framework\assertTrue;

/**
 * R3–R6: rental stock + late-add-on races under real multi-process load.
 */
#[Group('customer-b-qa')]
class RentalStockRaceTest extends TestCase
{
    use RaceHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        Harness::boot();
    }

    private function rentalSettings(): array
    {
        return [
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'payment_hold_minutes' => '30',
            'default_price_per_hour_centavos' => '30000',
            'buffer_minutes' => '0',
            'rental_addon_pricing_mode' => 'remaining',
            'rental_grace_minutes' => '5',
        ];
    }

    /**
     * R3 — rental last-unit race: stock_total=1, two parallel attachLateAddon
     * on the same Confirmed booking. Exactly 1 wins, the loser throws a
     * friendly RentalRuleException, exactly one rental row, and the booking
     * total grows by the rental price exactly once.
     */
    public function test_r3_last_unit_of_stock_awarded_exactly_once_under_race(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->rentalSettings(), 1);
            $staff = User::factory()->staff()->create();

            $booking = Booking::factory()->confirmed()->create([
                'court_id' => $courts[0]->id,
                'start_at' => '2026-01-12 02:00:00',
                'end_at' => '2026-01-12 03:00:00',
                'total_centavos' => 30000,
                'paid_centavos' => 0,
            ]);

            $item = RentalItem::factory()->create([
                'name' => 'Last Paddle',
                'stock_total' => 1,
                'price_per_block_centavos' => 5000,
                'block_minutes' => 60,
                'deposit_centavos' => 10000,
                'is_active' => true,
            ]);

            $plans = [];
            foreach ([0, 1] as $i) {
                $plans[] = [
                    'action' => 'attachLateAddon',
                    'actor_id' => $staff->id,
                    'rental_item_id' => $item->id,
                    'booking_id' => $booking->id,
                    'qty' => 1,
                    'now' => '2026-01-12 02:30:00',
                ];
            }

            return [
                'plans' => $plans,
                'context' => ['booking_id' => $booking->id, 'item' => $item, 'base_total' => 30000],
            ];
        });

        $results = $run['results'];
        $context = $run['context'];
        $item = $context['item'];

        $this->assertBarrierAlignment($results);

        $winners = array_values(array_filter($results, fn (array $r): bool => $r['ok'] === true));
        $losers = array_values(array_filter($results, fn (array $r): bool => $r['ok'] !== true));

        assertCount(1, $winners, 'Exactly 1 of 2 parallel last-unit add-ons must win. Results: '.json_encode($results));
        assertCount(1, $losers, 'Exactly 1 of 2 parallel last-unit add-ons must lose.');

        assertSame(
            RentalRuleException::class,
            $losers[0]['exception_class'],
            'Loser must throw RentalRuleException, got '.$losers[0]['exception_class'].': '.$losers[0]['exception_message']
        );
        assertTrue(
            str_contains((string) $losers[0]['exception_message'], 'Only 0'),
            'Insufficient-stock message must be friendly ("Only 0 ... left"), got: '.$losers[0]['exception_message']
        );

        // Exactly one rental row.
        assertSame(1, (int) DB::table('booking_rentals')->count(), 'booking_rentals must hold exactly 1 row.');

        $winnerRental = $winners[0]['rental'];

        // Charge window: remaining-mode charge start 02:30, due = booking end 03:00.
        assertSame('2026-01-12 02:30:00', $winnerRental['start_at'], 'Rental charge start must be the addon now (remaining mode).');
        assertSame('2026-01-12 03:00:00', $winnerRental['due_at'], 'Rental due_at must equal the booking end 03:00.');

        $expectedPrice = app(RentalService::class)->calculatePriceCentavos(
            $item,
            1,
            CarbonImmutable::parse('2026-01-12 02:30:00', 'UTC'),
            CarbonImmutable::parse('2026-01-12 03:00:00', 'UTC')
        );
        assertSame(5000, $expectedPrice, 'calculatePriceCentavos must price 30min within one 60-min block as 1 block.');
        assertSame($expectedPrice, $winnerRental['price_centavos'], 'Winner rental price must equal the recomputed charge-window price.');

        // Booking total = base + rental price exactly once.
        $bookingRow = DB::table('bookings')->where('id', $context['booking_id'])->first();
        assertSame(
            $context['base_total'] + $expectedPrice,
            (int) $bookingRow->total_centavos,
            'Booking total must be base + rental price added exactly once.'
        );

        fwrite(STDERR, sprintf("[R3] iterations=%d winners=1 losers=1 price=%d total=%d\n", $run['iterations'], $expectedPrice, $bookingRow->total_centavos));
    }

    /**
     * R4 — attachLateAddon vs extend race (GAP 5B core). Both actions are
     * legitimate; locks must serialize them. Rental due_at must be one of the
     * two locked-timestamp outcomes, its price must match a recomputation from
     * the stored rental timestamps, and the booking total must be
     * base + extension delta + rental price, exactly.
     */
    public function test_r4_late_addon_vs_extension_race_uses_locked_timestamps(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->rentalSettings(), 1);
            $staff = User::factory()->staff()->create();

            $booking = Booking::factory()->confirmed()->create([
                'court_id' => $courts[0]->id,
                'start_at' => '2026-01-12 02:00:00',
                'end_at' => '2026-01-12 03:00:00',
                'total_centavos' => 30000,
                'paid_centavos' => 0,
            ]);

            $item = RentalItem::factory()->create([
                'name' => 'Race Paddle',
                'stock_total' => 5,
                'price_per_block_centavos' => 2500,
                'block_minutes' => 30,
                'deposit_centavos' => 10000,
                'is_active' => true,
            ]);

            $plans = [
                [
                    'action' => 'extend',
                    'actor_id' => $staff->id,
                    'booking_id' => $booking->id,
                    'minutes' => 30,
                ],
                [
                    'action' => 'attachLateAddon',
                    'actor_id' => $staff->id,
                    'rental_item_id' => $item->id,
                    'booking_id' => $booking->id,
                    'qty' => 1,
                    'now' => '2026-01-12 02:50:00',
                ],
            ];

            return [
                'plans' => $plans,
                'context' => [
                    'booking_id' => $booking->id,
                    'item' => $item,
                    'court' => $courts[0],
                    'base_total' => 30000,
                ],
            ];
        });

        $results = $run['results'];
        $context = $run['context'];
        $item = $context['item'];

        $this->assertBarrierAlignment($results);

        foreach ($results as $result) {
            assertTrue(
                $result['ok'] === true,
                "Both extend() and attachLateAddon() must succeed under correct serialization; worker {$result['worker']} failed with {$result['exception_class']}: {$result['exception_message']}"
            );
        }

        // One rental row with due_at locked to one of the two legitimate ends.
        assertSame(1, (int) DB::table('booking_rentals')->count(), 'booking_rentals must hold exactly 1 row.');
        $rentalRow = (array) DB::table('booking_rentals')->first();

        $dueAt = CarbonImmutable::parse($rentalRow['due_at'])->format('Y-m-d H:i:s');
        assertTrue(
            in_array($dueAt, ['2026-01-12 03:00:00', '2026-01-12 03:30:00'], true),
            "rental.due_at must be exactly 03:00 or 03:30 (locked timestamps), got [{$dueAt}]."
        );

        // Price must be recomputable from the stored rental timestamps — proves
        // the charge window came from the LOCKED booking end_at, not a stale one.
        $expectedPrice = app(RentalService::class)->calculatePriceCentavos(
            $item,
            1,
            CarbonImmutable::parse($rentalRow['start_at']),
            CarbonImmutable::parse($rentalRow['due_at'])
        );
        assertSame(
            $expectedPrice,
            (int) $rentalRow['price_centavos'],
            "rental.price_centavos [{$rentalRow['price_centavos']}] must equal recomputed price [{$expectedPrice}] from stored start/due."
        );

        // Charge start must be the addon now (remaining mode): 02:50.
        assertSame(
            '2026-01-12 02:50:00',
            CarbonImmutable::parse($rentalRow['start_at'])->format('Y-m-d H:i:s'),
            'remaining-mode charge start must be the addon now (02:50).'
        );

        // Extension invariant.
        $bookingRow = (array) DB::table('bookings')->where('id', $context['booking_id'])->first();
        assertSame(
            '2026-01-12 03:30:00',
            CarbonImmutable::parse($bookingRow['end_at'])->format('Y-m-d H:i:s'),
            'extend(30) must always win its slot and end the booking at 03:30.'
        );

        $extensionDelta = app(PricingService::class)->quoteRangeCentavos(
            $context['court'],
            CarbonImmutable::parse('2026-01-12 03:00:00', 'UTC'),
            30
        );
        assertSame(15000, $extensionDelta, 'Extension delta must price the 03:00–03:30 window at 15000 centavos.');

        $expectedTotal = $context['base_total'] + $extensionDelta + $expectedPrice;
        assertSame(
            $expectedTotal,
            (int) $bookingRow['total_centavos'],
            "booking.total_centavos [{$bookingRow['total_centavos']}] must equal base {$context['base_total']} + extension {$extensionDelta} + rental {$expectedPrice}."
        );

        fwrite(STDERR, sprintf(
            "[R4] iterations=%d due_at=%s price=%d total=%d\n",
            $run['iterations'], $dueAt, $expectedPrice, $bookingRow['total_centavos']
        ));
    }

    /**
     * R5 — balanceDueCentavos exactness after the R4 race: partial verified
     * payment must produce an exact integer balance with zero drift.
     */
    public function test_r5_balance_due_is_exact_after_addon_and_extension_race(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->rentalSettings(), 1);
            $staff = User::factory()->staff()->create();

            $booking = Booking::factory()->confirmed()->create([
                'court_id' => $courts[0]->id,
                'start_at' => '2026-01-12 02:00:00',
                'end_at' => '2026-01-12 03:00:00',
                'total_centavos' => 30000,
                'paid_centavos' => 0,
            ]);

            $item = RentalItem::factory()->create([
                'name' => 'Balance Paddle',
                'stock_total' => 5,
                'price_per_block_centavos' => 2500,
                'block_minutes' => 30,
                'deposit_centavos' => 10000,
                'is_active' => true,
            ]);

            $plans = [
                [
                    'action' => 'extend',
                    'actor_id' => $staff->id,
                    'booking_id' => $booking->id,
                    'minutes' => 30,
                ],
                [
                    'action' => 'attachLateAddon',
                    'actor_id' => $staff->id,
                    'rental_item_id' => $item->id,
                    'booking_id' => $booking->id,
                    'qty' => 1,
                    'now' => '2026-01-12 02:50:00',
                ],
            ];

            return [
                'plans' => $plans,
                'context' => ['booking_id' => $booking->id, 'staff_id' => $staff->id],
            ];
        });

        foreach ($run['results'] as $result) {
            assertTrue($result['ok'] === true, 'R4 race precondition failed: '.json_encode($result));
        }

        $bookingId = $run['context']['booking_id'];
        $staff = User::query()->findOrFail($run['context']['staff_id']);

        $booking = Booking::query()->findOrFail($bookingId);
        $total = (int) $booking->total_centavos;
        $partial = 10000;

        Payment::factory()->verified($staff)->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Cash,
            'amount_centavos' => $partial,
            'status' => PaymentStatus::Verified,
        ]);

        $fresh = $booking->fresh();

        assertSame($total, (int) $fresh->total_centavos, 'Booking total must be unchanged by payment recording.');
        assertSame($partial, $fresh->verifiedPaidCentavos(), 'verifiedPaidCentavos must count only Verified payments.');
        assertSame(
            $total - $partial,
            $fresh->balanceDueCentavos(),
            "balanceDueCentavos must be exactly total({$total}) - paid({$partial}) with zero drift."
        );
        assertTrue($fresh->balanceDueCentavos() > 0, 'Partial payment must leave a positive balance.');
    }

    /**
     * R6 — expiry edge: a PendingPayment booking whose hold_expires_at is in
     * the past must not accept a late gear add-on (zero new rows, booking
     * untouched), and an already-ended booking must reject with the ended
     * message.
     */
    public function test_r6_late_addon_rejected_for_expired_hold_and_ended_booking(): void
    {
        $run = $this->raceIterations(function (): array {
            $courts = Harness::seedVenue($this->rentalSettings(), 1);
            $staff = User::factory()->staff()->create();
            $player = User::factory()->player()->create();

            // Expired-hold edge: PendingPayment, hold_expires_at in the past,
            // booking window still in the future relative to frozen now.
            $expiredHold = Booking::factory()->pendingPayment()->online()->create([
                'user_id' => $player->id,
                'court_id' => $courts[0]->id,
                'customer_name' => $player->name,
                'customer_phone' => $player->phone,
                'start_at' => '2026-01-12 02:00:00',
                'end_at' => '2026-01-12 03:00:00',
                'hold_expires_at' => '2026-01-11 23:00:00',
                'total_centavos' => 60000,
                'paid_centavos' => 0,
            ]);

            $item = RentalItem::factory()->create([
                'name' => 'Expiry Paddle',
                'stock_total' => 3,
                'price_per_block_centavos' => 5000,
                'block_minutes' => 60,
                'deposit_centavos' => 10000,
                'is_active' => true,
            ]);

            return [
                'plans' => [[
                    'action' => 'attachLateAddon',
                    'actor_id' => $staff->id,
                    'rental_item_id' => $item->id,
                    'booking_id' => $expiredHold->id,
                    'qty' => 1,
                    'now' => '2026-01-12 02:30:00',
                ]],
                'context' => [
                    'booking_id' => $expiredHold->id,
                    'item_id' => $item->id,
                    'base_total' => 60000,
                ],
            ];
        });

        $probeOne = $run['results'][0];
        $context = $run['context'];

        // Snapshot state after the expired-hold probe.
        $rentalsAfterProbeOne = (int) DB::table('booking_rentals')->count();
        $bookingAfterProbeOne = (array) DB::table('bookings')->where('id', $context['booking_id'])->first();

        // Ended-booking edge: same booking window but now past its end.
        $staffId = (int) DB::table('users')->where('role', 'staff')->value('id');
        $probeTwo = Harness::runRace([[
            'action' => 'attachLateAddon',
            'actor_id' => $staffId,
            'rental_item_id' => $context['item_id'],
            'booking_id' => $context['booking_id'],
            'qty' => 1,
            'now' => '2026-01-12 03:05:00',
        ]])[0];

        $rentalsAfterProbeTwo = (int) DB::table('booking_rentals')->count();
        $bookingAfterProbeTwo = (array) DB::table('bookings')->where('id', $context['booking_id'])->first();

        $evidence = json_encode([
            'probe_expired_hold' => $probeOne,
            'probe_ended' => $probeTwo,
            'rentals_after_probe_one' => $rentalsAfterProbeOne,
            'rentals_after_probe_two' => $rentalsAfterProbeTwo,
            'booking_after_probe_one' => $bookingAfterProbeOne,
            'booking_after_probe_two' => $bookingAfterProbeTwo,
        ]);

        // --- Expired-hold edge must be rejected. ---
        assertTrue(
            $probeOne['ok'] !== true,
            '[R6 DEFECT EVIDENCE] attachLateAddon must reject a PendingPayment booking whose hold_expires_at is in the past, but it succeeded: '.$evidence
        );
        assertSame(
            RentalRuleException::class,
            $probeOne['exception_class'],
            'Expired-hold rejection must be RentalRuleException, got '.$probeOne['exception_class'].': '.$probeOne['exception_message'].' | '.$evidence
        );
        assertTrue(
            str_contains((string) $probeOne['exception_message'], 'expired')
            || str_contains((string) $probeOne['exception_message'], 'ended')
            || str_contains((string) $probeOne['exception_message'], 'cancelled'),
            'Rejection message must reference cancelled/expired/ended, got: '.$probeOne['exception_message'].' | '.$evidence
        );

        // --- Ended-booking edge must be rejected with the ended message. ---
        assertSame(
            RentalRuleException::class,
            $probeTwo['exception_class'],
            'Ended-booking add-on must throw RentalRuleException, got '.$probeTwo['exception_class'].': '.$probeTwo['exception_message'].' | '.$evidence
        );
        assertTrue(
            str_contains((string) $probeTwo['exception_message'], 'ended'),
            'Ended-booking message must reference "ended", got: '.$probeTwo['exception_message'].' | '.$evidence
        );

        // --- Booking untouched + zero new rows across both probes. ---
        assertSame(
            0,
            $rentalsAfterProbeTwo,
            'Zero booking_rentals rows allowed after both rejected probes. | '.$evidence
        );
        assertSame('pending_payment', $bookingAfterProbeTwo['status'], 'Booking status must remain untouched. | '.$evidence);
        assertSame(
            $context['base_total'],
            (int) $bookingAfterProbeTwo['total_centavos'],
            'Booking total must remain untouched. | '.$evidence
        );
        assertSame(
            '2026-01-12 03:00:00',
            CarbonImmutable::parse($bookingAfterProbeTwo['end_at'])->format('Y-m-d H:i:s'),
            'Booking end_at must remain untouched. | '.$evidence
        );

        fwrite(STDERR, sprintf("[R6] iterations=%d probe1_ok=%s probe2_ok=%s rentals=%d\n", $run['iterations'], var_export($probeOne['ok'], true), var_export($probeTwo['ok'], true), $rentalsAfterProbeTwo));
    }
}
