<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['date', 'reason', 'court_id'])]
class Closure extends Model
{
    use HasFactory;

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
