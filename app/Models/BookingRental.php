<?php

namespace App\Models;

use App\Enums\BookingRentalStatus;
use Database\Factories\BookingRentalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'rental_item_id',
    'customer_name',
    'customer_phone',
    'qty',
    'price_centavos',
    'deposit_centavos',
    'deposit_refunded_at',
    'start_at',
    'added_at',
    'added_by',
    'payment_id',
    'due_at',
    'status',
    'issued_at',
    'returned_at',
    'late_fee_centavos',
    'fee_waived',
    'charge_centavos',
    'note',
])]
class BookingRental extends Model
{
    /** @use HasFactory<BookingRentalFactory> */
    use HasFactory;

    public function casts(): array
    {
        return [
            'qty' => 'integer',
            'price_centavos' => 'integer',
            'deposit_centavos' => 'integer',
            'late_fee_centavos' => 'integer',
            'charge_centavos' => 'integer',
            'fee_waived' => 'boolean',
            'status' => BookingRentalStatus::class,
            'start_at' => 'datetime',
            'added_at' => 'datetime',
            'due_at' => 'datetime',
            'issued_at' => 'datetime',
            'returned_at' => 'datetime',
            'deposit_refunded_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function rentalItem(): BelongsTo
    {
        return $this->belongsTo(RentalItem::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
