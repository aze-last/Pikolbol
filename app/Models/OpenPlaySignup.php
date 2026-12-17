<?php

namespace App\Models;

use App\Enums\OpenPlaySignupStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['session_id', 'user_id', 'guest_name', 'guest_phone', 'guest_skill_level', 'status', 'payment_id', 'paid_centavos'])]
class OpenPlaySignup extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OpenPlaySignupStatus::class,
            'paid_centavos' => 'integer',
            'guest_skill_level' => 'decimal:1',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(OpenPlaySession::class, 'session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
