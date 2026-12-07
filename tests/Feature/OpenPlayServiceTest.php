<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Exceptions\OpenPlayRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\AuditLog;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\OpenPlayService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenPlayServiceTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '180',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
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

        $this->court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->staff = User::factory()->staff()->create();

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_open_play_session_blocks_court_slots_and_releases_on_cancel(): void
    {
        $service = app(OpenPlayService::class);
        $bookingService = app(BookingService::class);

        $session = $service->createSession([
            'title' => 'Tuesday Intermediate Mix',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC'), // 6:00 PM Manila
            'end_at' => CarbonImmutable::parse('2026-01-13 12:00:00', 'UTC'), // 8:00 PM Manila
            'max_players' => 8,
            'min_skill' => 3.0,
            'max_skill' => 4.0,
            'price_per_player_centavos' => 25000,
        ], $this->staff);

        $this->assertSame(OpenPlaySessionStatus::Scheduled, $session->status);
        $this->assertCount(4, BookingSlot::where('booking_id', $session->booking_id)->get());

        try {
            $bookingService->createBooking([
                'customer_name' => 'Blocked Player',
                'customer_phone' => '09171234567',
                'court_id' => $this->court->id,
                'start_at' => CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC'),
                'duration_minutes' => 60,
                'source' => BookingSource::Online,
            ]);
            $this->fail('Expected Open Play session to block court slots.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }

        $cancelled = $service->cancelSession($session, $this->staff, 'Low turnout');
        $this->assertSame(OpenPlaySessionStatus::Cancelled, $cancelled->status);
        $this->assertCount(0, BookingSlot::where('booking_id', $session->booking_id)->get());

        // Now slot is free for normal booking again
        $booking = $bookingService->createBooking([
            'customer_name' => 'Free Player',
            'customer_phone' => '09171234567',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);
        $this->assertSame($this->court->id, $booking->court_id);
    }

    public function test_open_play_enforces_capacity_skill_range_leave_rejoin_and_attendance(): void
    {
        $service = app(OpenPlayService::class);

        $session = $service->createSession([
            'title' => 'Beginner Drill & Play',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'max_players' => 2,
            'min_skill' => 2.0,
            'max_skill' => 3.5,
            'price_per_player_centavos' => 20000,
        ], $this->staff);

        $p1 = User::factory()->player()->create(['skill_level' => 2.5]);
        $p2 = User::factory()->player()->create(['skill_level' => 3.5]);
        $tooStrong = User::factory()->player()->create(['skill_level' => 4.5]);
        $noSkill = User::factory()->player()->create(['skill_level' => null]);
        $p3 = User::factory()->player()->create(['skill_level' => 3.0]);

        $signup1 = $service->join($session, $p1);
        $this->assertSame(OpenPlaySignupStatus::Joined, $signup1->status);

        try {
            $service->join($session, $tooStrong);
            $this->fail('Expected skill out-of-range rejection.');
        } catch (OpenPlayRuleException) {
            $this->addToAssertionCount(1);
        }

        try {
            $service->join($session, $noSkill);
            $this->fail('Expected missing skill level rejection when session restricts skill.');
        } catch (OpenPlayRuleException) {
            $this->addToAssertionCount(1);
        }

        $signup2 = $service->join($session, $p2);
        $this->assertSame(2, $session->fresh()->spotsTaken());

        try {
            $service->join($session, $p3);
            $this->fail('Expected capacity-full rejection.');
        } catch (OpenPlayRuleException) {
            $this->addToAssertionCount(1);
        }

        // Leaving frees a spot so p3 can join; p1 can rejoin later too
        $service->leave($session, $p1);
        $this->assertSame(OpenPlaySignupStatus::Cancelled, $signup1->fresh()->status);

        $signup3 = $service->join($session, $p3);
        $this->assertSame(OpenPlaySignupStatus::Joined, $signup3->status);

        $attended = $service->markAttendance($signup2, OpenPlaySignupStatus::Attended, $this->staff);
        $this->assertSame(OpenPlaySignupStatus::Attended, $attended->status);

        $this->assertTrue(AuditLog::where('action', 'open_play.attendance_marked')->exists());
    }
}
