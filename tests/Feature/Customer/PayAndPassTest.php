<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Livewire\Customer\BookingPass;
use App\Livewire\Customer\PayBooking;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PayAndPassTest extends TestCase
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
            'venue_name' => 'Pikolbol Club',
            'venue_address' => 'BGC Metro Manila',
            'payment_instructions' => 'Send to GCash 09170000001 and upload proof.',
            'cancellation_policy_text' => 'Free cancellation up to 2 hours before start.',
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

        $this->court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_pay_screen_uploads_proof_and_transitions_to_pending_verification(): void
    {
        Storage::fake('local');

        $playerA = User::factory()->player()->create();
        $playerB = User::factory()->player()->create();

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => $playerA->name,
            'customer_phone' => '09171111111',
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerA);

        $this->actingAs($playerB)
            ->get(route('customer.pay', ['token' => $booking->public_token]))
            ->assertStatus(403);

        $this->actingAs($playerA)
            ->get(route('customer.pay', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSeeLivewire(PayBooking::class)
            ->assertSee('Pay within')
            ->assertSee('09170000001');

        $badFile = UploadedFile::fake()->create('exploit.php', 50, 'application/x-httpd-php');
        Livewire::actingAs($playerA)->test(PayBooking::class, ['token' => $booking->public_token])
            ->set('method', PaymentMethod::Gcash->value)
            ->set('referenceNo', 'GCASH-111')
            ->set('proof', $badFile)
            ->call('submit')
            ->assertHasErrors(['proof']);

        $validProof = UploadedFile::fake()->image('receipt.png', 300, 600)->size(120);
        Livewire::actingAs($playerA)->test(PayBooking::class, ['token' => $booking->public_token])
            ->set('method', PaymentMethod::Gcash->value)
            ->set('referenceNo', 'GCASH-999')
            ->set('proof', $validProof)
            ->call('submit')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::PendingVerification, $booking->status);
        $this->assertCount(1, Payment::where('booking_id', $booking->id)->get());
    }

    public function test_booking_pass_renders_qr_ics_calendar_move_and_cutoff_enforced_cancel(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Guest Pass',
            'customer_phone' => '09172222222',
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        $this->get(route('customer.pass', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSeeLivewire(BookingPass::class)
            ->assertSee('Court 1')
            ->assertSee('Check-in QR code')
            ->assertSee('Add to calendar')
            ->assertSee('Get directions')
            ->assertSee('Share');

        // .ics download
        $ics = $this->get(route('customer.ics', ['token' => $booking->public_token]));
        $ics->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $ics->headers->get('content-type'));
        $ics->assertSee('BEGIN:VCALENDAR', false)
            ->assertSee('SUMMARY:Pikolbol Club', false)
            ->assertSee('Court 1', false);

        // Move booking forward by 1 hour (02:00 UTC)
        $newStartIso = CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC')->toIso8601String();
        Livewire::test(BookingPass::class, ['token' => $booking->public_token])
            ->call('openMovePanel')
            ->set('moveStartAt', $newStartIso)
            ->call('confirmMove')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame('2026-01-13 02:00:00', $booking->start_at->utc()->format('Y-m-d H:i:s'));

        // Inside 2h cutoff: cancel rejected
        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));
        Livewire::test(BookingPass::class, ['token' => $booking->public_token])
            ->set('cancelReason', 'Too late test')
            ->call('confirmCancel')
            ->assertSee('cutoff');

        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);

        // Travel back before cutoff -> cancel succeeds & releases slots
        $this->travelTo(CarbonImmutable::parse('2026-01-12 10:00:00', 'UTC'));
        Livewire::test(BookingPass::class, ['token' => $booking->public_token])
            ->set('cancelReason', 'Changed plans')
            ->call('confirmCancel')
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertCount(0, BookingSlot::where('booking_id', $booking->id)->get());
    }

    public function test_pay_screen_displays_and_serves_venue_payment_qr_from_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $qrFile = UploadedFile::fake()->image('venue-qr.png', 300, 300);
        $qrPath = $qrFile->store('payment-qr', 'local');
        Setting::updateOrCreate(['key' => 'payment_qr_path'], ['value' => $qrPath]);

        $player = User::factory()->player()->create();
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09173333333',
            'start_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);

        $this->actingAs($player)
            ->get(route('customer.pay', ['token' => $booking->public_token]))
            ->assertOk()
            ->assertSee('Venue payment QR')
            ->assertSee('Save QR')
            ->assertSee(route('customer.payment-qr'), false);

        $this->get(route('customer.payment-qr'))
            ->assertOk();

        $download = $this->get(route('customer.payment-qr', ['download' => 1]));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));
    }
}
