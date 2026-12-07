<?php

namespace App\Models;

use Database\Factories\RentalItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active'])]
/** @use HasFactory<RentalItemFactory> */
class RentalItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'stock_total' => 'integer',
            'price_per_block_centavos' => 'integer',
            'block_minutes' => 'integer',
            'late_fee_per_block_centavos' => 'integer',
            'deposit_centavos' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
