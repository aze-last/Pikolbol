<?php

namespace App\Jobs;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\SettingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReleaseNoShowsJob implements ShouldQueue
{
    use Queueable;

    public function handle(BookingService $bookings, SettingService $settings): void
    {
        $grace = $settings->getInt('checkin_grace_minutes', 15);
        $cutoff = now('UTC')->subMinutes($grace);

        Booking::where('status', BookingStatus::Confirmed)
            ->where('start_at', '<=', $cutoff)
            ->get()
            ->each(function (Booking $booking) use ($bookings): void {
                $bookings->markNoShow($booking);
            });
    }
}
