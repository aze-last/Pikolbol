<?php

namespace Tests\Feature\Api;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerBookingContractTest extends TestCase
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
            'venue_name' => 'Pikolbol Club',
            'venue_address' => 'Metro Manila',
            'venue_contact' => '+639170000001',
            'payment_instructions' => 'Send via GCash and upload proof.',
            'cancellation_policy_text' => 'Free cancel up to 2h before.',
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

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    /**
     * @param  array<mixed>  $payload
     */
    private function assertNoSequentialIdsExposed(array $payload): void
    {
        array_walk_recursive($payload, function ($value, $key): void {
            $this->assertNotContains(
                $key,
                ['id', 'court_id', 'booking_id', 'user_id', 'rental_item_id', 'payment_id'],
                "Sequential ID key [{$key}] must not be exposed in public API responses."
            );
        });
    }

    public function test_get_venue_returns_public_hours_branding_rules_and_rentals_without_internal_ids(): void
    {
        SiteSetting::query()->updateOrCreate(['key' => 'announcement_banner'], ['value' => 'Summer Cup open!']);
        RentalItem::factory()->create([
            'name' => 'Carbon Paddle',
            'stock_total' => 6,
            'price_per_block_centavos' => 15000,
            'block_minutes' => 60,
            'deposit_centavos' => 20000,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/venue');

        $response->assertOk()
            ->assertJsonPath('venue.name', 'Pikolbol Club')
            ->assertJsonPath('branding.announcement_banner', 'Summer Cup open!')
            ->assertJsonPath('rental_items.0.code', 'carbon-paddle')
            ->assertJsonPath('rental_items.0.price_per_block_centavos', 15000)
            ->assertJsonCount(7, 'operating_hours');

        $this->assertNoSequentialIdsExposed($response->json());
    }

    public function test_get_availability_groups_periods_computes_first_available_and_completes_under_budget_for_ten_courts(): void
    {
        foreach (range(1, 8) as $index) {
            Court::create([
                'name' => "Indoor {$index}",
                'type' => CourtType::Indoor,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        foreach (range(9, 10) as $index) {
            Court::create([
                'name' => "Outdoor {$index}",
                'type' => CourtType::Outdoor,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }

        PriceRule::factory()->create([
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour_centavos' => 45000,
            'name' => 'Prime Evening',
            'priority' => 10,
        ]);

        $startedAt = microtime(true);

        $response = $this->getJson('/api/v1/availability?date=2026-01-13&duration=60&preference=indoor');

        $elapsedSeconds = microtime(true) - $startedAt;

        $response->assertOk()
            ->assertJsonPath('date', '2026-01-13')
            ->assertJsonPath('duration_minutes', 60)
            ->assertJsonPath('preference', 'indoor')
            ->assertJsonStructure([
                'date',
                'duration_minutes',
                'preference',
                'first_available' => ['start_at', 'start_at_manila', 'end_at_manila', 'label', 'price_centavos'],
                'periods' => [
                    'morning',
                    'afternoon',
                    'evening',
                ],
                'rental_items',
            ]);

        $this->assertLessThan(1.5, $elapsedSeconds, 'Availability for 10 courts must execute in under 1.5 seconds.');
        $this->assertSame('06:00', substr($response->json('first_available.start_at_manila'), 11, 5));
        $this->assertSame(30000, $response->json('periods.morning.0.price_centavos'));
        $this->assertSame(45000, $response->json('periods.evening.0.price_centavos'));
        $this->assertSame(8, $response->json('periods.morning.0.available_courts_count'));
        $this->assertNoSequentialIdsExposed($response->json());

        // Venue closure returns empty periods & null first_available
        Closure::create([
            'court_id' => null,
            'date' => '2026-01-14',
            'reason' => 'Maintenance',
        ]);

        $closedResponse = $this->getJson('/api/v1/availability?date=2026-01-14&duration=60&preference=any');
        $closedResponse->assertOk()
            ->assertJsonPath('first_available', null)
            ->assertJsonCount(0, 'periods.morning')
            ->assertJsonCount(0, 'periods.afternoon')
            ->assertJsonCount(0, 'periods.evening');

        // Invalid duration returns 422
        $this->getJson('/api/v1/availability?date=2026-01-13&duration=45')->assertStatus(422);
    }

    public function test_post_hold_get_pass_submit_payment_and_cancel_workflow(): void
    {
        Storage::fake('local');

        $court1 = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $paddle = RentalItem::factory()->create([
            'name' => 'Carbon Paddle',
            'stock_total' => 3,
            'price_per_block_centavos' => 10000,
            'block_minutes' => 60,
            'deposit_centavos' => 0,
            'is_active' => true,
        ]);

        // 08:00 AM Manila = 00:00 UTC on 2026-01-13
        $holdResponse = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'preference' => 'indoor',
            'name' => 'Mia Santos',
            'phone' => '09171234567',
            'rentals' => [
                ['code' => $paddle->code, 'qty' => 2],
            ],
        ]);

        $holdResponse->assertStatus(201)
            ->assertJsonPath('status', 'pending_payment')
            ->assertJsonPath('customer_phone', '+639171234567')
            ->assertJsonPath('court.name', 'Court 1')
            ->assertJsonPath('breakdown.court_centavos', 30000)
            ->assertJsonPath('breakdown.rentals_centavos', 20000)
            ->assertJsonPath('breakdown.total_centavos', 50000);

        $token = $holdResponse->json('public_token');
        $this->assertGreaterThanOrEqual(32, strlen($token));
        $this->assertNoSequentialIdsExposed($holdResponse->json());

        // Second hold for same sole court conflicts (409) and suggests nearest_times
        $conflictResponse = $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'preference' => 'indoor',
            'name' => 'Juan Cruz',
            'phone' => '09179876543',
        ]);

        $conflictResponse->assertStatus(409)
            ->assertJsonStructure(['message', 'nearest_times']);
        $this->assertNotEmpty($conflictResponse->json('nearest_times'));

        // GET booking pass by public_token
        $passResponse = $this->getJson("/api/v1/bookings/{$token}");
        $passResponse->assertOk()
            ->assertJsonPath('public_token', $token)
            ->assertJsonPath('status', 'pending_payment')
            ->assertJsonPath('can_cancel', true)
            ->assertJsonPath('rentals.0.code', $paddle->code)
            ->assertJsonPath('rentals.0.qty', 2);
        $this->assertNoSequentialIdsExposed($passResponse->json());

        // POST payment proof
        $proof = UploadedFile::fake()->image('gcash-receipt.png', 400, 700)->size(200);
        $payResponse = $this->post("/api/v1/bookings/{$token}/payment", [
            'method' => 'gcash',
            'reference' => 'GCASH-881122',
            'proof' => $proof,
        ], ['Accept' => 'application/json']);

        $payResponse->assertStatus(201)
            ->assertJsonPath('booking_status', 'pending_verification')
            ->assertJsonPath('payment_status', 'pending_verification');
        $this->assertNoSequentialIdsExposed($payResponse->json());

        // POST cancel before cutoff succeeds & releases slots
        $cancelResponse = $this->postJson("/api/v1/bookings/{$token}/cancel", [
            'reason' => 'Rain delay',
        ]);

        $cancelResponse->assertOk()
            ->assertJsonPath('status', 'cancelled');

        $booking = Booking::where('public_token', $token)->firstOrFail();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertCount(0, $booking->slots);
        $this->assertTrue(AuditLog::where('action', 'booking.cancelled')->where('subject_id', $booking->id)->exists());
    }

    public function test_authenticated_player_cannot_view_another_players_booking_pass_via_public_token(): void
    {
        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $playerA = User::factory()->player()->create();
        $playerB = User::factory()->player()->create();

        $bookingA = app(BookingService::class)->createBooking([
            'customer_name' => $playerA->name,
            'customer_phone' => '09171111111',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerA);

        $this->actingAs($playerB)
            ->getJson("/api/v1/bookings/{$bookingA->public_token}")
            ->assertStatus(403);

        $this->actingAs($playerB)
            ->postJson("/api/v1/bookings/{$bookingA->public_token}/cancel")
            ->assertStatus(403);
    }

    public function test_public_endpoints_are_rate_limited(): void
    {
        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/holds', [
                'start_at' => '2026-01-13T00:00:00Z',
                'duration' => 60,
                'name' => 'Rate Tester',
                'phone' => 'bad-phone',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/holds', [
            'start_at' => '2026-01-13T00:00:00Z',
            'duration' => 60,
            'name' => 'Rate Tester',
            'phone' => 'bad-phone',
        ])->assertStatus(429);
    }

    public function test_public_payment_rejects_amount_exceeding_outstanding_balance(): void
    {
        Storage::fake('local');
        Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Overpay Tester',
            'customer_phone' => '09171234567',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        $proof = UploadedFile::fake()->image('receipt.png', 300, 500);

        $this->post("/api/v1/bookings/{$booking->public_token}/payment", [
            'method' => 'gcash',
            'amount_centavos' => $booking->total_centavos + 1000,
            'proof' => $proof,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('balance_centavos', $booking->total_centavos);

        $this->assertSame(0, $booking->payments()->count());
    }
}
