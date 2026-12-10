<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Livewire\Customer\Book;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Services\BookingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookHomeTest extends TestCase
{
    use RefreshDatabase;

    private Court $courtIndoor;

    private Court $courtOutdoor;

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
            'venue_name' => 'Pikolbol Club',
            'cancellation_policy_text' => 'Free cancellation up to 2 hours before start.',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (SiteSettingService::defaults() as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $this->courtIndoor = Court::create(['name' => 'Court Alpha', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->courtOutdoor = Court::create(['name' => 'Court Bravo', 'type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]);
        $this->paddle = RentalItem::factory()->create([
            'name' => 'Carbon Paddle',
            'stock_total' => 5,
            'price_per_block_centavos' => 10000,
            'block_minutes' => 60,
            'deposit_centavos' => 0,
            'is_active' => true,
        ]);

        // 2026-01-12 08:00 AM Manila = 2026-01-12 00:00:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_home_renders_book_component_without_leaking_court_names(): void
    {
        $response = $this->get(route('customer.book'));

        $response->assertOk()
            ->assertSeeLivewire(Book::class)
            ->assertSee('id="facilities-carousel-track"', false)
            ->assertSee('The Social Hub')
            ->assertSee('The Prep Zone')
            ->assertSee('Laro tayo!')
            ->assertSee('First available')
            ->assertSee('Morning')
            ->assertSee('Afternoon')
            ->assertSee('Evening')
            ->assertSee('How it works')
            ->assertSee('Before you ask')
            ->assertSee('Illustrated pickleball court diagram')
            ->assertSee('min-h-12', false)
            ->assertSee('text-base', false)
            ->assertDontSee('Court Alpha')
            ->assertDontSee('Court Bravo');
    }

    public function test_customer_can_select_time_attach_rental_and_hold_court_in_two_fields(): void
    {
        // Tomorrow 09:00 AM Manila = 2026-01-13 01:00:00 UTC
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->set('preference', 'indoor')
            ->call('increaseDuration') // 60 -> 90
            ->call('decreaseDuration') // 90 -> 60
            ->call('selectTime', $startIso)
            ->call('incrementRental', $this->paddle->code)
            ->call('openConfirmSheet')
            ->set('customerName', 'Ana Reyes')
            ->set('customerPhone', '09171234567')
            ->call('holdCourt')
            ->assertHasNoErrors();

        $booking = Booking::query()->latest('id')->firstOrFail();

        $this->assertSame('Ana Reyes', $booking->customer_name);
        $this->assertSame('+639171234567', $booking->customer_phone);
        $this->assertSame($this->courtIndoor->id, $booking->court_id);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame(40000, $booking->total_centavos); // 30000 court + 10000 paddle
        $this->assertCount(1, $booking->rentals);
    }

    public function test_first_available_and_conflict_offer_nearest_options(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC')->toIso8601String();

        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectFirstAvailable');

        $this->assertNotSame('', $component->get('selectedStartAt'));

        // Open confirm sheet first, then simulate both courts getting booked concurrently
        $conflict = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet');

        $bookingService = app(BookingService::class);
        $bookingService->createBooking([
            'customer_name' => 'Racer 1',
            'customer_phone' => '09170001111',
            'court_id' => $this->courtIndoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
        ]);
        $bookingService->createBooking([
            'customer_name' => 'Racer 2',
            'customer_phone' => '09170002222',
            'court_id' => $this->courtOutdoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
        ]);

        $conflict
            ->set('customerName', 'Late Clicker')
            ->set('customerPhone', '09179998888')
            ->call('holdCourt')
            ->assertSee('just taken');

        $this->assertNotEmpty($conflict->get('nearestAlternatives'));
    }
}
