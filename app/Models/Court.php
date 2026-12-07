<?php

namespace App\Models;

use App\Enums\CourtType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order'])]
class Court extends Model
{
    use HasFactory;

    public function closures(): HasMany
    {
        return $this->hasMany(Closure::class);
    }

    public function priceRules(): HasMany
    {
        return $this->hasMany(PriceRule::class);
    }

    protected function casts(): array
    {
        return [
            'type' => CourtType::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
