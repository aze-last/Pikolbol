<?php

namespace Database\Factories;

use App\Models\RentalItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class RentalItemFactory extends Factory
{
    protected $model = RentalItem::class;

    public function definition()
    {
        return [
            'name' => 'Paddle '.fake()->unique()->numberBetween(1, 999),
            'stock_total' => 10,
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
            'deposit_centavos' => 10000,
            'is_active' => true,
        ];
    }
}
