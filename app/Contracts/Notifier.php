<?php

namespace App\Contracts;

use App\Models\Booking;
use App\Models\Payment;

interface Notifier
{
    public function bookingCreated(Booking $booking): void;

    public function paymentVerified(Booking $booking, Payment $payment): void;

    public function paymentRejected(Booking $booking, Payment $payment, string $reason): void;

    public function holdExpiringSoon(Booking $booking): void;

    public function bookingCancelled(Booking $booking, ?string $reason = null): void;

    public function bookingMoved(Booking $booking): void;

    public function bookingReminder(Booking $booking): void;
}
