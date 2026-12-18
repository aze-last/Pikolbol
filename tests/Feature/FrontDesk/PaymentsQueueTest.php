<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Livewire\FrontDesk\Calendar;
use App\Livewire\FrontDesk\PaymentsQueue;
use App\Models\AuditLog;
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
use Livewire\Livewire;
use Tests\TestCase;

class PaymentsQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    private User $player;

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

        $this->court = Court::factory()->create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1]);
        $this->player = User::factory()->create();
        $this->staff = User::factory()->staff()->create(['is_active' => true]);
        $this->admin = User::factory()->admin()->create(['is_active' => true]);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'));
    }

    public function test_only_active_staff_and_admin_can_access_payments_queue_and_nav_link_is_present(): void
    {
        $inactiveStaff = User::factory()->staff()->create(['is_active' => false]);

        $this->get(route('front-desk.payments'))->assertRedirect('/staff/login');
        $this->actingAs($this->player)->get(route('front-desk.payments'))->assertStatus(403);
        $this->actingAs($inactiveStaff)->get(route('front-desk.payments'))->assertStatus(403);

        $this->actingAs($this->staff)
            ->get(route('front-desk.payments'))
            ->assertOk()
            ->assertSeeLivewire(PaymentsQueue::class)
            ->assertSee(route('front-desk.payments'), false)
            ->assertSee('wire:poll.15s', false)
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false)
            ->assertSee('tabular-nums', false)
            ->assertSee('No pending payments');

        $this->actingAs($this->admin)
            ->get(route('front-desk.payments'))
            ->assertOk();
    }

    public function test_staff_can_view_proof_modal_verify_reject_and_refund_payments(): void
    {
        Storage::fake('local');

        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Ana Cruz',
            'customer_phone' => '09171234567',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $this->player);

        $booking->update(['status' => BookingStatus::PendingVerification]);
        $proofPath = UploadedFile::fake()->image('gcash.png', 300, 300)->store("payment-proofs/{$booking->id}", 'local');

        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Gcash,
            'amount_centavos' => 30000,
            'reference_no' => 'GCASH-888111',
            'proof_path' => $proofPath,
            'status' => PaymentStatus::Pending,
        ]);

        Livewire::actingAs($this->staff)->test(PaymentsQueue::class)
            ->assertSee('Ana Cruz')
            ->assertSee('GCASH-888111')
            ->assertSee('300.00')
            ->call('openProofModal', $payment->id)
            ->assertSet('previewPaymentId', $payment->id)
            ->assertSee('100dvh', false)
            ->assertSee(route('payments.proof', $payment), false)
            ->call('closeProofModal')
            ->assertSet('previewPaymentId', null)
            ->call('startReject', $payment->id)
            ->set('rejectReason', '')
            ->call('confirmReject')
            ->assertHasErrors(['rejectReason']);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        Livewire::actingAs($this->staff)->test(PaymentsQueue::class)
            ->call('startReject', $payment->id)
            ->set('rejectReason', 'Reference unreadable')
            ->call('confirmReject')
            ->assertHasNoErrors();

        $this->assertSame(PaymentStatus::Rejected, $payment->fresh()->status);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);

        $booking->update(['status' => BookingStatus::PendingVerification]);
        $payment2 = Payment::factory()->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Maya,
            'amount_centavos' => 30000,
            'reference_no' => 'MAYA-999222',
            'proof_path' => $proofPath,
            'status' => PaymentStatus::Pending,
        ]);

        Livewire::actingAs($this->staff)->test(PaymentsQueue::class)
            ->call('verifyPayment', $payment2->id)
            ->assertHasNoErrors();

        $this->assertSame(PaymentStatus::Verified, $payment2->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(30000, $booking->fresh()->paid_centavos);

        Livewire::actingAs($this->staff)->test(PaymentsQueue::class)
            ->set('statusFilter', 'verified')
            ->assertSee('MAYA-999222')
            ->call('startRefund', $payment2->id)
            ->set('refundReason', '')
            ->call('confirmRefund')
            ->assertHasErrors(['refundReason'])
            ->set('refundReason', 'Customer requested refund')
            ->call('confirmRefund')
            ->assertHasNoErrors();

        $this->assertSame(PaymentStatus::Refunded, $payment2->fresh()->status);
        $this->assertSame(0, $booking->fresh()->paid_centavos);
        $this->assertTrue(AuditLog::where('subject_type', Payment::class)->where('subject_id', $payment2->id)->where('action', 'payment.refunded')->exists());
    }

    public function test_calendar_drawer_supports_booking_query_param_and_manual_payment_recording(): void
    {
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Carlo Reyes',
            'customer_phone' => '09178887777',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $this->player);

        $this->actingAs($this->staff)
            ->get(route('front-desk.calendar', ['booking' => $booking->id]))
            ->assertOk()
            ->assertSee('Carlo Reyes')
            ->assertSee('Record Payment');

        Livewire::actingAs($this->staff)
            ->withQueryParams(['booking' => $booking->id])
            ->test(Calendar::class)
            ->assertSet('selectedBookingId', $booking->id)
            ->set('paymentMethod', PaymentMethod::Cash->value)
            ->set('paymentAmountPesos', '300.00')
            ->set('paymentReferenceNo', 'OR-4401')
            ->set('paymentNote', 'Cash paid at desk')
            ->call('recordPayment')
            ->assertHasNoErrors()
            ->assertSee('OR-4401');

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(30000, $booking->fresh()->paid_centavos);
        $this->assertSame(1, $booking->payments()->count());
    }
}
