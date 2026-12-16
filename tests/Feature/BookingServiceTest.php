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

        $this->seedSettings();

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_create_online_booking_auto_assigns_court_normalizes_phone_snapshots_price_and_creates_slots(): void
    {
        Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $court2 = Court::create([
            'name' => 'Court 2',
            'type' => CourtType::Outdoor,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Outdoor,
        ], $player);

        $this->assertSame($court2->id, $booking->court_id);
        $this->assertSame('+639171234567', $booking->customer_phone);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertEquals(CarbonImmutable::parse('2026-01-12 00:30:00', 'UTC'), $booking->hold_expires_at);
        $this->assertSame(30000, $booking->total_centavos);
        $this->assertCount(2, $booking->fresh()->slots);
        $this->assertGreaterThanOrEqual(32, strlen($booking->public_token));
        $this->assertTrue(
            AuditLog::query()
                ->where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->exists()
        );
    }

    public function test_create_booking_throws_slot_conflict_when_court_or_all_courts_taken(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $court2 = Court::create([
            'name' => 'Court 2',
            'type' => CourtType::Outdoor,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_id' => $court2->id,
        ], $player);

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court2->id,
            ], $player);
            $this->fail('Expected SlotConflictException when Court 2 is already taken.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_id' => $court1->id,
        ], $player);

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_preference' => CourtType::Outdoor,
            ], $player);
            $this->fail('Expected SlotConflictException when every court is taken.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_create_booking_validates_duration_operating_hours_closures_and_advance_days(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        foreach ([45, 30, 150] as $durationMinutes) {
            try {
                $service->createBooking([
                    'customer_name' => $player->name,
                    'customer_phone' => '09171234567',
                    'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                    'duration_minutes' => $durationMinutes,
                    'source' => BookingSource::Online,
                    'court_id' => $court1->id,
                ], $player);
                $this->fail("Expected BookingRuleException for a {$durationMinutes} minute booking.");
            } catch (BookingRuleException) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-12 21:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court1->id,
            ], $player);
            $this->fail('Expected BookingRuleException for a booking before opening hours.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-13 13:30:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court1->id,
            ], $player);
            $this->fail('Expected BookingRuleException for a booking past closing hours.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        OperatingHour::query()->where('day_of_week', 3)->update(['is_closed' => true]);

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court1->id,
            ], $player);
            $this->fail('Expected BookingRuleException on a closed day.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        OperatingHour::query()->where('day_of_week', 3)->update(['is_closed' => false]);

        Closure::create([
            'date' => '2026-01-14',
            'reason' => 'Maintenance',
            'court_id' => null,
        ]);

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court1->id,
            ], $player);
            $this->fail('Expected BookingRuleException during a full-day closure.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        try {
            $service->createBooking([
                'customer_name' => $player->name,
                'customer_phone' => '09171234567',
                'start_at' => CarbonImmutable::parse('2026-01-25 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
                'court_id' => $court1->id,
            ], $player);
            $this->fail('Expected BookingRuleException for a booking beyond max_advance_days.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_price_rule_change_after_booking_does_not_alter_existing_total(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_id' => $court1->id,
        ], $player);
        $this->assertSame(30000, $booking->total_centavos);

        PriceRule::factory()->create([
            'name' => 'Peak',
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '00:00',
            'end_time' => '23:59',
            'price_per_hour_centavos' => 60000,
            'priority' => 100,
        ]);

        $this->assertSame(30000, $booking->fresh()->total_centavos);
    }

    public function test_check_in_extend_and_extend_conflict_behavior(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $court2 = Court::create([
            'name' => 'Court 2',
            'type' => CourtType::Outdoor,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => 'Walk-in Guest',
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_id' => $court1->id,
        ], $staff);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        $extended = $service->createBooking([
            'customer_name' => 'Long Guest',
            'customer_phone' => '09171234568',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 120,
            'source' => BookingSource::Staff,
            'court_id' => $court2->id,
        ], $staff);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 02:05:00', 'UTC'));

        $service->checkIn($booking, $staff);
        $booking = $booking->fresh();
        $this->assertSame(BookingStatus::CheckedIn, $booking->status);
        $this->assertNotNull($booking->checked_in_at);

        $service->extend($booking, 30, $staff);
        $booking = $booking->fresh();
        $this->assertEquals(CarbonImmutable::parse('2026-01-13 03:30:00', 'UTC'), $booking->end_at);
        $this->assertSame(45000, $booking->total_centavos);
        $this->assertCount(3, $booking->slots);

        $service->createBooking([
            'customer_name' => 'Next Guest',
            'customer_phone' => '09171234569',
            'start_at' => CarbonImmutable::parse('2026-01-13 03:30:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_id' => $court1->id,
        ], $staff);

        try {
            $service->extend($booking, 30, $staff);
            $this->fail('Expected SlotConflictException when extending into an overlapping booking.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }

        $booking = $booking->fresh();
        $this->assertEquals(CarbonImmutable::parse('2026-01-13 03:30:00', 'UTC'), $booking->end_at);
        $this->assertSame(45000, $booking->total_centavos);

        try {
            $service->extend($extended, 30, $staff);
            $this->fail('Expected BookingRuleException when extending beyond max_booking_minutes.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        $service->extend($extended, 30, $staff, true);
        $this->assertEquals(CarbonImmutable::parse('2026-01-13 04:30:00', 'UTC'), $extended->fresh()->end_at);
    }

    public function test_atomic_move_swaps_slots_or_rolls_back_on_conflict(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $court2 = Court::create([
            'name' => 'Court 2',
            'type' => CourtType::Outdoor,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_id' => $court1->id,
        ], $player);

        $service->move(
            $booking,
            $court2,
            CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            $staff,
        );

        $booking = $booking->fresh();
        $this->assertSame($court2->id, $booking->court_id);
        $this->assertSame(0, BookingSlot::query()
            ->where('court_id', $court1->id)
            ->where('booking_id', $booking->id)
            ->count());
        $this->assertEquals(['04:00', '04:30'], $this->slotStartTimes($booking));
        $this->assertTrue(
            AuditLog::query()
                ->where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->where('action', 'booking.moved')
                ->exists()
        );

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_id' => $court1->id,
        ], $player);

        try {
            $service->move(
                $booking,
                $court1,
                CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC'),
                $staff,
            );
            $this->fail('Expected SlotConflictException when moving onto a taken slot.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame($court2->id, $booking->fresh()->court_id);
        $this->assertSame(2, BookingSlot::query()
            ->where('court_id', $court2->id)
            ->where('booking_id', $booking->id)
            ->count());
        $this->assertEquals(['04:00', '04:30'], $this->slotStartTimes($booking));
    }

    public function test_cancel_cutoff_for_player_vs_staff_and_frees_slots(): void
    {
        Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));

        try {
            $service->cancel($booking, $player, 'Wait');
            $this->fail('Expected BookingRuleException when a player cancels inside the cutoff window.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }

        $service->cancel($booking, $staff, 'Rainout');

        $booking = $booking->fresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('Rainout', $booking->cancel_reason);
        $this->assertCount(0, $booking->slots);
        $this->assertTrue(
            AuditLog::query()
                ->where('subject_type', Booking::class)
                ->where('subject_id', $booking->id)
                ->exists()
        );
    }

    public function test_expire_hold_and_mark_no_show_release_slots(): void
    {
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $player = User::factory()->create(['role' => UserRole::Player]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $service = app(BookingService::class);

        $online = $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
        ], $player);
        $this->assertSame(BookingStatus::PendingPayment, $online->status);

        $this->travelTo(CarbonImmutable::parse('2026-01-12 01:00:00', 'UTC'));

        $service->expireHold($online);

        $online = $online->fresh();
        $this->assertSame(BookingStatus::Expired, $online->status);
        $this->assertCount(0, $online->slots);

        $walkIn = $service->createBooking([
            'customer_name' => 'Walk-in Guest',
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_id' => $court1->id,
        ], $staff);
        $this->assertSame(BookingStatus::Confirmed, $walkIn->status);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 04:30:00', 'UTC'));

        $service->markNoShow($walkIn, $staff);

        $walkIn = $walkIn->fresh();
        $this->assertSame(BookingStatus::NoShow, $walkIn->status);
        $this->assertCount(0, $walkIn->slots);
    }

    public function test_move_recomputes_total_centavos_when_moving_to_different_price_window(): void
    {
        $this->seedSettings();
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));

        $court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);

        // Peak rule: 18:00-21:00 Manila = 500 PHP/hr (50000 centavos)
        PriceRule::create([
            'name' => 'Evening Peak',
            'court_id' => $court->id,
            'day_of_week' => null,
            'start_time' => '18:00',
            'end_time' => '21:00',
            'price_per_hour_centavos' => 50000,
            'priority' => 10,
        ]);

        $staff = User::factory()->staff()->create();
        $service = app(BookingService::class);

        // Create off-peak booking at 10:00 Manila (02:00 UTC) -> 30000 centavos
        $booking = $service->createBooking([
            'customer_name' => 'Move Price Test',
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'court_id' => $court->id,
        ], $staff);
        $this->assertSame(30000, $booking->total_centavos);

        // Move into peak 18:00 Manila (10:00 UTC) -> should reprice to 50000 centavos
        $moved = $service->move(
            $booking,
            $court,
            CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC'),
            $staff
        );

        $this->assertSame(50000, $moved->total_centavos);
    }

    private function seedSettings(): void
    {
        $settings = [
            'default_price_per_hour_centavos' => 30000,
            'slot_minutes' => 30,
            'min_booking_minutes' => 60,
            'max_booking_minutes' => 120,
            'max_active_bookings_per_player' => 3,
            'max_advance_days' => 7,
            'buffer_minutes' => 0,
            'payment_hold_minutes' => 30,
            'cancel_cutoff_hours' => 2,
            'checkin_grace_minutes' => 15,
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
    }

    /**
     * @return list<string>
     */
    private function slotStartTimes(Booking $booking): array
    {
        return $booking->fresh()
            ->slots
            ->map(fn (BookingSlot $slot): string => $slot->slot_start->setTimezone('UTC')->format('H:i'))
            ->sort()
            ->values()
            ->all();
    }
}
