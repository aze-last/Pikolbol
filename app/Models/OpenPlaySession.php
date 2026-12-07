<?php

namespace App\Models;

use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'court_id', 'booking_id', 'start_at', 'end_at', 'max_players', 'min_skill', 'max_skill', 'price_per_player_centavos', 'status', 'notes'])]
class OpenPlaySession extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'max_players' => 'integer',
            'min_skill' => 'float',
            'max_skill' => 'float',
            'price_per_player_centavos' => 'integer',
            'status' => OpenPlaySessionStatus::class,
        ];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function signups(): HasMany
    {
        return $this->hasMany(OpenPlaySignup::class, 'session_id');
    }

    public function spotsTaken(): int
    {
        return $this->signups()
            ->whereIn('status', [
                OpenPlaySignupStatus::Joined->value,
                OpenPlaySignupStatus::Attended->value,
                OpenPlaySignupStatus::NoShow->value,
            ])
            ->count();
    }

    public function spotsLeft(): int
    {
        return max(0, $this->max_players - $this->spotsTaken());
    }

    public function skillRangeLabel(): string
    {
        if ($this->min_skill === null && $this->max_skill === null) {
            return 'All levels';
        }

        if ($this->min_skill !== null && $this->max_skill !== null) {
            return number_format($this->min_skill, 1).' – '.number_format($this->max_skill, 1);
        }

        if ($this->min_skill !== null) {
            return number_format($this->min_skill, 1).'+';
        }

        return 'Up to '.number_format((float) $this->max_skill, 1);
    }
}
