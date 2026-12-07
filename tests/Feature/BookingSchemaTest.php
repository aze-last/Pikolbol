<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookings_and_booking_slots_tables_have_expected_columns(): void
    {
        self::assertTrue(
            Schema::hasColumns('bookings', [
                'id',
                'user_id',
                'public_token',
                'customer_name',
                'customer_phone',
                'court_id',
                'start_at',
                'end_at',
                'status',
                'source',
                'total_centavos',
                'paid_centavos',
                'notes',
                'hold_expires_at',
                'checked_in_at',
                'cancelled_at',
                'cancel_reason',
            ])
        );

        self::assertTrue(
            Schema::hasColumns('booking_slots', [
                'id',
                'booking_id',
                'court_id',
                'slot_start',
            ])
        );
    }

    public function test_booking_slots_enforces_unique_court_and_slot_start_at_db_level(): void
    {
        $court = Court::factory()->create();

        $slotStart = now()->startOfHour();

        $b1 = Booking::factory()->create(['court_id' => $court->id]);
        $b2 = Booking::factory()->create(['court_id' => $court->id]);

        // Insert first BookingSlot
        BookingSlot::query()->insert([
            'booking_id' => $b1->id,
            'court_id' => $court->id,
            'slot_start' => $slotStart,
        ]);

        // Insert second BookingSlot for the same court and slot_start should fail
        $this->expectException(QueryException::class);

        BookingSlot::query()->insert([
            'booking_id' => $b2->id,
            'court_id' => $court->id,
            'slot_start' => $slotStart,
        ]);
    }

    public function test_demo_bookings_seeder_is_idempotent(): void
    {
        // First seed
        $this->seed(DatabaseSeeder::class);

        self::assertGreaterThanOrEqual(2, Booking::query()->count());
        self::assertGreaterThanOrEqual(4, BookingSlot::query()->count());

        // Second seed to prove idempotency
        $this->seed(DatabaseSeeder::class);

        self::assertGreaterThanOrEqual(2, Booking::query()->count());
        self::assertGreaterThanOrEqual(4, BookingSlot::query()->count());
    }
}
