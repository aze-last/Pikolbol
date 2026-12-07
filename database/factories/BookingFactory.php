<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $start = CarbonImmutable::now('UTC')->addDay()->setTime(10, 0);

        return [
            'user_id' => null,
            'public_token' => fn (): string => Str::random(40),
            'customer_name' => fake()->name(),
            'customer_phone' => '+639'.fake()->unique()->numerify('#########'),
            'court_id' => Court::factory(),
            'start_at' => $start,
            'end_at' => $start->addHour(),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Staff,
            'total_centavos' => 30000,
            'paid_centavos' => 30000,
            'notes' => null,
            'hold_expires_at' => null,
            'checked_in_at' => null,
            'cancelled_at' => null,
            'cancel_reason' => null,
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(['status' => BookingStatus::PendingPayment]);
    }

    public function confirmed(): static
    {
        return $this->state(['status' => BookingStatus::Confirmed]);
    }

    public function checkedIn(): static
    {
        return $this->state(['status' => BookingStatus::CheckedIn]);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => BookingStatus::Cancelled]);
    }

    public function noShow(): static
    {
        return $this->state(['status' => BookingStatus::NoShow]);
    }

    public function expired(): static
    {
        return $this->state(['status' => BookingStatus::Expired]);
    }

    public function online(): static
    {
        return $this->state(['source' => BookingSource::Online]);
    }
}
