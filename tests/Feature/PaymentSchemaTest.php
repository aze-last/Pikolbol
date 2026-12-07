<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DemoBookingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_table_has_expected_columns_and_enum_casts(): void
    {
        $this->assertTrue(Schema::hasColumns('payments', [
            'id',
            'booking_id',
            'method',
            'amount_centavos',
            'reference_no',
            'proof_path',
            'status',
            'verified_by',
            'verified_at',
            'note',
            'created_at',
            'updated_at',
        ]));

        $verifier = User::factory()->staff()->create();
        $booking = Booking::factory()->pendingPayment()->create([
            'total_centavos' => 45000,
            'paid_centavos' => 0,
        ]);

        $payment = Payment::factory()->verified($verifier)->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Gcash,
            'amount_centavos' => 45000,
            'reference_no' => 'GCASH-998877',
            'proof_path' => 'payment-proofs/1/receipt.jpg',
        ]);

        $fresh = $payment->fresh();

        $this->assertSame(PaymentMethod::Gcash, $fresh->method);
        $this->assertSame(PaymentStatus::Verified, $fresh->status);
        $this->assertSame(45000, $fresh->amount_centavos);
        $this->assertNotNull($fresh->verified_at);
        $this->assertTrue($fresh->booking->is($booking));
        $this->assertTrue($fresh->verifier->is($verifier));
        $this->assertCount(1, $booking->payments);
    }

    public function test_demo_bookings_seeder_idempotently_seeds_pending_verification_payment(): void
    {
        $this->seed(DemoBookingsSeeder::class);
        $this->seed(DemoBookingsSeeder::class);

        $this->assertSame(1, Booking::where('public_token', 'demo-pending-verify-003')->count());
        $pendingBooking = Booking::where('public_token', 'demo-pending-verify-003')->firstOrFail();

        $this->assertSame(1, Payment::where('booking_id', $pendingBooking->id)->count());
        $payment = Payment::where('booking_id', $pendingBooking->id)->firstOrFail();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(PaymentMethod::Gcash, $payment->method);
    }
}
