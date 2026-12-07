<?php

namespace Database\Factories;

use App\Models\PriceRule;
use Illuminate\Database\Eloquent\Factories\Factory;

class PriceRuleFactory extends Factory
{
    protected $model = PriceRule::class;

    public function definition()
    {
        return [
            'name' => 'Peak Rate',
            'court_id' => null,
            'day_of_week' => null,
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour_centavos' => 45000,
            'priority' => 10,
        ];
    }
}
