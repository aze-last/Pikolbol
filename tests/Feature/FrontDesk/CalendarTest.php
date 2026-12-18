<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Livewire\FrontDesk\Calendar;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarTest extends TestCase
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
            'checkin_grace_minutes' => '15',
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

        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        Court::create(['name' => 'Court 2', 'type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));
    }

    public function test_only_active_staff_and_admin_can_access_calendar_and_policy_enforces_roles(): void
    {
        $player = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $inactiveStaff = User::factory()->staff()->inactive()->create();

        $this->get(route('front-desk.calendar'))->assertRedirect('/staff/login');

        $this->actingAs($player)->get(route('front-desk.calendar'))->assertStatus(403);
        $this->actingAs($inactiveStaff)->get(route('front-desk.calendar'))->assertStatus(403);

        $this->actingAs($staff)
            ->get(route('front-desk.calendar'))
            ->assertOk()
            ->assertSeeLivewire(Calendar::class)
            ->assertSee('Court 1')
            ->assertSee('Court 2')
            ->assertSee('wire:poll.15s', false)
            ->assertSee('md:hidden', false)
            ->assertSee('hidden md:block', false)
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false);

        $this->actingAs($admin)->get(route('front-desk.calendar'))->assertOk();

        $ownBooking = Booking::factory()->create([
            'user_id' => $player->id,
            'court_id' => Court::where('name', 'Court 1')->value('id'),
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'customer_name' => 'Player Own',
            'customer_phone' => '+639170000001',
        ]);

        $otherPlayer = User::factory()->create();
        $otherBooking = Booking::factory()->create([
            'user_id' => $otherPlayer->id,
            'court_id' => Court::where('name', 'Court 1')->value('id'),
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 05:00:00', 'UTC'),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'customer_name' => 'Other Player',
            'customer_phone' => '+639170000002',
        ]);

        $this->assertTrue(Gate::forUser($player)->allows('view', $ownBooking));
        $this->assertFalse(Gate::forUser($player)->allows('view', $otherBooking));

        $this->assertTrue(Gate::forUser($staff)->allows('createWalkIn', Booking::class));
        $this->assertTrue(Gate::forUser($staff)->allows('checkIn', $ownBooking));
        $this->assertTrue(Gate::forUser($staff)->allows('extend', $ownBooking));
        $this->assertTrue(Gate::forUser($staff)->allows('move', $ownBooking));
        $this->assertTrue(Gate::forUser($staff)->allows('cancel', $ownBooking));
        $this->assertTrue(Gate::forUser($staff)->allows('markNoShow', $ownBooking));

        // Staff-only abilities must deny players
        $this->assertFalse(Gate::forUser($player)->allows('createWalkIn', Booking::class));
        $this->assertFalse(Gate::forUser($player)->allows('checkIn', $ownBooking));
        $this->assertFalse(Gate::forUser($player)->allows('extend', $ownBooking));
        $this->assertFalse(Gate::forUser($player)->allows('move', $ownBooking));
        $this->assertFalse(Gate::forUser($player)->allows('markNoShow', $ownBooking));
        $this->assertFalse(Gate::forUser($player)->allows('cancel', $otherBooking));
        $this->assertTrue(Gate::forUser($player)->allows('cancel', $ownBooking));

        // Inactive staff must be denied everything
        $this->assertFalse(Gate::forUser($inactiveStaff)->allows('createWalkIn', Booking::class));
        $this->assertFalse(Gate::forUser($inactiveStaff)->allows('checkIn', $ownBooking));
        $this->assertFalse(Gate::forUser($inactiveStaff)->allows('cancel', $ownBooking));
    }

    public function test_day_navigation_status_filter_and_search(): void
    {
        $staff = User::factory()->staff()->create();
        $court1 = Court::where('name', 'Court 1')->firstOrFail();

        Booking::factory()->create([
            'court_id' => $court1->id,
            'user_id' => $staff->id,
            'customer_name' => 'Maria Santos',
            'customer_phone' => '+639171112222',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Staff,
        ]);

        Booking::factory()->create([
            'court_id' => $court1->id,
            'user_id' => $staff->id,
            'customer_name' => 'Pedro Reyes',
            'customer_phone' => '+639179998888',
            'start_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-14 03:00:00', 'UTC'),
            'status' => BookingStatus::Cancelled,
            'source' => BookingSource::Staff,
        ]);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->assertSee('Maria Santos')
            ->assertDontSee('Pedro Reyes')
            ->call('nextDay')
            ->assertSet('date', '2026-01-14')
            ->assertSee('Pedro Reyes')
            ->assertDontSee('Maria Santos')
            ->call('goToToday')
            ->assertSet('date', '2026-01-13')
            ->assertSee('Maria Santos')
            ->set('search', 'Maria')
            ->set('statusFilter', 'confirmed')
            ->assertSee('Maria Santos')
            ->set('statusFilter', 'cancelled')
            ->assertDontSee('Maria Santos');
    }

    public function test_walk_in_modal_creates_confirmed_booking_and_handles_slot_conflict(): void
    {
        $staff = User::factory()->staff()->create();
        $court1 = Court::where('name', 'Court 1')->firstOrFail();

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('openWalkIn', $court1->id, '10:00')
            ->assertSet('showWalkInModal', true)
            ->assertSee('100dvh', false)
            ->set('walkInName', 'Walkin Guest')
            ->set('walkInPhone', '09175551234')
            ->set('walkInDuration', 60)
            ->call('createWalkIn')
            ->assertHasNoErrors()
            ->assertSet('showWalkInModal', false);

        $booking = Booking::query()->where('customer_phone', '+639175551234')->firstOrFail();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(BookingSource::Staff, $booking->source);
        $this->assertCount(2, $booking->slots);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('openWalkIn', $court1->id, '10:00')
            ->set('walkInName', 'Guest Two')
            ->set('walkInPhone', '09175559999')
            ->set('walkInDuration', 60)
            ->call('createWalkIn')
            ->assertNotSet('walkInError', null);

        $this->assertSame(1, Booking::count());
    }

    public function test_drawer_actions_check_in_extend_move_cancel_and_no_show(): void
    {
        $staff = User::factory()->staff()->create();
        $court1 = Court::where('name', 'Court 1')->firstOrFail();
        $court2 = Court::where('name', 'Court 2')->firstOrFail();

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Walk-in One',
            'customer_phone' => '09171234567',
            'court_id' => $court1->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->assertSet('selectedBookingId', $booking->id)
            ->assertSee('100dvh', false)
            ->call('checkInSelected');

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->call('extendSelected', 30);

        $this->assertCount(3, $booking->fresh()->slots);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->set('moveCourtId', $court2->id)
            ->set('moveStartTime', '14:00')
            ->call('moveSelected');

        $booking = $booking->fresh();
        $this->assertSame($court2->id, $booking->court_id);
        $this->assertTrue($booking->start_at->equalTo(CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC')));

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->set('cancelReason', '')
            ->call('cancelSelected')
            ->assertHasErrors(['cancelReason']);

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->set('cancelReason', 'Court wet')
            ->call('cancelSelected')
            ->assertHasNoErrors();

        $booking = $booking->fresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertCount(0, $booking->slots);
        $this->assertSame('Court wet', $booking->cancel_reason);

        $booking2 = app(BookingService::class)->createBooking([
            'customer_name' => 'No Show Guest',
            'customer_phone' => '09170001111',
            'court_id' => $court1->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 08:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        Livewire::actingAs($staff)
            ->test(Calendar::class)
            ->call('selectBooking', $booking2->id)
            ->call('markNoShowSelected');

        $booking2 = $booking2->fresh();
        $this->assertSame(BookingStatus::NoShow, $booking2->status);
        $this->assertCount(0, $booking2->slots);
    }
}
