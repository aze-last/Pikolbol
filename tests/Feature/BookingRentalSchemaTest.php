<?php

namespace Tests\Feature;

use App\Enums\BookingRentalStatus;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\RentalItem;
use Database\Seeders\DemoBookingsSeeder;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingRentalSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_rentals_table_has_expected_columns_and_enum_casts(): void
    {
        $this->assertTrue(Schema::hasColumns('booking_rentals', [
            'id',
            'booking_id',
            'rental_item_id',
            'customer_name',
            'customer_phone',
            'qty',
            'price_centavos',
            'deposit_centavos',
            'deposit_refunded_at',
            'start_at',
            'due_at',
            'status',
            'issued_at',
            'returned_at',
            'late_fee_centavos',
            'fee_waived',
            'charge_centavos',
            'note',
            'created_at',
            'updated_at',
        ]));

        $booking = Booking::factory()->create();
        $item = RentalItem::factory()->create(['name' => 'Pro Paddle', 'stock_total' => 8]);

        $rental = BookingRental::factory()->out()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $item->id,
            'qty' => 2,
            'price_centavos' => 10000,
            'deposit_centavos' => 20000,
        ]);

        $fresh = $rental->fresh();

        $this->assertSame(BookingRentalStatus::Out, $fresh->status);
        $this->assertSame(2, $fresh->qty);
        $this->assertSame(10000, $fresh->price_centavos);
        $this->assertFalse($fresh->fee_waived);
        $this->assertTrue($fresh->booking->is($booking));
        $this->assertTrue($fresh->rentalItem->is($item));
        $this->assertCount(1, $booking->rentals);
        $this->assertCount(1, $item->bookingRentals);
    }

    public function test_demo_bookings_seeder_idempotently_seeds_demo_rentals(): void
    {
        $this->seed(VenueSeeder::class);
        $this->seed(DemoBookingsSeeder::class);
        $this->seed(DemoBookingsSeeder::class);

        $walkIn = Booking::where('public_token', 'demo-walk-in-001')->firstOrFail();
        $this->assertSame(1, $walkIn->rentals()->count());
        $this->assertSame(BookingRentalStatus::Out, $walkIn->rentals()->firstOrFail()->status);

        $court2 = Booking::where('public_token', 'demo-court-2-002')->firstOrFail();
        $this->assertSame(1, $court2->rentals()->count());
        $this->assertSame(BookingRentalStatus::Reserved, $court2->rentals()->firstOrFail()->status);
    }
}
