<?php

namespace Tests\Feature;

use App\Contracts\PaymentGateway;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentRuleException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $player;

    private User $staff;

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

        $this->court = Court::factory()->create(['type' => CourtType::Indoor, 'sort_order' => 1]);
        $this->player = User::factory()->create();
        $this->staff = User::factory()->staff()->create();

        $this->travelTo(CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'));
    }

    private function createOnlineHold(): Booking
    {
        return app(BookingService::class)->createBooking([
            'customer_name' => $this->player->name,
            'customer_phone' => '09171234567',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $this->player);
    }

    public function test_submit_proof_stores_valid_image_or_pdf_on_private_local_disk_and_transitions_booking(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $booking = $this->createOnlineHold();
        $gateway = app(PaymentGateway::class);

        $imageProof = UploadedFile::fake()->image('gcash-receipt.jpg', 400, 400)->size(512);
        $payment = $gateway->submitProof(
            $booking,
            PaymentMethod::Gcash,
            30000,
            'GCASH-112233',
            $imageProof,
            $this->player
        );

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(PaymentMethod::Gcash, $payment->method);
        $this->assertSame('GCASH-112233', $payment->reference_no);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);

        $this->assertSame(BookingStatus::PendingVerification, $booking->fresh()->status);
        $this->assertTrue(
            AuditLog::where('subject_type', Payment::class)
                ->where('subject_id', $payment->id)
                ->where('action', 'payment.submitted')
                ->exists()
        );

        $pdfBooking = app(BookingService::class)->createBooking([
            'customer_name' => $this->player->name,
            'customer_phone' => '09171234567',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $this->player);

        $pdfProof = UploadedFile::fake()->create('bank-slip.pdf', 1024, 'application/pdf');
        $pdfPayment = $gateway->submitProof(
            $pdfBooking,
            PaymentMethod::Bank,
            30000,
            'BPI-445566',
            $pdfProof,
            $this->player
        );

        Storage::disk('local')->assertExists($pdfPayment->proof_path);
    }

    public function test_submit_proof_rejects_disallowed_mime_spoofed_extension_oversized_file_or_expired_hold(): void
    {
        Storage::fake('local');

        $booking = $this->createOnlineHold();
        $gateway = app(PaymentGateway::class);

        $disallowed = UploadedFile::fake()->create('payload.php', 10, 'text/x-php');
        try {
            $gateway->submitProof($booking, PaymentMethod::Gcash, 30000, 'REF-1', $disallowed, $this->player);
            $this->fail('Expected PaymentRuleException for disallowed MIME.');
        } catch (PaymentRuleException) {
            $this->addToAssertionCount(1);
        }

        $spoofedExtension = UploadedFile::fake()->create('fake-receipt.jpg', 10, 'text/plain');
        try {
            $gateway->submitProof($booking, PaymentMethod::Gcash, 30000, 'REF-2', $spoofedExtension, $this->player);
            $this->fail('Expected PaymentRuleException for spoofed extension.');
        } catch (PaymentRuleException) {
            $this->addToAssertionCount(1);
        }

        $oversized = UploadedFile::fake()->create('huge.pdf', 5121, 'application/pdf');
        try {
            $gateway->submitProof($booking, PaymentMethod::Gcash, 30000, 'REF-3', $oversized, $this->player);
            $this->fail('Expected PaymentRuleException for oversized proof.');
        } catch (PaymentRuleException) {
            $this->addToAssertionCount(1);
        }

        $this->travelTo(CarbonImmutable::parse('2026-01-13 00:31:00', 'UTC'));
        $validImage = UploadedFile::fake()->image('late.png', 200, 200)->size(100);
        try {
            $gateway->submitProof($booking->fresh(), PaymentMethod::Maya, 30000, 'MAYA-9', $validImage, $this->player);
            $this->fail('Expected PaymentRuleException for expired hold.');
        } catch (PaymentRuleException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(0, Payment::count());
    }

    public function test_verify_payment_confirms_booking_updates_paid_centavos_and_writes_audit_log(): void
    {
        Storage::fake('local');

        $booking = $this->createOnlineHold();
        $gateway = app(PaymentGateway::class);

        $payment = $gateway->submitProof(
            $booking,
            PaymentMethod::Maya,
            30000,
            'MAYA-777',
            UploadedFile::fake()->image('maya.png', 300, 300)->size(200),
            $this->player
        );

        $verified = $gateway->verify($payment, $this->staff, 'Matched Maya ref');

        $this->assertSame(PaymentStatus::Verified, $verified->status);
        $this->assertSame($this->staff->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);
        $this->assertSame('Matched Maya ref', $verified->note);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::Confirmed, $freshBooking->status);
        $this->assertNull($freshBooking->hold_expires_at);
        $this->assertSame(30000, $freshBooking->paid_centavos);
        $this->assertTrue(
            AuditLog::where('subject_type', Payment::class)
                ->where('subject_id', $payment->id)
                ->where('action', 'payment.verified')
                ->exists()
        );
    }

    public function test_reject_payment_returns_to_pending_payment_while_hold_active_or_expires_and_frees_slots(): void
    {
        Storage::fake('local');

        $gateway = app(PaymentGateway::class);
        $booking = $this->createOnlineHold();

        $payment = $gateway->submitProof(
            $booking,
            PaymentMethod::Gcash,
            30000,
            'GC-100',
            UploadedFile::fake()->image('blur.jpg', 200, 200)->size(100),
            $this->player
        );

        try {
            $gateway->reject($payment, $this->staff, '   ');
            $this->fail('Expected PaymentRuleException for empty rejection reason.');
        } catch (PaymentRuleException) {
            $this->addToAssertionCount(1);
        }

        $rejected = $gateway->reject($payment, $this->staff, 'Blurry screenshot');
        $this->assertSame(PaymentStatus::Rejected, $rejected->status);
        $this->assertSame('Blurry screenshot', $rejected->note);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
        $this->assertSame(2, $booking->fresh()->slots()->count());

        $payment2 = $gateway->submitProof(
            $booking->fresh(),
            PaymentMethod::Gcash,
            30000,
            'GC-101',
            UploadedFile::fake()->image('wrong-amt.jpg', 200, 200)->size(100),
            $this->player
        );

        $this->travelTo(CarbonImmutable::parse('2026-01-13 00:45:00', 'UTC'));
        $gateway->reject($payment2, $this->staff, 'Hold lapsed before recheck');

        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $booking->fresh()->slots()->count());
        $this->assertTrue(
            AuditLog::where('subject_type', Payment::class)
                ->where('subject_id', $payment2->id)
                ->where('action', 'payment.rejected')
                ->exists()
        );
    }

    public function test_record_manual_payment_and_refund_recalculate_paid_centavos_and_audit_log(): void
    {
        $gateway = app(PaymentGateway::class);
        $booking = $this->createOnlineHold();

        $recorded = $gateway->recordManualPayment(
            $booking,
            PaymentMethod::Cash,
            30000,
            'OR-501',
            $this->staff,
            'Paid at front desk'
        );

        $this->assertSame(PaymentStatus::Verified, $recorded->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNull($booking->fresh()->hold_expires_at);
        $this->assertSame(30000, $booking->fresh()->paid_centavos);
        $this->assertTrue(
            AuditLog::where('subject_type', Payment::class)
                ->where('subject_id', $recorded->id)
                ->where('action', 'payment.recorded')
                ->exists()
        );

        $refunded = $gateway->refund($recorded, $this->staff, 'Rainout refund');
        $this->assertSame(PaymentStatus::Refunded, $refunded->status);
        $this->assertSame('Rainout refund', $refunded->note);
        $this->assertSame(0, $booking->fresh()->paid_centavos);
        $this->assertTrue(
            AuditLog::where('subject_type', Payment::class)
                ->where('subject_id', $recorded->id)
                ->where('action', 'payment.refunded')
                ->exists()
        );
    }
}
