<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingAutoAssignmentGapTest extends TestCase
{
    use RefreshDatabase;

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

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_rental_items_receive_unique_slug_codes_automatically(): void
    {
        $first = RentalItem::factory()->create(['name' => 'Carbon Paddle']);
        $second = RentalItem::factory()->create(['name' => 'Carbon Paddle']);

        $this->assertSame('carbon-paddle', $first->code);
        $this->assertSame('carbon-paddle-2', $second->code);
    }

    public function test_auto_assignment_prefers_adjacent_occupied_court_and_honors_strict_preference(): void
    {
        $court1 = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $court2 = Court::create(['name' => 'Court 2', 'type' => CourtType::Indoor, 'sort_order' => 2, 'is_active' => true]);
        $court3 = Court::create(['name' => 'Court 3', 'type' => CourtType::Outdoor, 'sort_order' => 3, 'is_active' => true]);

        $service = app(BookingService::class);

        // Occupy Court 2 from 08:00 to 09:00 Manila (00:00 to 01:00 UTC on 2026-01-13)
        $service->createBooking([
            'customer_name' => 'Early Player',
            'customer_phone' => '09170001111',
            'court_id' => $court2->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        // Booking 09:00-10:00 Manila with Indoor preference should pick Court 2 (adjacent!) over Court 1
        $adjacent = $service->createBooking([
            'customer_name' => 'Gap Filler',
            'customer_phone' => '09170002222',
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
            'strict_preference' => true,
        ]);

        $this->assertSame($court2->id, $adjacent->court_id);

        // Take Court 1 at 09:00-10:00 Manila too so no Indoor courts remain
        $service->createBooking([
            'customer_name' => 'Indoor Full',
            'customer_phone' => '09170003333',
            'court_id' => $court1->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        $this->expectException(SlotConflictException::class);

        // With strict_preference=true and Indoor full (even though Court 3 Outdoor is free), reject with SlotConflictException
        $service->createBooking([
            'customer_name' => 'Strict Indoor Guest',
            'customer_phone' => '09170004444',
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
            'court_preference' => CourtType::Indoor,
            'strict_preference' => true,
        ]);
    }

    public function test_guest_booking_can_be_cancelled_without_actor_before_cutoff_only(): void
    {
        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $service = app(BookingService::class);

        $guest = $service->createBooking([
            'customer_name' => 'Guest One',
            'customer_phone' => '09170005555',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        $cancelled = $service->cancel($guest, null, 'Cannot make it');
        $this->assertSame(BookingStatus::Cancelled, $cancelled->status);
        $this->assertCount(0, $cancelled->slots);

        $guestLate = $service->createBooking([
            'customer_name' => 'Guest Two',
            'customer_phone' => '09170006666',
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'));

        $this->expectException(BookingRuleException::class);
        $service->cancel($guestLate, null, 'Too late');
    }
}
