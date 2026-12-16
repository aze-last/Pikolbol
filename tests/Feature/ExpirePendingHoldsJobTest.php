<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Jobs\ExpirePendingHoldsJob;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Setting;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpirePendingHoldsJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::updateOrCreate(['key' => 'checkin_grace_minutes'], ['value' => '15']);
    }

    /** @test */
    public function test_job_expires_overdue_pending_payment_bookings_and_releases_slots()
    {
        // Travel to 2026-01-13 01:00:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));

        // Create Court
        $court = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Overdue online hold (PendingPayment, hold_expires_at = 2026-01-13 00:59:00 UTC)
        $overdueBooking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'source' => BookingSource::Online,
            'hold_expires_at' => '2026-01-13 00:59:00',
            'court_id' => $court->id,
        ]);

        // Active online hold (PendingPayment, hold_expires_at = 2026-01-13 01:15:00 UTC)
        $activeBooking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'source' => BookingSource::Online,
            'hold_expires_at' => '2026-01-13 01:15:00',
            'court_id' => $court->id,
        ]);

        // Confirmed booking (Confirmed, hold_expires_at = null)
        $confirmedBooking = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'hold_expires_at' => null,
            'court_id' => $court->id,
        ]);

        // Create matching BookingSlots
        // Overdue: 2 slots at 02:00 & 02:30 UTC
        BookingSlot::create(['booking_id' => $overdueBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 02:00:00']);
        BookingSlot::create(['booking_id' => $overdueBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 02:30:00']);

        // Active: 2 slots at 03:00 & 03:30 UTC
        BookingSlot::create(['booking_id' => $activeBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 03:00:00']);
        BookingSlot::create(['booking_id' => $activeBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 03:30:00']);

        // Confirmed: 2 slots at 04:00 & 04:30 UTC
        BookingSlot::create(['booking_id' => $confirmedBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 04:00:00']);
        BookingSlot::create(['booking_id' => $confirmedBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 04:30:00']);

        // Dispatch job
        ExpirePendingHoldsJob::dispatchSync();

        // Assert overdue booking is Expired
        $overdueBooking->refresh();
        $this->assertEquals(BookingStatus::Expired, $overdueBooking->status);
        $this->assertEquals(0, $overdueBooking->slots()->count());
        $this->assertTrue(AuditLog::where('subject_type', Booking::class)
            ->where('subject_id', $overdueBooking->id)
            ->where('action', 'booking.expired')
            ->exists());

        // Assert active hold stays PendingPayment with 2 slots
        $activeBooking->refresh();
        $this->assertEquals(BookingStatus::PendingPayment, $activeBooking->status);
        $this->assertEquals(2, $activeBooking->slots()->count());

        // Assert confirmed stays Confirmed with 2 slots
        $confirmedBooking->refresh();
        $this->assertEquals(BookingStatus::Confirmed, $confirmedBooking->status);
        $this->assertEquals(2, $confirmedBooking->slots()->count());
    }

    /** @test */
    public function test_console_schedule_registers_expire_pending_holds_job_every_minute()
    {
        $schedule = app(Schedule::class);

        $events = collect($schedule->events())->first(fn ($event) => str_contains((string) ($event->description ?? $event->command ?? ''), 'ExpirePendingHoldsJob')
        );

        $this->assertNotNull($events, 'Expected at least one schedule event for ExpirePendingHoldsJob');

        // Check expression is '* * * * *'
        $this->assertEquals('* * * * *', $events->expression);
    }

    public function test_expire_hold_skips_booking_that_already_transitioned_to_pending_verification(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));

        $court = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $staleBooking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'source' => BookingSource::Online,
            'hold_expires_at' => '2026-01-13 00:59:00',
            'court_id' => $court->id,
        ]);

        BookingSlot::create(['booking_id' => $staleBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 02:00:00']);
        BookingSlot::create(['booking_id' => $staleBooking->id, 'court_id' => $court->id, 'slot_start' => '2026-01-13 02:30:00']);

        // Simulate concurrent payment submission updating DB while $staleBooking remains PendingPayment in memory
        Booking::whereKey($staleBooking->id)->update(['status' => BookingStatus::PendingVerification->value]);

        app(BookingService::class)->expireHold($staleBooking);

        $fresh = $staleBooking->fresh();
        $this->assertSame(BookingStatus::PendingVerification, $fresh->status);
        $this->assertSame(2, $fresh->slots()->count());
    }
}
