<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ExpirePendingHoldsJob implements ShouldQueue
{
    use Queueable;

    public function handle(BookingService $bookings): void
    {
        $pendingBookings = Booking::where('status', BookingStatus::PendingPayment)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now('UTC'))
            ->get();

        $pendingBookings->each(function (Booking $booking) use ($bookings): void {
            try {
                $bookings->expireHold($booking);
            } catch (BookingRuleException $e) {
                Log::warning("Could not expire hold for booking {$booking->id}: {$e->getMessage()}");
            }
        });
    }
}
