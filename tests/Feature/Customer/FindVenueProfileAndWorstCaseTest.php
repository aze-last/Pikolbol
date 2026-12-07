<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Enums\UserRole;
use App\Livewire\Auth\Register;
use App\Livewire\Customer\Book;
use App\Livewire\Customer\BookingPass;
use App\Livewire\Customer\FindBooking;
use App\Livewire\Customer\Profile;
use App\Livewire\Customer\VenueInfo;
use App\Models\Closure;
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

class FindVenueProfileAndWorstCaseTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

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
            'venue_address' => 'Metro Manila',
            'venue_contact' => '+639170000001',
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

        $this->court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_find_booking_by_phone_and_ref_and_player_list_with_rebook(): void
    {
        $player = User::factory()->player()->create(['phone' => '+639171234567']);
        $other = User::factory()->player()->create(['phone' => '+639179999999']);

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Player One',
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 90,
            'source' => BookingSource::Online,
        ], $player);

        app(BookingService::class)->createBooking([
            'customer_name' => 'Other Secret Player',
            'customer_phone' => '09179999999',
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $other);

        $shortRef = strtoupper(substr($booking->public_token, -8));

        // Wrong ref reveals nothing
        Livewire::test(FindBooking::class)
            ->set('phone', '09171234567')
            ->set('reference', 'WRONGREF')
            ->call('lookup')
            ->assertDontSee('Player One')
            ->assertDontSee('Other Secret Player');

        // Matching phone + pass ref returns the pass link & Rebook action
        Livewire::test(FindBooking::class)
            ->set('phone', '09171234567')
            ->set('reference', $shortRef)
            ->call('lookup')
            ->assertSee('Player One')
            ->assertSee('Rebook')
            ->assertDontSee('Other Secret Player');

        // Signed-in user sees only their own bookings on /find-booking
        $this->actingAs($player)
            ->get(route('customer.find'))
            ->assertOk()
            ->assertSeeLivewire(FindBooking::class)
            ->assertSee('Player One')
            ->assertDontSee('Other Secret Player');
    }

    public function test_venue_info_renders_hours_closures_rentals_rules_and_faq(): void
    {
        Closure::create(['court_id' => null, 'date' => '2026-01-15', 'reason' => 'Resurfacing Day']);
        RentalItem::factory()->create(['name' => 'Pro Paddle', 'stock_total' => 4, 'price_per_block_centavos' => 15000, 'is_active' => true]);

        $this->get(route('customer.venue'))
            ->assertOk()
            ->assertSeeLivewire(VenueInfo::class)
            ->assertSee('Resurfacing Day')
            ->assertSee('Pro Paddle')
            ->assertSee('non-marking')
            ->assertSee('Get directions')
            ->assertSee('min-h-12', false);
    }

    public function test_optional_player_registration_and_profile_management(): void
    {
        $this->get(route('customer.profile'))->assertRedirect('/login');

        $this->get(route('register'))
            ->assertOk()
            ->assertSeeLivewire(Register::class);

        Livewire::test(Register::class)
            ->set('name', 'Marco Polo')
            ->set('phone', '09175551234')
            ->set('email', 'marco@example.com')
            ->set('password', 'StrongPass123!')
            ->set('password_confirmation', 'StrongPass123!')
            ->call('register')
            ->assertHasNoErrors();

        $user = User::query()->where('phone', '+639175551234')->firstOrFail();
        $this->assertSame(UserRole::Player, $user->role);

        $this->actingAs($user)
            ->get(route('customer.profile'))
            ->assertOk()
            ->assertSeeLivewire(Profile::class);

        Livewire::actingAs($user)->test(Profile::class)
            ->set('name', 'Marco Updated')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame('Marco Updated', $user->fresh()->name);
    }

    public function test_worst_case_break_ui_strings_render_safely_with_overflow_guards(): void
    {
        $longName = 'Dr. Alexandrovich-Longbottom-Dela-Cruz-Montemayor III 🏓🔥';
        SiteSetting::query()->where('key', 'announcement_banner')->update([
            'value' => str_repeat('TournamentNoticeWithoutSpacesOrBreaks2026_', 3),
        ]);

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => $longName,
            'customer_phone' => '09178889999',
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        // Closed day renders graceful empty state on home without crashing
        Closure::create(['court_id' => null, 'date' => '2026-01-14', 'reason' => 'Full Closure']);
        Livewire::test(Book::class)
            ->call('selectDate', '2026-01-14')
            ->assertSee('No openings on this day');

        // Booking pass renders extreme name without dropping layout protections
        $this->get(route('customer.pass', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSee($longName)
            ->assertSee('overflow-x-clip', false)
            ->assertSee('min-h-12', false);

        Livewire::test(BookingPass::class, ['token' => $booking->public_token])
            ->assertOk();
    }
}
