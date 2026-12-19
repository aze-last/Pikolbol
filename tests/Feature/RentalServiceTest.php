<?php

namespace Tests\Feature;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Exceptions\RentalRuleException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Court $court1;

    private Court $court2;

    private Court $court3;

    private RentalItem $paddle;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
            'payment_hold_minutes' => '30',
            'cancel_cutoff_hours' => '2',
            'checkin_grace_minutes' => '15',
            'rental_grace_minutes' => '5',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $this->court1 = Court::factory()->create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1]);
        $this->court2 = Court::factory()->create(['name' => 'Court 2', 'type' => CourtType::Indoor, 'sort_order' => 2]);
        $this->court3 = Court::factory()->create(['name' => 'Court 3', 'type' => CourtType::Outdoor, 'sort_order' => 3]);
        $this->staff = User::factory()->staff()->create();

        $this->paddle = RentalItem::factory()->create([
            'name' => 'Carbon Paddle',
            'stock_total' => 4,
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
            'deposit_centavos' => 10000,
            'is_active' => true,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'));
    }

    private function createStaffBooking(Court $court, string $startUtc, int $minutes): Booking
    {
        return app(BookingService::class)->createBooking([
            'customer_name' => 'Player '.$court->name,
            'customer_phone' => '09171234567',
            'court_id' => $court->id,
            'start_at' => CarbonImmutable::parse($startUtc, 'UTC'),
            'duration_minutes' => $minutes,
            'source' => BookingSource::Staff,
        ], $this->staff);
    }

    public function test_overlapping_stock_cap_prevents_overbooking_and_frees_after_non_overlapping_window(): void
    {
        $rentals = app(RentalService::class);

        $b1 = $this->createStaffBooking($this->court1, '2026-01-13 02:00:00', 120);
        $b2 = $this->createStaffBooking($this->court2, '2026-01-13 03:00:00', 60);
        $b3 = $this->createStaffBooking($this->court3, '2026-01-13 04:00:00', 60);

        $r1 = $rentals->attachToBooking($this->paddle, $b1, 3, $this->staff);

        $this->assertSame(BookingRentalStatus::Reserved, $r1->status);
        $this->assertSame(30000, $r1->price_centavos);
        $this->assertSame(30000, $r1->deposit_centavos);
        $this->assertSame(90000, $b1->fresh()->total_centavos);

        $this->assertSame(1, $rentals->availableStockForWindow($this->paddle, $b2->start_at, $b2->end_at));

        try {
            $rentals->attachToBooking($this->paddle, $b2, 2, $this->staff);
            $this->fail('Expected RentalRuleException when exceeding overlapping stock.');
        } catch (RentalRuleException) {
            $this->addToAssertionCount(1);
        }

        $r2 = $rentals->attachToBooking($this->paddle, $b2, 1, $this->staff);
        $this->assertSame(0, $rentals->availableStockForWindow($this->paddle, $b2->start_at, $b2->end_at));
        $this->assertSame(BookingRentalStatus::Reserved, $r2->status);

        $this->assertSame(4, $rentals->availableStockForWindow($this->paddle, $b3->start_at, $b3->end_at));
        $r3 = $rentals->attachToBooking($this->paddle, $b3, 4, $this->staff);
        $this->assertSame(4, $r3->qty);
    }

    public function test_due_at_cannot_exceed_booking_end_at(): void
    {
        $rentals = app(RentalService::class);
        $booking = $this->createStaffBooking($this->court1, '2026-01-13 02:00:00', 60);

        try {
            $rentals->attachToBooking(
                $this->paddle,
                $booking,
                1,
                $this->staff,
                $booking->end_at->addMinutes(30)
            );
            $this->fail('Expected RentalRuleException when due_at exceeds booking end_at.');
        } catch (RentalRuleException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_issue_return_late_fee_accrual_past_grace_and_waive(): void
    {
        $rentals = app(RentalService::class);
        $booking = $this->createStaffBooking($this->court1, '2026-01-13 02:00:00', 60);
        $rental = $rentals->attachToBooking($this->paddle, $booking, 1, $this->staff);

        $issued = $rentals->issue($rental, $this->staff);
        $this->assertSame(BookingRentalStatus::Out, $issued->status);
        $this->assertNotNull($issued->issued_at);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 03:04:00', 'UTC'));
        $this->assertSame(0, $rentals->computeLateFeeCentavos($issued));

        $this->travelTo(CarbonImmutable::parse('2026-01-13 03:06:00', 'UTC'));
        $this->assertSame(2500, $rentals->computeLateFeeCentavos($issued));

        $this->travelTo(CarbonImmutable::parse('2026-01-13 04:06:00', 'UTC'));
        $returned = $rentals->returnRental($issued, $this->staff, true);

        $this->assertSame(BookingRentalStatus::Returned, $returned->status);
        $this->assertSame(5000, $returned->late_fee_centavos);
        $this->assertNotNull($returned->returned_at);
        $this->assertNotNull($returned->deposit_refunded_at);
        $this->assertSame(4, $rentals->availableStockForWindow($this->paddle, $booking->start_at, $booking->end_at));

        $waived = $rentals->waiveLateFee($returned, $this->staff, 'First-time courtesy');
        $this->assertTrue($waived->fee_waived);
        $this->assertSame(0, $waived->late_fee_centavos);
        $this->assertTrue(
            AuditLog::where('subject_type', BookingRental::class)
                ->where('subject_id', $rental->id)
                ->where('action', 'rental.fee_waived')
                ->exists()
        );
    }

    public function test_walk_in_rental_and_mark_lost_or_damaged(): void
    {
        $rentals = app(RentalService::class);

        $walkIn = $rentals->createWalkInRental(
            $this->paddle,
            2,
            'Walkin Renter',
            '09179990000',
            CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            $this->staff,
            true
        );

        $this->assertNull($walkIn->booking_id);
        $this->assertSame('+639179990000', $walkIn->customer_phone);
        $this->assertSame(BookingRentalStatus::Out, $walkIn->status);
        $this->assertSame(2, $rentals->availableStockForWindow(
            $this->paddle,
            CarbonImmutable::parse('2026-01-13 00:30:00', 'UTC'),
            CarbonImmutable::parse('2026-01-13 01:30:00', 'UTC')
        ));

        $damaged = $rentals->markLostOrDamaged(
            $walkIn,
            BookingRentalStatus::Damaged,
            15000,
            'Cracked edge guard',
            $this->staff
        );

        $this->assertSame(BookingRentalStatus::Damaged, $damaged->status);
        $this->assertSame(15000, $damaged->charge_centavos);
        $this->assertSame('Cracked edge guard', $damaged->note);
        $this->assertSame(4, $rentals->availableStockForWindow(
            $this->paddle,
            CarbonImmutable::parse('2026-01-13 00:30:00', 'UTC'),
            CarbonImmutable::parse('2026-01-13 01:30:00', 'UTC')
        ));
    }

    public function test_expired_pending_hold_rejects_attach_and_late_addon_without_mutating_totals(): void
    {
        $rentals = app(RentalService::class);
        $now = CarbonImmutable::parse('2026-01-13 00:30:00', 'UTC');
        $this->travelTo($now);

        $court = Court::factory()->create();

        $expiredHold = Booking::factory()->pendingPayment()->online()->create([
            'court_id' => $court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'hold_expires_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'total_centavos' => 60000,
            'paid_centavos' => 0,
        ]);

        try {
            $rentals->attachToBooking($this->paddle, $expiredHold, 1, $this->staff);
            $this->fail('Expected RentalRuleException when attaching rental to an expired hold.');
        } catch (RentalRuleException $e) {
            $this->assertStringContainsString('expired', $e->getMessage());
        }

        try {
            $rentals->attachLateAddon($this->paddle, $expiredHold, 1, $this->staff, $now);
            $this->fail('Expected RentalRuleException when adding late gear to an expired hold.');
        } catch (RentalRuleException $e) {
            $this->assertStringContainsString('expired', $e->getMessage());
        }

        try {
            $rentals->attachLateAddon(
                $this->paddle,
                $expiredHold,
                1,
                $this->staff,
                CarbonImmutable::parse('2026-01-13 03:05:00', 'UTC')
            );
            $this->fail('Expected RentalRuleException when adding late gear to an ended booking.');
        } catch (RentalRuleException $e) {
            $this->assertStringContainsString('ended', $e->getMessage());
        }

        $this->assertSame(0, BookingRental::query()->where('booking_id', $expiredHold->id)->count());
        $this->assertSame(60000, $expiredHold->fresh()->total_centavos);
    }
}
