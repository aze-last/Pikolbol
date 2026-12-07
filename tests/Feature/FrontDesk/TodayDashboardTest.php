<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingRuleException;
use App\Livewire\FrontDesk\Today;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TodayDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_customer_block_and_notes_columns_and_blocked_player_cannot_book_online(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'staff_notes',
            'blocked_at',
            'blocked_reason',
        ]));

        foreach ([
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
            'payment_hold_minutes' => '30',
        ] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $court = Court::factory()->create(['type' => CourtType::Indoor, 'sort_order' => 1]);
        $blockedPlayer = User::factory()->player()->inactive()->create([
            'phone' => '+639175550001',
            'blocked_at' => CarbonImmutable::now('UTC'),
            'blocked_reason' => 'Repeated no-shows',
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'));

        try {
            app(BookingService::class)->createBooking([
                'customer_name' => $blockedPlayer->name,
                'customer_phone' => '09175550001',
                'court_id' => $court->id,
                'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
            ], $blockedPlayer);
            $this->fail('Expected BookingRuleException for blocked customer.');
        } catch (BookingRuleException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_today_dashboard_shows_live_kpis_polling_activity_feed_and_booking_links(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-13 02:30:00', 'UTC'));

        $staff = User::factory()->staff()->create();
        $court1 = Court::factory()->create(['name' => 'Show Court', 'is_active' => true]);
        $court2 = Court::factory()->create(['name' => 'Court Two', 'is_active' => true]);
        $item = RentalItem::factory()->create(['name' => 'Carbon Paddle']);

        $activeBooking = Booking::factory()->checkedIn()->create([
            'court_id' => $court1->id,
            'customer_name' => 'Active Player',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
        ]);

        $pendingBooking = Booking::factory()->pendingPayment()->create([
            'court_id' => $court2->id,
            'customer_name' => 'Pending Player',
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 05:00:00', 'UTC'),
            'hold_expires_at' => CarbonImmutable::parse('2026-01-13 02:50:00', 'UTC'),
        ]);

        Payment::factory()->create([
            'booking_id' => $pendingBooking->id,
            'status' => PaymentStatus::Pending,
        ]);

        BookingRental::factory()->late()->create([
            'booking_id' => $activeBooking->id,
            'rental_item_id' => $item->id,
            'status' => BookingRentalStatus::Late,
            'due_at' => CarbonImmutable::parse('2026-01-13 02:15:00', 'UTC'),
        ]);

        AuditLog::create([
            'user_id' => $staff->id,
            'action' => 'booking.checked_in',
            'subject_type' => Booking::class,
            'subject_id' => $activeBooking->id,
        ]);

        $this->actingAs($staff)
            ->get(route('front-desk'))
            ->assertOk()
            ->assertSeeLivewire(Today::class)
            ->assertSee('wire:poll.15s', false)
            ->assertSee('Courts in use')
            ->assertSee('Pending payments')
            ->assertSee('Overdue rentals')
            ->assertSee('Recent activity')
            ->assertSee('booking.checked_in')
            ->assertSee('Active Player')
            ->assertSee(route('front-desk.calendar', ['booking' => $activeBooking->id]), false);
    }
}
