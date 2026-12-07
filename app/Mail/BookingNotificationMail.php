<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $eventType,
        public string $headline,
        public string $messageLine,
        public ?string $detailNote = null,
    ) {}

    public function envelope(): Envelope
    {
        $startManila = $this->booking->start_at->toImmutable()->setTimezone('Asia/Manila')->format('M j, g:i A');

        return new Envelope(
            subject: "{$this->headline} ({$startManila})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-notification',
        );
    }
}
