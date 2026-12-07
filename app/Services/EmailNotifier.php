<?php

namespace App\Services;

use App\Contracts\Notifier;
use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

class EmailNotifier implements Notifier
{
    public function bookingCreated(Booking $booking): void
    {
        $this->send(
            $booking,
            'booking_created',
            'Court hold created',
            'Your court hold is active. Complete payment before the hold timer ends to lock it in.'
        );
    }

    public function paymentVerified(Booking $booking, Payment $payment): void
    {
        $this->send(
            $booking,
            'payment_verified',
            'Booking confirmed!',
            'We verified your payment. Your court is confirmed and your pass QR is ready for check-in.',
            $payment->note
        );
    }

    public function paymentRejected(Booking $booking, Payment $payment, string $reason): void
    {
        $this->send(
            $booking,
            'payment_rejected',
            'Payment proof needs a re-upload',
            'Front desk could not verify your payment proof. Please submit a clearer screenshot before your hold expires.',
            $reason
        );
    }

    public function holdExpiringSoon(Booking $booking): void
    {
        $this->send(
            $booking,
            'hold_expiring',
            'Your court hold expires soon',
            'Less than 10 minutes remain on your court hold. Upload your payment proof now to keep your slot.'
        );
    }

    public function bookingCancelled(Booking $booking, ?string $reason = null): void
    {
        $this->send(
            $booking,
            'booking_cancelled',
            'Booking cancelled',
            'Your court booking has been cancelled and the reserved slots were released.',
            $reason
        );
    }

    public function bookingMoved(Booking $booking): void
    {
        $this->send(
            $booking,
            'booking_moved',
            'Booking schedule updated',
            'Your booking time or court was updated. Check your booking pass for the latest details.'
        );
    }

    public function bookingReminder(Booking $booking): void
    {
        $this->send(
            $booking,
            'reminder_2h',
            'See you on court in 2 hours!',
            'Friendly reminder for your upcoming pickleball session. Bring your pass QR for quick check-in.'
        );
    }

    private function send(
        Booking $booking,
        string $eventType,
        string $headline,
        string $messageLine,
        ?string $detailNote = null
    ): void {
        $booking->loadMissing(['user', 'court']);
        $email = trim((string) ($booking->user?->email ?? ''));

        if ($email === '') {
            return;
        }

        Mail::to($email)->queue(new BookingNotificationMail(
            booking: $booking,
            eventType: $eventType,
            headline: $headline,
            messageLine: $messageLine,
            detailNote: $detailNote,
        ));
    }
}
