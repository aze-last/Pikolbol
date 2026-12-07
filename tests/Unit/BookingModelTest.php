<?php

namespace Tests\Unit;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_enums_match_spec_values(): void
    {
        self::assertSame('pending_payment', BookingStatus::PendingPayment->value);
        self::assertSame('pending_verification', BookingStatus::PendingVerification->value);
        self::assertSame('confirmed', BookingStatus::Confirmed->value);
        self::assertSame('checked_in', BookingStatus::CheckedIn->value);
        self::assertSame('completed', BookingStatus::Completed->value);
        self::assertSame('cancelled', BookingStatus::Cancelled->value);
        self::assertSame('no_show', BookingStatus::NoShow->value);
        self::assertSame('expired', BookingStatus::Expired->value);

        self::assertSame('online', BookingSource::Online->value);
        self::assertSame('staff', BookingSource::Staff->value);
    }

    public function test_booking_model_has_fillable_attributes_and_casts(): void
    {
        $booking = new Booking;

        $this->assertContains('user_id', $booking->getFillable());
        $this->assertContains('public_token', $booking->getFillable());
        $this->assertContains('customer_name', $booking->getFillable());
        $this->assertContains('customer_phone', $booking->getFillable());
        $this->assertContains('court_id', $booking->getFillable());
        $this->assertContains('start_at', $booking->getFillable());
        $this->assertContains('end_at', $booking->getFillable());
        $this->assertContains('status', $booking->getFillable());
        $this->assertContains('source', $booking->getFillable());
        $this->assertContains('total_centavos', $booking->getFillable());
        $this->assertContains('paid_centavos', $booking->getFillable());
        $this->assertContains('notes', $booking->getFillable());
        $this->assertContains('hold_expires_at', $booking->getFillable());
        $this->assertContains('checked_in_at', $booking->getFillable());
        $this->assertContains('cancelled_at', $booking->getFillable());
        $this->assertContains('cancel_reason', $booking->getFillable());

        $booking = Booking::factory()->create();

        self::assertGreaterThanOrEqual(32, strlen($booking->public_token));
        $this->assertIsInt($booking->total_centavos);
        $this->assertInstanceOf(Carbon::class, $booking->start_at);
        $this->assertInstanceOf(Carbon::class, $booking->end_at);
        $this->assertInstanceOf(BookingStatus::class, $booking->status);
        $this->assertInstanceOf(BookingSource::class, $booking->source);
    }

    public function test_booking_is_hold_active_and_relations(): void
    {
        // Pending booking with future hold_expires_at -> isHoldActive() true
        $futureBooking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'hold_expires_at' => now()->addHours(1),
        ]);
        self::assertTrue($futureBooking->isHoldActive());

        // Pending booking with past hold_expires_at -> isHoldActive() false
        $pastBooking = Booking::factory()->create([
            'status' => BookingStatus::PendingPayment,
            'hold_expires_at' => now()->subHours(1),
        ]);
        self::assertFalse($pastBooking->isHoldActive());

        // Confirmed -> isHoldActive() false
        $confirmedBooking = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
        ]);
        self::assertFalse($confirmedBooking->isHoldActive());

        // Assert relations resolve cleanly
        self::assertNotNull($confirmedBooking->court());
        self::assertNotNull($confirmedBooking->user());
        self::assertNotNull($confirmedBooking->slots());
    }
}
