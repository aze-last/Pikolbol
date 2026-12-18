<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'public_token', 'customer_name', 'customer_phone', 'court_id', 'start_at', 'end_at', 'status', 'source', 'total_centavos', 'paid_centavos', 'notes', 'hold_expires_at', 'checked_in_at', 'cancelled_at', 'reminder_sent_at', 'hold_reminder_sent_at', 'cancel_reason'])]
class Booking extends Model
{
    use HasFactory;

    /** @use HasFactory<BookingFactory> */
    protected static function booted(): void
    {
        parent::booted();

        static::creating(function ($booking) {
            if (empty($booking->public_token)) {
                $booking->public_token = (string) Str::ulid().Str::random(14);
            }
        });
    }

    public function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'hold_reminder_sent_at' => 'datetime',
            'total_centavos' => 'integer',
            'paid_centavos' => 'integer',
            'status' => BookingStatus::class,
            'source' => BookingSource::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(BookingRental::class);
    }

    public function isHoldActive(): bool
    {
        return $this->status === BookingStatus::PendingPayment && $this->hold_expires_at !== null && $this->hold_expires_at->isFuture();
    }

    public function verifiedPaidCentavos(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments
                ->where('status', PaymentStatus::Verified)
                ->sum('amount_centavos');
        }

        return (int) $this->payments()
            ->where('status', PaymentStatus::Verified)
            ->sum('amount_centavos');
    }

    public function balanceDueCentavos(): int
    {
        return max(0, (int) $this->total_centavos - $this->verifiedPaidCentavos());
    }
}
