<?php

namespace Database\Factories;

use App\Enums\BookingRentalStatus;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\RentalItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookingRental> */
class BookingRentalFactory extends Factory
{
    protected $model = BookingRental::class;

    public function definition(): array
    {
        $start = CarbonImmutable::now('UTC');

        return [
            'booking_id' => Booking::factory(),
            'rental_item_id' => RentalItem::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => '+639'.fake()->unique()->numerify('#########'),
            'qty' => 1,
            'price_centavos' => 5000,
            'deposit_centavos' => 10000,
            'deposit_refunded_at' => null,
            'start_at' => $start,
            'due_at' => $start->addHour(),
            'status' => BookingRentalStatus::Reserved,
            'issued_at' => null,
            'returned_at' => null,
            'late_fee_centavos' => 0,
            'fee_waived' => false,
            'charge_centavos' => null,
            'note' => null,
        ];
    }

    public function out(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingRentalStatus::Out,
            'issued_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    public function late(): static
    {
        return $this->state(fn (): array => [
            'status' => BookingRentalStatus::Late,
            'issued_at' => CarbonImmutable::now('UTC')->subHours(2),
            'due_at' => CarbonImmutable::now('UTC')->subMinutes(30),
            'late_fee_centavos' => 2500,
        ]);
    }
}
