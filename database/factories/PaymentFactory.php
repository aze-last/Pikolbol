<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'method' => PaymentMethod::Gcash,
            'amount_centavos' => 30000,
            'reference_no' => 'REF-'.fake()->unique()->numerify('######'),
            'proof_path' => null,
            'status' => PaymentStatus::Pending,
            'verified_by' => null,
            'verified_at' => null,
            'note' => null,
        ];
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Verified,
            'verified_by' => $verifier?->id ?? User::factory()->staff(),
            'verified_at' => CarbonImmutable::now('UTC'),
        ]);
    }

    public function rejected(?User $verifier = null, string $reason = 'Unreadable receipt'): static
    {
        return $this->state(fn (): array => [
            'status' => PaymentStatus::Rejected,
            'verified_by' => $verifier?->id ?? User::factory()->staff(),
            'verified_at' => CarbonImmutable::now('UTC'),
            'note' => $reason,
        ]);
    }
}
