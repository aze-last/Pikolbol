<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\UserRole;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed 10 settings using exact loop
        $this->seedSettings();

        // Seed 7 OperatingHour rows (day_of_week 0..6, 06:00-22:00, is_closed=false)
        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        // Seed courts
        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        Court::create(['name' => 'Court 2', 'type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]);

        // Travel to 2026-01-12 00:00:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    protected function seedSettings(): void
    {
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
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    // 1. test_create_online_booking_auto_assigns_court_normalizes_phone_snapshots_price_and_creates_slots
    public function test_create_online_booking_auto_assigns_court_normalizes_phone_snapshots_price_and_creates_slots(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Outdoor,
        ], $player);

        // Court 2 (Outdoor) assigned
        $this->assertEquals('Court 2', $booking->court->name);
        // Phone normalized to +639171234567
        $this->assertEquals('+639171234567', $booking->customer_phone);
        // Status PendingPayment
        $this->assertEquals(BookingStatus::PendingPayment, $booking->status);
        // hold_expires_at equals 2026-01-12 00:30:00 UTC
        $this->assertTrue(
            $booking->hold_expires_at->equalTo(CarbonImmutable::parse('2026-01-12 00:30:00', 'UTC'))
        );
        // total_centavos === 30000
        $this->assertEquals(30000, $booking->total_centavos);
        // slots count = 2
        $this->assertEquals(2, $booking->slots->count());
        // strlen($booking->public_token) >= 32
        $this->assertGreaterThanOrEqual(32, strlen($booking->public_token));
        // AuditLog exists for Booking::class & $booking->id
        $this->assertTrue(
            AuditLog::where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->exists()
        );
    }

    // 2. test_create_booking_throws_slot_conflict_when_court_or_all_courts_taken
    public function test_create_booking_throws_slot_conflict_when_court_or_all_courts_taken(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        // First, book Court 2 at 2026-01-13 02:00:00 UTC (60m)
        $booking1 = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Outdoor,
        ], $player);

        // Now try explicit court_id = Court 2 at same time - should throw SlotConflictException
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $booking1->court->id,
            ], $player);
            $this->fail('Expected SlotConflictException');
        } catch (SlotConflictException $e) {
            $this->addToAssertionCount(1);
        }

        // Book Court 1 at same time - should succeed (auto-assigns Court 1)
        $booking2 = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // Auto-assign booking at same time throws SlotConflictException
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Outdoor,
            ], $player);
            $this->fail('Expected SlotConflictException');
        } catch (SlotConflictException $e) {
            $this->addToAssertionCount(1);
        }
    }

    // 3. test_create_booking_validates_duration_operating_hours_closures_and_advance_days
    public function test_create_booking_validates_duration_operating_hours_closures_and_advance_days(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        // Duration 45 -> BookingRuleException
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 45,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Duration 30 -> BookingRuleException
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 30,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Duration 150 -> BookingRuleException
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 150,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Outside hours: 2026-01-12 21:00:00 UTC (05:00 Manila next day)
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-12 21:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Outside hours: 2026-01-13 13:30:00 UTC (21:30-22:30 Manila)
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 13:30:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Closed day (OperatingHour is_closed=true for Wednesday day_of_week=3, 2026-01-14)
        OperatingHour::where('day_of_week', 3)->update(['is_closed' => true]);
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }
        // Reset is_closed=false and create Closure (date='2026-01-14', court_id=null)
        OperatingHour::where('day_of_week', 3)->update(['is_closed' => false]);
        Closure::create(['date' => '2026-01-14', 'reason' => 'Maintenance', 'court_id' => null]);

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            $this->addToAssertionCount(1);
        }

        // Online booking 2026-01-25 02:00:00 UTC (> max_advance_days=7)
        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-25 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Indoor,
            ], $player);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            // expected
        }
    }

    // 4. test_price_rule_change_after_booking_does_not_alter_existing_total
    public function test_price_rule_change_after_booking_does_not_alter_existing_total(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        // Create booking at 30000
        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // Create PriceRule with 60000
        PriceRule::factory()->create([
            'name' => 'Peak',
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '00:00',
            'end_time' => '23:59',
            'price_per_hour_centavos' => 60000,
            'priority' => 100,
        ]);

        // Assert existing total unchanged
        $this->assertEquals(30000, $booking->fresh()->total_centavos);
    }

    // 5. test_check_in_extend_and_extend_conflict_behavior
    public function test_check_in_extend_and_extend_conflict_behavior(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        // Staff booking on Court 1 (2026-01-13 02:00:00 UTC, 60m) starts BookingStatus::Confirmed
        $booking = $service->createBooking([
            'customer_name' => $staff->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_preference' => CourtType::Indoor,
        ], $staff);

        // checkIn -> CheckedIn, checked_in_at !== null
        $result = $service->checkIn($booking, $staff);
        $this->assertEquals(BookingStatus::CheckedIn, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->checked_in_at);

        // extend($booking, 30, $staff) -> end_at +30m, total_centavos === 45000, slots()->count() === 3
        $booking = $service->extend($booking, 30, $staff);
        $this->assertEquals(45000, $booking->fresh()->total_centavos);
        $this->assertEquals(3, $booking->fresh()->slots->count());

        // Create another booking on Court 1 at 2026-01-13 03:30:00 UTC (60m)
        $booking2 = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 03:30:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // Extending $booking another 30m throws SlotConflictException
        try {
            $booking = $service->extend($booking, 30, $staff);
            $this->fail('Expected SlotConflictException');
        } catch (SlotConflictException $e) {
            // expected
        }

        // end_at and total_centavos unchanged
        $this->assertEquals(45000, $booking->fresh()->total_centavos);

        // Extend a separate 120m booking by 30m without override throws BookingRuleException
        $booking3 = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 05:00:00', 'UTC'),
            'duration_minutes' => 120,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // Without override
        try {
            $service->extend($booking3, 30, $staff);
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            // expected
        }

        // With overrideMax: true (as 4th arg true) succeeds
        $service->extend($booking3, 30, $staff, true);
        $this->assertEquals(75000, $booking3->fresh()->total_centavos);
        $this->assertEquals(5, $booking3->fresh()->slots->count());
    }

    // 6. test_atomic_move_swaps_slots_or_rolls_back_on_conflict
    public function test_atomic_move_swaps_slots_or_rolls_back_on_conflict(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        $court1 = Court::where('name', 'Court 1')->firstOrFail();
        $court2 = Court::where('name', 'Court 2')->firstOrFail();

        // Move Court 1 02:00 UTC (60m) booking to Court 2 04:00 UTC
        $booking = $service->createBooking([
            'customer_name' => $staff->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $staff);

        // Move to Court 2 04:00 UTC
        $moved = $service->move($booking, $court2, CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), $staff);

        // Court 1 slots gone
        $this->assertEquals(0, BookingSlot::where('court_id', $court1->id)->count());

        // Court 2 04:00 & 04:30 slots exist
        $this->assertEquals(2, BookingSlot::where('court_id', $court2->id)
            ->whereIn('slot_start', [CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), CarbonImmutable::parse('2026-01-13 04:30:00', 'UTC')])->count());

        // court_id updated
        $this->assertEquals($court2->id, $booking->fresh()->court_id);

        // AuditLog (booking.moved) exists
        $this->assertTrue(
            AuditLog::where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->where('action', 'booking.moved')
                ->exists()
        );

        // Book Court 1 at 06:00 UTC (60m)
        $booking2 = $service->createBooking([
            'customer_name' => $staff->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $staff);

        // Attempt to move the moved booking onto Court 1 06:00 UTC -> throws SlotConflictException
        // AND Court 2 04:00 & 04:30 slots remain intact in DB!
        try {
            // Try to move the Court 2 booking to Court 1 at 06:00
            $service->move($moved, $court1, CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC'), $staff);
            $this->fail('Expected SlotConflictException');
        } catch (SlotConflictException $e) {
            $this->addToAssertionCount(1);
        }

        // Verify Court 2 04:00 & 04:30 slots still intact
        $this->assertEquals(2, BookingSlot::where('court_id', $court2->id)
            ->whereIn('slot_start', [CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), CarbonImmutable::parse('2026-01-13 04:30:00', 'UTC')])->count());
    }

    // 7. test_cancel_cutoff_for_player_vs_staff_and_frees_slots
    public function test_cancel_cutoff_for_player_vs_staff_and_frees_slots(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        // Online booking by $player at 2026-01-13 02:00:00 UTC
        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // travelTo 2026-01-13 01:00:00 UTC (1h before start < cancel_cutoff_hours=2)
        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));

        // cancel($booking, $player, 'Wait') throws BookingRuleException (1h before start < 2h cutoff)
        try {
            $service->cancel($booking, $player, 'Wait');
            $this->fail('Expected BookingRuleException');
        } catch (BookingRuleException $e) {
            // expected
        }

        // cancel($booking, $staff, 'Rainout') succeeds: Cancelled, cancel_reason === 'Rainout', slots()->count() === 0, AuditLog recorded
        $service->cancel($booking, $staff, 'Rainout');
        $this->assertEquals(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertEquals('Rainout', $booking->fresh()->cancel_reason);
        $this->assertEquals(0, $booking->fresh()->slots->count());

        $this->assertTrue(
            AuditLog::where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->exists()
        );
    }

    // 8. test_expire_hold_and_mark_no_show_release_slots
    public function test_expire_hold_and_mark_no_show_release_slots(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        // Online booking PendingPayment -> expireHold($online) sets Expired and slots()->count() === 0
        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);

        // The booking should be PendingPayment by default from creation
        $this->assertEquals(BookingStatus::PendingPayment, $booking->fresh()->status);

        $service->expireHold($booking);
        $this->assertEquals(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertEquals(0, $booking->fresh()->slots->count());

        // Staff booking Confirmed -> markNoShow($walkIn, $staff) sets NoShow and slots()->count() === 0
        $walkIn = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_preference' => CourtType::Indoor,
        ], $player);

        $service->markNoShow($walkIn, $staff);
        $this->assertEquals(BookingStatus::NoShow, $walkIn->fresh()->status);
        $this->assertEquals(0, $walkIn->fresh()->slots->count());
    }
}
