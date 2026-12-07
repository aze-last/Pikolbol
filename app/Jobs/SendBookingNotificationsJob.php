<?php

namespace App\Jobs;

use App\Contracts\Notifier;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBookingNotificationsJob implements ShouldQueue
{
    use Queueable;

    public function handle(Notifier $notifier): void
    {
        $nowUtc = now('UTC');

        // 1. Hold expiring soon (within 10 minutes, not yet alerted)
        Booking::query()
            ->with(['user', 'court'])
            ->where('status', BookingStatus::PendingPayment)
            ->whereNull('hold_reminder_sent_at')
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '>', $nowUtc)
            ->where('hold_expires_at', '<=', $nowUtc->copy()->addMinutes(10))
            ->get()
            ->each(function (Booking $booking) use ($notifier, $nowUtc): void {
                $notifier->holdExpiringSoon($booking);
                $booking->hold_reminder_sent_at = $nowUtc;
                $booking->save();
            });

        // 2. Two-hour pre-start reminder (confirmed bookings within 2 hours, not yet reminded)
        Booking::query()
            ->with(['user', 'court'])
            ->where('status', BookingStatus::Confirmed)
            ->whereNull('reminder_sent_at')
            ->where('start_at', '>', $nowUtc)
            ->where('start_at', '<=', $nowUtc->copy()->addHours(2))
            ->get()
            ->each(function (Booking $booking) use ($notifier, $nowUtc): void {
                $notifier->bookingReminder($booking);
                $booking->reminder_sent_at = $nowUtc;
                $booking->save();
            });
    }
}
