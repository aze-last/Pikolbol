<?php

namespace Database\Factories;

use App\Enums\CourtType;
use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourtFactory extends Factory
{
    protected $model = Court::class;

    public function definition(): array
    {
        return [
            'name' => 'Court '.fake()->unique()->numberBetween(1, 999),
            'type' => fake()->randomElement([CourtType::Indoor, CourtType::Outdoor]),
            'surface' => 'Acrylic',
            'notes' => null,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }

    public function indoor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CourtType::Indoor,
        ]);
    }

    public function outdoor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CourtType::Outdoor,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
