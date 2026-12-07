<?php

namespace App\Enums;

enum OpenPlaySignupStatus: string
{
    case Joined = 'joined';
    case Cancelled = 'cancelled';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Joined => 'Joined',
            self::Cancelled => 'Cancelled',
            self::Attended => 'Attended',
            self::NoShow => 'No show',
        };
    }

    public function occupiesSpot(): bool
    {
        return in_array($this, [self::Joined, self::Attended, self::NoShow], true);
    }
}
