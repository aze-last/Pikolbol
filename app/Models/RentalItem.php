<?php

namespace App\Models;

use Database\Factories\RentalItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'code', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active'])]
/** @use HasFactory<RentalItemFactory> */
class RentalItem extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        parent::booted();

        static::creating(function (RentalItem $item): void {
            if (! empty($item->code)) {
                return;
            }

            $base = Str::slug((string) $item->name) ?: 'rental-item';
            $candidate = $base;
            $suffix = 2;

            while (static::query()->where('code', $candidate)->exists()) {
                $candidate = "{$base}-{$suffix}";
                $suffix++;
            }

            $item->code = $candidate;
        });
    }

    public function bookingRentals(): HasMany
    {
        return $this->hasMany(BookingRental::class);
    }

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
