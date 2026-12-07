<?php

namespace App\Enums;

enum BookingRentalStatus: string
{
    case Reserved = 'reserved';
    case Out = 'out';
    case Returned = 'returned';
    case Late = 'late';
    case Lost = 'lost';
    case Damaged = 'damaged';

    public function holdsStock(): bool
    {
        return in_array($this, [self::Reserved, self::Out, self::Late], true);
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
