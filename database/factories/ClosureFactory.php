<?php

namespace Database\Factories;

use App\Models\Closure;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClosureFactory extends Factory
{
    protected $model = Closure::class;

    public function definition()
    {
        return [
            'date' => now()->addDays(fake()->numberBetween(1, 14))->toDateString(),
            'reason' => 'Maintenance',
            'court_id' => null,
        ];
    }
}
