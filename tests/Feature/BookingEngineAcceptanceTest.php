<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingEngineAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSettings();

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

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    protected function seedSettings(): void
    {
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
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
    }

    public function test_staff_walk_in_can_be_moved_checked_in_and_extended_without_price_drift(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $court1 = Court::query()->where('name', 'Court 1')->firstOrFail();
        $court2 = Court::query()->where('name', 'Court 2')->firstOrFail();

        $service = app(BookingService::class);

        $walkIn = $service->createBooking([
            'customer_name' => 'Walk In Player',
            'customer_phone' => '09171234567',
            'court_id' => $court1->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $this->assertSame($court1->id, $walkIn->court_id);
        $this->assertSame('+639171234567', $walkIn->customer_phone);

        $service->move($walkIn, $court2, CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), $staff);
        $moved = $walkIn->fresh();

        $this->assertSame($court2->id, $moved->court_id);

        $service->checkIn($moved, $staff);
        $moved->refresh();

        $this->assertSame(BookingStatus::CheckedIn, $moved->status);

        $service->extend($moved, 30, $staff);
        $extended = $moved->fresh();

        $this->assertSame(3, $extended->slots()->count());

        $originalTotal = $extended->fresh()->total_centavos;

        PriceRule::factory()->create([
            'name' => 'Surge',
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '00:00',
            'end_time' => '23:59',
            'price_per_hour_centavos' => 60000,
            'priority' => 100,
        ]);

        $this->assertSame($originalTotal, $extended->fresh()->total_centavos);
        $this->assertTrue(AuditLog::query()->count() > 0);
    }
}
