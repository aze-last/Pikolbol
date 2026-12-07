<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Jobs\ReleaseNoShowsJob;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleaseNoShowsJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::updateOrCreate(['key' => 'checkin_grace_minutes'], ['value' => '15']);
    }

    /** @test */
    public function test_job_marks_confirmed_bookings_past_grace_period_as_no_show_and_frees_slots()
    {
        // Travel to 2026-01-13 02:20:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-01-13 02:20:00', 'UTC'));

        // Create Court 1
        $court1 = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Create Court 2 (for Booking B)
        $court2 = Court::create([
            'name' => 'Court 2',
            'type' => CourtType::Indoor,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // Booking A: Confirmed, start_at = 2026-01-13 02:00:00 UTC (20m past > 15m), end_at = 03:00:00 UTC, 2 slots
        $bookingA = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'start_at' => '2026-01-13 02:00:00',
            'end_at' => '2026-01-13 03:00:00',
            'court_id' => $court1->id,
        ]);

        // Booking B: Confirmed, start_at = 2026-01-13 02:10:00 UTC (10m past <= 15m), end_at = 03:10:00 UTC
        $bookingB = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'start_at' => '2026-01-13 02:10:00',
            'end_at' => '2026-01-13 03:10:00',
            'court_id' => $court2->id,
        ]);

        // Booking C: CheckedIn, start_at = 2026-01-13 01:00:00 UTC, end_at = 02:00:00 UTC, 2 slots
        $bookingC = Booking::factory()->create([
            'status' => BookingStatus::CheckedIn,
            'source' => BookingSource::Online,
            'start_at' => '2026-01-13 01:00:00',
            'end_at' => '2026-01-13 02:00:00',
            'court_id' => $court1->id,
        ]);

        // Create matching BookingSlots
        // Booking A: 2 slots on Court 1
        BookingSlot::create(['booking_id' => $bookingA->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 02:00:00']);
        BookingSlot::create(['booking_id' => $bookingA->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 02:30:00']);

        // Booking B: 2 slots on Court 2
        BookingSlot::create(['booking_id' => $bookingB->id, 'court_id' => $court2->id, 'slot_start' => '2026-01-13 02:10:00']);
        BookingSlot::create(['booking_id' => $bookingB->id, 'court_id' => $court2->id, 'slot_start' => '2026-01-13 02:40:00']);

        // Booking C: 2 slots on Court 1
        BookingSlot::create(['booking_id' => $bookingC->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 01:00:00']);
        BookingSlot::create(['booking_id' => $bookingC->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 01:30:00']);

        // Dispatch job
        ReleaseNoShowsJob::dispatchSync();

        // Assert Booking A becomes NoShow
        $bookingA->refresh();
        $this->assertEquals(BookingStatus::NoShow, $bookingA->status);
        $this->assertEquals(0, $bookingA->slots()->count());
        $this->assertTrue(AuditLog::where('subject_type', Booking::class)
            ->where('subject_id', $bookingA->id)
            ->where('action', 'booking.no_show')
            ->exists());

        // Booking B remains Confirmed with 2 slots
        $bookingB->refresh();
        $this->assertEquals(BookingStatus::Confirmed, $bookingB->status);
        $this->assertEquals(2, $bookingB->slots()->count());

        // Booking C remains CheckedIn with 2 slots
        $bookingC->refresh();
        $this->assertEquals(BookingStatus::CheckedIn, $bookingC->status);
        $this->assertEquals(2, $bookingC->slots()->count());
    }

    /** @test */
    public function test_console_schedule_registers_release_no_shows_job_every_minute()
    {
        $schedule = app(Schedule::class);

        $events = collect($schedule->events())->first(fn ($event) => str_contains((string) ($event->description ?? $event->command ?? ''), 'ReleaseNoShowsJob')
        );

        $this->assertNotNull($events, 'Expected at least one schedule event for ReleaseNoShowsJob');

        // Check expression is '* * * * *'
        $this->assertEquals('* * * * *', $events->expression);
    }
}
