<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Livewire\Auth\Login;
use App\Livewire\Customer\Book;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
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

    public function test_home_renders_booking_focused_page_with_occupancy(): void
    {
        $response = $this->get(route('customer.book'));

        $response->assertOk()
            ->assertSeeLivewire(Book::class)
            ->assertSee('Laro tayo!')
            ->assertSee('2 of 2 courts free')
            ->assertSee('First available')
            ->assertSee('Morning')
            ->assertSee('Afternoon')
            ->assertSee('Evening')
            ->assertDontSee('Court Alpha')
            ->assertDontSee('Court Bravo')
            ->assertSee('min-h-12', false)
            ->assertSee('text-base', false)
            // Marketing sections live on the landing page, not the booking tool
            ->assertDontSee('How it works')
            ->assertDontSee('The Social Hub')
            ->assertDontSee('Before you ask')
            ->assertDontSee('Join the Vibe');
    }

    public function test_occupancy_shows_occupied_court_with_time_remaining(): void
    {
        // A group is on Court Alpha right now (00:00 UTC = 08:00 Manila), ending at 01:00 UTC
        Booking::factory()->create([
            'court_id' => $this->courtIndoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-12 01:00:00', 'UTC'),
            'status' => BookingStatus::CheckedIn,
            'customer_name' => 'Mia Santos',
        ]);

        $response = $this->get(route('customer.book'));

        $response->assertOk()
            ->assertSee('1 of 2 courts free')
            ->assertDontSee('Court Alpha')
            ->assertDontSee('Group Mia S.');
    }

    public function test_occupancy_does_not_show_unverified_holds_as_in_play(): void
    {
        Booking::factory()->create([
            'court_id' => $this->courtIndoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-12 01:00:00', 'UTC'),
            'status' => BookingStatus::PendingPayment,
            'customer_name' => 'Unpaid Hold',
        ]);

        Booking::factory()->create([
            'court_id' => $this->courtOutdoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-12 01:00:00', 'UTC'),
            'status' => BookingStatus::PendingVerification,
            'customer_name' => 'Pending Verify',
        ]);

        $this->get(route('customer.book'))
            ->assertOk()
            ->assertDontSee('In play')
            ->assertDontSee('Group Unpaid')
            ->assertDontSee('Group Pending');
    }

    public function test_landing_page_uses_admin_announcement_banner_setting(): void
    {
        SiteSetting::updateOrCreate(
            ['key' => 'announcement_banner'],
            ['value' => 'Holiday Tournament this Saturday 8 AM!']
        );

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Holiday Tournament this Saturday 8 AM!');

        SiteSetting::updateOrCreate(
            ['key' => 'announcement_banner'],
            ['value' => '']
        );

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="landing-announcement"', false);
    }

    public function test_customer_can_select_time_attach_rental_and_hold_court_in_two_fields(): void
    {
        $player = User::factory()->create();

        // Tomorrow 09:00 AM Manila = 2026-01-13 01:00:00 UTC
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        Livewire::actingAs($player)->test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->set('preference', 'indoor')
            ->call('increaseDuration') // 60 -> 90
            ->call('decreaseDuration') // 90 -> 60
            ->call('selectTime', $startIso)
            ->call('incrementRental', $this->paddle->code)
            ->call('openConfirmSheet')
            ->assertSee('1 block')
            ->assertSee('&rarr;', false)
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
        $conflict = Livewire::actingAs(User::factory()->create())->test(Book::class)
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

    public function test_poll_refresh_keeps_confirm_sheet_open_with_alternatives_when_slot_disappears(): void
    {
        $startUtc = CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC');
        $startIso = $startUtc->toIso8601String();

        $component = Livewire::actingAs(User::factory()->create())->test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet');

        // Simulate both courts being booked before the next wire:poll.30s refresh
        $bookingService = app(BookingService::class);
        $bookingService->createBooking([
            'customer_name' => 'Racer 1',
            'customer_phone' => '09170001111',
            'court_id' => $this->courtIndoor->id,
            'start_at' => $startUtc,
            'duration_minutes' => 60,
        ]);
        $bookingService->createBooking([
            'customer_name' => 'Racer 2',
            'customer_phone' => '09170002222',
            'court_id' => $this->courtOutdoor->id,
            'start_at' => $startUtc,
            'duration_minutes' => 60,
        ]);

        // Trigger a re-render simulating wire:poll.30s
        $component->call('$refresh')
            ->assertSet('showConfirmSheet', true)
            ->assertSee('no longer available')
            ->assertSee('Pick an available time above');

        $this->assertNotEmpty($component->get('nearestAlternatives'));
    }

    public function test_selecting_430pm_with_120min_duration_highlights_start_covered_and_leaves_boundary_default(): void
    {
        // 4:30 PM Manila on 2026-01-13 = 08:30:00 UTC
        $startIso = CarbonImmutable::parse('2026-01-13 08:30:00', 'UTC')->toIso8601String();

        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('increaseDuration') // 60 -> 90
            ->call('increaseDuration') // 90 -> 120
            ->call('selectTime', $startIso);

        $html = $component->html();

        $this->assertMatchesRegularExpression('/data-slot-time="4:30 PM"\s+data-slot-state="start"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:00 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:30 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:00 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:30 PM"\s+data-slot-state="default"/', $html);
    }

    public function test_guest_confirm_requires_login_and_stashes_reservation(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('incrementRental', $this->paddle->code)
            ->call('openConfirmSheet')
            ->set('customerName', 'Guest Walker')
            ->set('customerPhone', '09171112222')
            ->call('holdCourt')
            ->assertRedirect(route('login', absolute: false));

        // Nothing booked, but the selection is waiting for them after login
        $this->assertGuest();
        $this->assertSame(0, Booking::query()->count());

        $resume = session('resume_booking');
        $this->assertIsArray($resume);
        $this->assertSame('2026-01-13', $resume['selectedDate']);
        $this->assertSame($startIso, $resume['selectedStartAt']);
        $this->assertSame([$this->paddle->code => 1], $resume['rentalQuantities']);
    }

    public function test_login_resumes_pending_reservation_with_confirm_sheet_open(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        $player = User::factory()->create(['name' => 'Ana Reyes', 'phone' => '+639171234567']);

        $this->withSession([
            'resume_booking' => [
                'selectedDate' => '2026-01-13',
                'selectedStartAt' => $startIso,
                'durationMinutes' => 90,
                'preference' => 'indoor',
                'rentalQuantities' => [$this->paddle->code => 2, 'gone-item' => 3],
            ],
        ]);

        $component = Livewire::actingAs($player)->test(Book::class);

        $this->assertTrue($component->get('showConfirmSheet'));
        $this->assertSame('2026-01-13', $component->get('selectedDate'));
        $this->assertSame($startIso, $component->get('selectedStartAt'));
        $this->assertSame(90, $component->get('durationMinutes'));
        $this->assertSame('indoor', $component->get('preference'));
        $this->assertSame('Ana Reyes', $component->get('customerName'));
        $this->assertSame('+639171234567', $component->get('customerPhone'));
        // Stale item codes are dropped, live ones survive
        $this->assertSame([$this->paddle->code => 2], $component->get('rentalQuantities'));
        $this->assertNull(session('resume_booking'));
    }

    public function test_guest_sees_login_hint_in_confirm_sheet_but_player_does_not(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet')
            ->assertSee('to confirm this reservation')
            ->assertSee('Log in');

        Livewire::actingAs(User::factory()->create())
            ->test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet')
            ->assertDontSee('to confirm this reservation');
    }

    public function test_stash_and_go_to_login_preserves_selection(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('incrementRental', $this->paddle->code)
            ->call('stashAndGoToLogin')
            ->assertRedirect(route('login', absolute: false));

        $resume = session('resume_booking');
        $this->assertIsArray($resume);
        $this->assertSame($startIso, $resume['selectedStartAt']);
        $this->assertSame([$this->paddle->code => 1], $resume['rentalQuantities']);
    }

    public function test_player_login_with_pending_reservation_lands_on_book(): void
    {
        $player = User::factory()->create();

        $this->withSession(['resume_booking' => ['selectedStartAt' => '2026-01-13T01:00:00+00:00']]);

        Livewire::test(Login::class)
            ->set('identifier', $player->phone)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('customer.book', absolute: false));

        // The stash survives the login redirect; Book::mount consumes it
        $this->assertTrue(session()->has('resume_booking'));
    }

    public function test_confirm_sheet_gear_increment_persists_across_poll_and_shows_stock_alert(): void
    {
        $startIso = CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC')->toIso8601String();

        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet');

        $courtTotal = (int) $component->get('grandTotalCentavos');
        $this->assertGreaterThan(0, $courtTotal);

        $component
            ->call('incrementRental', $this->paddle->code)
            ->call('incrementRental', $this->paddle->code);

        $this->assertSame(2, $component->get('rentalQuantities')[$this->paddle->code] ?? 0);
        $this->assertSame(
            $courtTotal + (2 * $this->paddle->price_per_block_centavos),
            $component->get('grandTotalCentavos')
        );

        // Trigger a poll refresh and confirm quantities + total persist
        $component->call('$refresh');
        $this->assertSame(2, $component->get('rentalQuantities')[$this->paddle->code] ?? 0);
        $this->assertSame(
            $courtTotal + (2 * $this->paddle->price_per_block_centavos),
            $component->get('grandTotalCentavos')
        );

        // Stock limit check shows inline alert when exceeded
        $this->paddle->update(['stock_total' => 2]);
        $component
            ->call('incrementRental', $this->paddle->code)
            ->assertSee('Only 2 left')
            ->assertSee('role="alert"', false);
    }
}
