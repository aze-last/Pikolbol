<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Livewire\FrontDesk\Calendar;
use App\Livewire\FrontDesk\RentalsBoard;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class RentalsBoardTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    private User $player;

    private Court $court;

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

        $this->court = Court::factory()->create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1]);
        $this->player = User::factory()->create();
        $this->staff = User::factory()->staff()->create(['is_active' => true]);
        $this->admin = User::factory()->admin()->create(['is_active' => true]);
        $this->paddle = RentalItem::factory()->create([
            'name' => 'Carbon Paddle',
            'stock_total' => 5,
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
            'deposit_centavos' => 10000,
            'is_active' => true,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'));
    }

    public function test_only_active_staff_and_admin_can_access_rentals_board_and_policy_enforces_roles(): void
    {
        $inactiveStaff = User::factory()->staff()->create(['is_active' => false]);

        $this->get(route('front-desk.rentals'))->assertRedirect('/staff/login');
        $this->actingAs($this->player)->get(route('front-desk.rentals'))->assertStatus(403);
        $this->actingAs($inactiveStaff)->get(route('front-desk.rentals'))->assertStatus(403);

        $this->assertFalse(Gate::forUser($this->player)->allows('viewAny', BookingRental::class));
        $this->assertTrue(Gate::forUser($this->staff)->allows('viewAny', BookingRental::class));

        $this->actingAs($this->staff)
            ->get(route('front-desk.rentals'))
            ->assertOk()
            ->assertSeeLivewire(RentalsBoard::class)
            ->assertSee(route('front-desk.rentals'), false)
            ->assertSee('wire:poll.15s', false)
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false)
            ->assertSee('tabular-nums', false)
            ->assertSee('md:hidden', false)
            ->assertSee('hidden md:grid', false)
            ->assertSee('Carbon Paddle')
            ->assertSee('5 left')
            ->assertSee('No rentals in queue');

        $this->actingAs($this->admin)
            ->get(route('front-desk.rentals'))
            ->assertOk();
    }

    public function test_staff_can_issue_return_waive_fee_mark_lost_damaged_and_create_walk_in_rental(): void
    {
        $booking = Booking::factory()->create([
            'court_id' => $this->court->id,
            'customer_name' => 'Elena Gomez',
            'customer_phone' => '+639171112233',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
        ]);

        $reserved = BookingRental::factory()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $this->paddle->id,
            'customer_name' => 'Elena Gomez',
            'qty' => 1,
            'status' => BookingRentalStatus::Reserved,
            'start_at' => $booking->start_at,
            'due_at' => $booking->end_at,
        ]);

        $dueSoon = BookingRental::factory()->out()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $this->paddle->id,
            'customer_name' => 'Due Soon Player',
            'qty' => 1,
            'deposit_centavos' => 10000,
            'start_at' => CarbonImmutable::parse('2026-01-13 01:10:00', 'UTC'),
            'due_at' => CarbonImmutable::parse('2026-01-13 02:10:00', 'UTC'),
        ]);

        $late = BookingRental::factory()->late()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $this->paddle->id,
            'customer_name' => 'Late Renter',
            'qty' => 1,
            'late_fee_centavos' => 2500,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'due_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
        ]);

        Livewire::actingAs($this->staff)->test(RentalsBoard::class)
            ->assertSee('Elena Gomez')
            ->assertSee('Due Soon Player')
            ->assertSee('Late Renter')
            ->assertSee('2 left')
            ->call('issueRental', $reserved->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingRentalStatus::Out, $reserved->fresh()->status);

        Livewire::actingAs($this->staff)->test(RentalsBoard::class)
            ->call('returnRental', $dueSoon->id, true)
            ->assertHasNoErrors();

        $this->assertSame(BookingRentalStatus::Returned, $dueSoon->fresh()->status);
        $this->assertNotNull($dueSoon->fresh()->deposit_refunded_at);

        Livewire::actingAs($this->staff)->test(RentalsBoard::class)
            ->call('openWaiveModal', $late->id)
            ->assertSee('100dvh', false)
            ->set('waiveReason', '')
            ->call('confirmWaiveFee')
            ->assertHasErrors(['waiveReason'])
            ->set('waiveReason', 'Loyalty courtesy')
            ->call('confirmWaiveFee')
            ->assertHasNoErrors();

        $this->assertTrue($late->fresh()->fee_waived);
        $this->assertSame(0, $late->fresh()->late_fee_centavos);

        Livewire::actingAs($this->staff)->test(RentalsBoard::class)
            ->call('openDamageModal', $reserved->id)
            ->set('damageStatus', BookingRentalStatus::Damaged->value)
            ->set('damageChargePesos', '150.00')
            ->set('damageNote', '')
            ->call('confirmLostOrDamaged')
            ->assertHasErrors(['damageNote'])
            ->set('damageNote', 'Cracked face')
            ->call('confirmLostOrDamaged')
            ->assertHasNoErrors();

        $this->assertSame(BookingRentalStatus::Damaged, $reserved->fresh()->status);
        $this->assertSame(15000, $reserved->fresh()->charge_centavos);
        $this->assertTrue(AuditLog::where('subject_type', BookingRental::class)->where('action', 'rental.lost_or_damaged')->exists());

        Livewire::actingAs($this->staff)->test(RentalsBoard::class)
            ->call('openWalkInModal')
            ->assertSee('100dvh', false)
            ->set('walkInItemId', $this->paddle->id)
            ->set('walkInQty', 10)
            ->set('walkInCustomerName', 'Over Limit')
            ->set('walkInCustomerPhone', '09175551111')
            ->set('walkInDurationMinutes', 60)
            ->call('createWalkInRental')
            ->assertNotSet('walkInError', null)
            ->set('walkInQty', 2)
            ->call('createWalkInRental')
            ->assertHasNoErrors()
            ->assertSet('showWalkInModal', false);

        $this->assertTrue(BookingRental::where('customer_name', 'Over Limit')->where('qty', 2)->exists());
    }

    public function test_calendar_drawer_can_attach_issue_and_return_rentals_with_live_stock(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Drawer Renter',
            'customer_phone' => '09172223344',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $this->staff);

        Livewire::actingAs($this->staff)->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->assertSee('Add Rental')
            ->assertSee('Carbon Paddle (5 left)')
            ->set('rentalItemId', $this->paddle->id)
            ->set('rentalQty', 2)
            ->call('attachRental')
            ->assertHasNoErrors()
            ->assertSee('Carbon Paddle (3 left)')
            ->assertSee('Reserved');

        $rental = $booking->rentals()->firstOrFail();
        $this->assertSame(40000, $booking->fresh()->total_centavos);

        Livewire::actingAs($this->staff)->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->call('issueBookingRental', $rental->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingRentalStatus::Out, $rental->fresh()->status);

        Livewire::actingAs($this->staff)->test(Calendar::class)
            ->call('selectBooking', $booking->id)
            ->call('returnBookingRental', $rental->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingRentalStatus::Returned, $rental->fresh()->status);
    }
}
