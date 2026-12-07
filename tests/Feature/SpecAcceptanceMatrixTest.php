<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Exceptions\SlotConflictException;
use App\Jobs\ExpirePendingHoldsJob;
use App\Jobs\ReleaseNoShowsJob;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\RentalService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * End-to-end verification of every acceptance criterion in spec.md §13 (#1–#11)
 * plus §12 timezone midnight boundary handling.
 */
class SpecAcceptanceMatrixTest extends TestCase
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
            'checkin_grace_minutes' => '15',
            'rental_grace_minutes' => '5',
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
                'close_time' => '23:00',
                'is_closed' => false,
            ]);
        }

        $this->court = Court::create([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_criterion_1_concurrent_requests_leave_one_winner_and_friendly_slot_taken_error(): void
    {
        $first = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'First Player',
            'phone' => '09171110001',
        ]);
        $first->assertStatus(201);

        $second = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'Second Player',
            'phone' => '09171110002',
        ]);
        $second->assertStatus(409)
            ->assertJsonFragment(['message' => 'That slot was just taken. Please pick another time.']);

        // Direct DB unique index guard inside BookingService also prevents race collisions
        $this->expectException(SlotConflictException::class);
        app(BookingService::class)->createBooking([
            'customer_name' => 'Race Caller',
            'customer_phone' => '09171110003',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);
    }

    public function test_criterion_2_duration_hours_closure_and_max_advance_days_are_rejected(): void
    {
        // Longer than max_booking_minutes (150 > 120)
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 150,
            'name' => 'Guest',
            'phone' => '09171110004',
        ])->assertStatus(422);

        // Outside operating hours (05:00 Manila = 21:00 UTC previous day -> before 06:00 open)
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-12T21:00:00Z',
            'duration' => 60,
            'name' => 'Guest',
            'phone' => '09171110004',
        ])->assertStatus(422);

        // Closed date
        Closure::create(['court_id' => null, 'date' => '2026-01-14', 'reason' => 'Club event']);
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-14T00:00:00Z',
            'duration' => 60,
            'name' => 'Guest',
            'phone' => '09171110004',
        ])->assertStatus(422);

        // Beyond max_advance_days (7 days from 2026-01-12)
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-25T00:00:00Z',
            'duration' => 60,
            'name' => 'Guest',
            'phone' => '09171110004',
        ])->assertStatus(422);
    }

    public function test_criterion_3_unpaid_online_hold_expires_and_slots_become_bookable_again(): void
    {
        $hold = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'Hold Player',
            'phone' => '09171110005',
        ])->assertStatus(201);

        $token = $hold->json('public_token');

        $this->travel(31)->minutes();
        ExpirePendingHoldsJob::dispatchSync();

        $this->getJson("/api/v1/bookings/{$token}")
            ->assertOk()
            ->assertJsonPath('status', 'expired');

        // Same slot is now re-bookable
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'Next Player',
            'phone' => '09171110006',
        ])->assertStatus(201);
    }

    public function test_criterion_4_player_cannot_cancel_inside_cutoff_while_staff_can_with_audit_log(): void
    {
        $staff = User::factory()->staff()->create();

        $hold = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-12T04:00:00Z',
            'duration' => 60,
            'name' => 'Late Canceller',
            'phone' => '09171110007',
        ])->assertStatus(201);

        $token = $hold->json('public_token');

        // Move inside 2-hour cutoff window (start is 04:00, now = 02:30 -> 90m left)
        $this->travelTo(CarbonImmutable::parse('2026-01-12 02:30:00', 'UTC'));

        $this->postJson("/api/v1/bookings/{$token}/cancel", ['reason' => 'Slept in'])
            ->assertStatus(422);

        $booking = Booking::where('public_token', $token)->firstOrFail();
        $cancelled = app(BookingService::class)->cancel($booking, $staff, 'Emergency rainout');

        $this->assertSame(BookingStatus::Cancelled, $cancelled->status);
        $this->assertTrue(
            AuditLog::where('action', 'booking.cancelled')
                ->where('user_id', $staff->id)
                ->where('subject_id', $booking->id)
                ->exists()
        );
    }

    public function test_criterion_5_no_show_after_grace_marks_no_show_and_releases_slots(): void
    {
        $staff = User::factory()->staff()->create();
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'No Show Player',
            'customer_phone' => '09171110008',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $this->assertCount(2, BookingSlot::where('booking_id', $booking->id)->get());

        // Advance past start (02:00) + 15m grace = 02:16
        $this->travelTo(CarbonImmutable::parse('2026-01-12 02:16:00', 'UTC'));
        ReleaseNoShowsJob::dispatchSync();

        $this->assertSame(BookingStatus::NoShow, $booking->fresh()->status);
        $this->assertCount(0, BookingSlot::where('booking_id', $booking->id)->get());
    }

    public function test_criterion_6_rental_stock_limit_and_late_fee_accrual_after_grace(): void
    {
        Court::create(['name' => 'Court 2', 'type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]);

        $paddle = RentalItem::factory()->create([
            'name' => 'Pro Paddle',
            'stock_total' => 2,
            'price_per_block_centavos' => 10000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 5000,
            'deposit_centavos' => 0,
            'is_active' => true,
        ]);

        // Booking 1 reserves 2 paddles
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'Player One',
            'phone' => '09171110009',
            'rentals' => [['code' => $paddle->code, 'qty' => 2]],
        ])->assertStatus(201);

        // Overlapping Booking 2 requesting 1 paddle must be rejected (422)
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:30:00Z',
            'duration' => 60,
            'name' => 'Player Two',
            'phone' => '09171110010',
            'rentals' => [['code' => $paddle->code, 'qty' => 1]],
        ])->assertStatus(422);

        // Late fee check after grace (due at 01:00 UTC + 5m grace -> check at 01:10 UTC = 1 late block of 60m)
        $rental = BookingRental::firstOrFail();
        $rentalService = app(RentalService::class);
        $staff = User::factory()->staff()->create();

        $rentalService->issue($rental, $staff);
        $lateFee = $rentalService->computeLateFeeCentavos(
            $rental->fresh(),
            CarbonImmutable::parse('2026-01-13 01:10:00', 'UTC')
        );

        $this->assertSame(10000, $lateFee); // 2 items * 1 late block * 5000 centavos
    }

    public function test_criterion_7_and_8_extend_checks_occupancy_and_price_rule_changes_do_not_alter_existing_totals(): void
    {
        $staff = User::factory()->staff()->create();
        $service = app(BookingService::class);

        $first = $service->createBooking([
            'customer_name' => 'First',
            'customer_phone' => '09171110011',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        $second = $service->createBooking([
            'customer_name' => 'Blocking',
            'customer_phone' => '09171110012',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 01:30:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ], $staff);

        // Extending first by 30m fits in 01:00-01:30 free window -> succeeds & updates total
        $extended = $service->extend($first->fresh(), 30, $staff);
        $this->assertSame(45000, $extended->total_centavos);

        // Extending again collides with second at 01:30 -> rejected
        try {
            $service->extend($extended->fresh(), 30, $staff);
            $this->fail('Expected extend into occupied slot to throw.');
        } catch (SlotConflictException) {
            $this->addToAssertionCount(1);
        }

        // Changing price rule does not alter existing booking totals
        $savedFirstTotal = $extended->fresh()->total_centavos;
        $savedSecondTotal = $second->fresh()->total_centavos;

        PriceRule::factory()->create([
            'name' => 'Surge Rate',
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '06:00',
            'end_time' => '23:00',
            'price_per_hour_centavos' => 90000,
            'priority' => 99,
        ]);

        $this->assertSame($savedFirstTotal, $extended->fresh()->total_centavos);
        $this->assertSame($savedSecondTotal, $second->fresh()->total_centavos);
    }

    public function test_criterion_9_and_10_player_isolation_and_payment_proof_validation(): void
    {
        Storage::fake('local');

        $playerA = User::factory()->player()->create();
        $playerB = User::factory()->player()->create();

        $bookingA = app(BookingService::class)->createBooking([
            'customer_name' => $playerA->name,
            'customer_phone' => '09171110013',
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerA);

        $proofFile = UploadedFile::fake()->image('proof.png')->size(100);
        $this->actingAs($playerA)->post("/api/v1/bookings/{$bookingA->public_token}/payment", [
            'method' => PaymentMethod::Gcash->value,
            'reference' => 'GCASH-1',
            'proof' => $proofFile,
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $payment = Payment::firstOrFail();

        // Player B cannot access Player A's booking pass, proof file, customer CRM, or admin reports
        $this->actingAs($playerB)->getJson("/api/v1/bookings/{$bookingA->public_token}")->assertStatus(403);
        $this->actingAs($playerB)->get(route('payments.proof', $payment))->assertStatus(403);
        $this->actingAs($playerB)->get(route('front-desk.customers'))->assertStatus(403);
        $this->actingAs($playerB)->get(route('admin.reports'))->assertStatus(403);

        // Non-image/PDF or >5 MB proof rejected
        $bookingB = app(BookingService::class)->createBooking([
            'customer_name' => $playerB->name,
            'customer_phone' => '09171110014',
            'start_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerB);

        $badExe = UploadedFile::fake()->create('script.php', 50, 'application/x-httpd-php');
        $this->actingAs($playerB)->post("/api/v1/bookings/{$bookingB->public_token}/payment", [
            'method' => PaymentMethod::Maya->value,
            'reference' => 'BAD-1',
            'proof' => $badExe,
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $oversizedPng = UploadedFile::fake()->create('huge.png', 5200, 'image/png');
        $this->actingAs($playerB)->post("/api/v1/bookings/{$bookingB->public_token}/payment", [
            'method' => PaymentMethod::Maya->value,
            'reference' => 'BIG-1',
            'proof' => $oversizedPng,
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_criterion_11_utc_storage_and_manila_midnight_boundary_handling(): void
    {
        // Close 2026-01-13 Manila ONLY (not 2026-01-14 Manila)
        Closure::create(['court_id' => null, 'date' => '2026-01-13', 'reason' => 'Jan 13 Closure']);

        // 2026-01-13 22:00 Manila = 2026-01-13 14:00 UTC -> closed on 2026-01-13 Manila
        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T14:00:00Z',
            'duration' => 60,
            'name' => 'Late Night Jan 13',
            'phone' => '09171110015',
        ])->assertStatus(422);

        // Open OperatingHours early morning at 00:00-23:00 to test 00:00 Manila boundary (16:00 UTC prev day)
        OperatingHour::query()->where('day_of_week', 3)->update(['open_time' => '00:00', 'close_time' => '23:00']);

        // 2026-01-14 00:00 Manila (Wednesday) is STILL 2026-01-13 16:00 UTC!
        // Because Jan 14 Manila is NOT closed, it must be bookable and persisted as 16:00 UTC!
        $res = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T16:00:00Z',
            'duration' => 60,
            'name' => 'Midnight Manila Player',
            'phone' => '09171110016',
        ]);

        $res->assertStatus(201);
        $this->assertSame('2026-01-13T16:00:00+00:00', $res->json('start_at'));
        $this->assertSame('2026-01-14T00:00:00+08:00', $res->json('start_at_manila'));

        $rawDbStart = DB::table('bookings')
            ->where('public_token', $res->json('public_token'))
            ->value('start_at');

        $this->assertSame('2026-01-13 16:00:00', $rawDbStart);
    }
}
