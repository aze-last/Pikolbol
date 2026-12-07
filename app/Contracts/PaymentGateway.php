<?php

namespace App\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;

interface PaymentGateway
{
    public function submitProof(
        Booking $booking,
        PaymentMethod $method,
        int $amountCentavos,
        ?string $referenceNo,
        ?UploadedFile $proofFile,
        ?User $actor = null,
    ): Payment;

    public function recordManualPayment(
        Booking $booking,
        PaymentMethod $method,
        int $amountCentavos,
        ?string $referenceNo,
        User $staff,
        ?string $note = null,
    ): Payment;

    public function verify(Payment $payment, User $staff, ?string $note = null): Payment;

    public function reject(Payment $payment, User $staff, string $reason): Payment;

    public function refund(Payment $payment, User $staff, string $reason): Payment;
}
