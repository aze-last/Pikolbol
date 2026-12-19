<?php

namespace Tests\Feature;

use App\Contracts\Notifier;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BookingConcurrencyHardeningTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));

        foreach (range(0, 6) as $day) {
            OperatingHour::query()->create([
                'day_of_week' => $day,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
                'is_closed' => false,
            ]);
        }

        Setting::updateOrCreate(['key' => 'slot_minutes'], ['value' => '30']);
        Setting::updateOrCreate(['key' => 'min_booking_minutes'], ['value' => '60']);
        Setting::updateOrCreate(['key' => 'max_booking_minutes'], ['value' => '120']);
        Setting::updateOrCreate(['key' => 'max_active_bookings_per_player'], ['value' => '2']);
        Setting::updateOrCreate(['key' => 'max_advance_days'], ['value' => '7']);
        Setting::updateOrCreate(['key' => 'payment_hold_minutes'], ['value' => '30']);
        Setting::updateOrCreate(['key' => 'default_price_per_hour_centavos'], ['value' => '30000']);
        Setting::updateOrCreate(['key' => 'buffer_minutes'], ['value' => '0']);

        $this->court = Court::factory()->indoor()->create(['is_active' => true]);
    }

    public function test_gap_1a_booking_created_notification_does_not_fire_when_outer_transaction_rolls_back(): void
    {
        $notified = 0;
        $fakeNotifier = $this->createMock(Notifier::class);
        $fakeNotifier->method('bookingCreated')->willReturnCallback(function () use (&$notified): void {
            $notified++;
        });
        $this->app->instance(Notifier::class, $fakeNotifier);

        $player = User::factory()->player()->create();
        $service = app(BookingService::class);
        $startUtc = CarbonImmutable::parse('2026-01-12 02:00:00', 'UTC');

        try {
            DB::transaction(function () use ($service, $player, $startUtc): void {
                $service->createBooking([
                    'customer_name' => 'Roll Back',
                    'customer_phone' => $player->phone,
                    'court_id' => $this->court->id,
                    'start_at' => $startUtc,
                    'duration_minutes' => 60,
                    'source' => BookingSource::Online,
                ], $player);

                throw new RuntimeException('Simulated rental attach failure');
            });
            $this->fail('Expected outer transaction to throw.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated rental attach failure', $e->getMessage());
        }

        $this->assertSame(0, $notified, 'bookingCreated must not fire when outer transaction rolls back.');
        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, BookingSlot::query()->count());
    }

    public function test_gap_1b_max_active_bookings_per_player_is_enforced_inside_transaction_with_user_lock(): void
    {
        $player = User::factory()->player()->create();
        $service = app(BookingService::class);

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => $player->phone,
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => $player->phone,
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);

        $this->expectException(BookingRuleException::class);
        $this->expectExceptionMessage('2 unpaid court holds');

        $service->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => $player->phone,
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 06:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);
    }

    public function test_gap_3a_extend_rereads_locked_booking_status_and_rejects_stale_cancelled_instance(): void
    {
        $staff = User::factory()->staff()->create();
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => 'Player One',
            'customer_phone' => '09171234567',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 08:30:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        // Hold a stale in-memory copy showing Confirmed
        $staleCopy = Booking::query()->findOrFail($booking->id);

        // Simulate concurrent cancellation
        $service->cancel($booking, $staff, 'Cancelled concurrently');

        try {
            $service->extend($staleCopy, 30, $staff);
            $this->fail('Expected BookingRuleException when extending a stale cancelled booking.');
        } catch (BookingRuleException $e) {
            $this->assertStringContainsString('does not hold slots', $e->getMessage());
        }

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::Cancelled, $fresh->status);
        $this->assertSame(0, $fresh->slots()->count());
    }

    public function test_gap_3a_extend_into_concurrently_held_slot_throws_conflict_and_preserves_totals(): void
    {
        $staff = User::factory()->staff()->create();
        $service = app(BookingService::class);

        $first = $service->createBooking([
            'customer_name' => 'First',
            'customer_phone' => '09170000001',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 08:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $service->createBooking([
            'customer_name' => 'Second',
            'customer_phone' => '09170000002',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 09:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $originalEnd = $first->end_at->toIso8601String();
        $originalTotal = $first->total_centavos;

        try {
            $service->extend($first, 30, $staff);
            $this->fail('Expected SlotConflictException when extending into a taken slot.');
        } catch (SlotConflictException) {
            // Expected
        }

        $fresh = $first->fresh();
        $this->assertSame($originalEnd, $fresh->end_at->toIso8601String());
        $this->assertSame($originalTotal, $fresh->total_centavos);
        $this->assertSame(2, $fresh->slots()->count());
    }

    public function test_gap_4b_mark_no_show_rereads_locked_status_and_preserves_slots_after_concurrent_checkin(): void
    {
        $staff = User::factory()->staff()->create();
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_name' => 'Checked In Player',
            'customer_phone' => '09175551234',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $staleConfirmed = Booking::query()->findOrFail($booking->id);

        // Concurrent check-in wins
        $service->checkIn($booking, $staff);

        try {
            $service->markNoShow($staleConfirmed, $staff);
            $this->fail('Expected BookingRuleException when marking a checked-in booking as no-show.');
        } catch (BookingRuleException $e) {
            $this->assertStringContainsString('must be confirmed', $e->getMessage());
        }

        $fresh = $booking->fresh();
        $this->assertSame(BookingStatus::CheckedIn, $fresh->status);
        $this->assertSame(2, $fresh->slots()->count());
    }
}
