<?php

namespace Tests\Feature;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\RentalRuleException;
use App\Livewire\Customer\BookingPass;
use App\Livewire\FrontDesk\RentalsBoard;
use App\Livewire\FrontDesk\Today;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OpenPlaySignup;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Models\User;
use App\Services\ManualPaymentGateway;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LateGearAddonAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_late_gear_addon_after_payment_updates_balance_and_stays_confirmed(): void
    {
        $this->seed(VenueSeeder::class);
        $player = User::factory()->player()->create();
        $staff = User::factory()->staff()->create();
        $court = Court::query()->firstOrFail();
        $paddle = RentalItem::query()->where('code', 'carbon-paddle')->firstOrFail();

        $startUtc = CarbonImmutable::now('UTC')->subMinutes(15);
        $endUtc = CarbonImmutable::now('UTC')->addMinutes(75);

        $booking = Booking::factory()->create([
            'user_id' => $player->id,
            'court_id' => $court->id,
            'start_at' => $startUtc,
            'end_at' => $endUtc,
            'status' => BookingStatus::Confirmed,
            'total_centavos' => 30000,
            'paid_centavos' => 30000,
        ]);

        Payment::factory()->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Cash,
            'amount_centavos' => 30000,
            'status' => PaymentStatus::Verified,
            'verified_by' => $staff->id,
            'verified_at' => CarbonImmutable::now('UTC'),
        ]);

        $this->assertSame(0, $booking->fresh()->balanceDueCentavos());

        // Customer adds 1 paddle via /bookings/{token}
        Livewire::actingAs($player)
            ->test(BookingPass::class, ['token' => $booking->public_token])
            ->call('toggleAddGearPanel')
            ->set('addGearItemId', $paddle->id)
            ->set('addGearQty', 1)
            ->call('addLateGear')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $addon = $booking->rentals()->firstOrFail();
        $this->assertNotNull($addon->added_at);
        $this->assertSame($player->id, $addon->added_by);
        $this->assertNull($addon->payment_id);
        $this->assertSame(BookingRentalStatus::Reserved, $addon->status);

        // Remaining 75 min rounded up to 60-min blocks = 2 blocks * 5000 = 10000
        $this->assertSame(10000, $addon->price_centavos);
        $this->assertSame(40000, $booking->total_centavos);
        $this->assertSame(10000, $booking->balanceDueCentavos());
        $this->assertTrue(AuditLog::query()->where('action', 'rental.addon_added')->exists());

        // Front Desk Today shows gear strip + Add-on badge + one-tap Hand over / Return
        Livewire::actingAs($staff)
            ->test(Today::class)
            ->assertSee('Carbon Paddle')
            ->assertSee('Add-on')
            ->assertSee('Unpaid')
            ->call('handOverRental', $addon->id)
            ->call('returnRental', $addon->id);

        $this->assertSame(BookingRentalStatus::Returned, $addon->fresh()->status);

        // Record second payment for the add-on balance
        app(ManualPaymentGateway::class)->recordManualPayment($booking, PaymentMethod::Cash, 10000, 'ADDON-1', $staff);
        $this->assertSame(0, $booking->fresh()->balanceDueCentavos());
        $this->assertNotNull($addon->fresh()->payment_id);
    }

    public function test_late_gear_addon_rejects_after_end_at_and_insufficient_stock(): void
    {
        $this->seed(VenueSeeder::class);
        $court = Court::query()->firstOrFail();
        $paddle = RentalItem::query()->where('code', 'carbon-paddle')->firstOrFail();
        $paddle->update(['stock_total' => 2]);

        $rentals = app(RentalService::class);

        $activeBooking = Booking::factory()->create([
            'court_id' => $court->id,
            'start_at' => CarbonImmutable::now('UTC')->subMinutes(10),
            'end_at' => CarbonImmutable::now('UTC')->addMinutes(50),
            'status' => BookingStatus::Confirmed,
        ]);

        // Stock race / excess qty rejected with "Only N ... left"
        try {
            $rentals->attachLateAddon($paddle, $activeBooking, 3);
            $this->fail('Expected RentalRuleException for insufficient stock.');
        } catch (RentalRuleException $e) {
            $this->assertStringContainsString('Only 2', $e->getMessage());
        }

        // Ended booking rejected
        $endedBooking = Booking::factory()->create([
            'court_id' => $court->id,
            'start_at' => CarbonImmutable::now('UTC')->subHours(2),
            'end_at' => CarbonImmutable::now('UTC')->subMinutes(5),
            'status' => BookingStatus::Confirmed,
        ]);

        $this->expectException(RentalRuleException::class);
        $this->expectExceptionMessage('ended');
        $rentals->attachLateAddon($paddle, $endedBooking, 1);
    }

    public function test_rentals_board_polls_every_10s_and_shows_addon_counter(): void
    {
        $this->seed(VenueSeeder::class);
        $staff = User::factory()->staff()->create();
        $court = Court::query()->firstOrFail();
        $paddle = RentalItem::query()->where('code', 'carbon-paddle')->firstOrFail();

        $booking = Booking::factory()->create([
            'court_id' => $court->id,
            'start_at' => CarbonImmutable::now('UTC')->subMinutes(10),
            'end_at' => CarbonImmutable::now('UTC')->addMinutes(50),
            'status' => BookingStatus::Confirmed,
        ]);

        app(RentalService::class)->attachLateAddon($paddle, $booking, 1);

        Livewire::actingAs($staff)
            ->test(RentalsBoard::class)
            ->assertSee('wire:poll.10s', false)
            ->assertSee('1 late gear add-on waiting for hand-over');
    }

    public function test_public_pages_endpoints_and_wire_snapshots_never_leak_customer_pii(): void
    {
        $this->seed(VenueSeeder::class);
        $court = Court::query()->firstOrFail();
        $secretPlayer = User::factory()->player()->create([
            'name' => 'Zara Mendoza',
            'phone' => '+639179876543',
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $secretPlayer->id,
            'court_id' => $court->id,
            'customer_name' => 'Zara Mendoza',
            'customer_phone' => '+639179876543',
            'start_at' => CarbonImmutable::now('UTC')->subMinutes(10),
            'end_at' => CarbonImmutable::now('UTC')->addMinutes(50),
            'status' => BookingStatus::Confirmed,
        ]);

        $session = OpenPlaySession::query()->create([
            'court_id' => $court->id,
            'title' => 'Friday Night Mixer',
            'start_at' => CarbonImmutable::now('UTC')->addHours(2),
            'end_at' => CarbonImmutable::now('UTC')->addHours(4),
            'max_players' => 8,
            'price_per_player_centavos' => 25000,
            'status' => OpenPlaySessionStatus::Scheduled,
        ]);

        OpenPlaySignup::query()->create([
            'session_id' => $session->id,
            'user_id' => $secretPlayer->id,
            'status' => OpenPlaySignupStatus::Joined,
            'show_name_in_open_play' => false,
        ]);

        $piiNeedles = ['Zara', 'Mendoza', '9179876543', $booking->public_token];

        $publicUrls = [
            '/',
            '/book',
            '/open-play',
            '/find-booking',
            '/venue',
            '/privacy',
            '/terms',
            '/api/v1/venue',
            '/api/v1/availability?date='.CarbonImmutable::now('Asia/Manila')->format('Y-m-d').'&duration=60',
        ];

        foreach ($publicUrls as $url) {
            $res = $this->get($url)->assertOk();
            $body = (string) $res->getContent();
            foreach ($piiNeedles as $needle) {
                $this->assertStringNotContainsString($needle, $body, "Leaked [{$needle}] on {$url}");
            }

            if (preg_match_all('/wire:snapshot="([^"]+)"/', $body, $matches)) {
                foreach ($matches[1] as $encoded) {
                    $decoded = html_entity_decode($encoded, ENT_QUOTES, 'UTF-8');
                    foreach ($piiNeedles as $needle) {
                        $this->assertStringNotContainsString($needle, $decoded, "Leaked [{$needle}] in wire:snapshot on {$url}");
                    }
                }
            }
        }

        // Pass & Pay pages must include noindex
        $this->get(route('customer.pass', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get(route('customer.pay', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
