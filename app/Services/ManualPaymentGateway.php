<?php

namespace App\Services;

use App\Contracts\Notifier;
use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentRuleException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ManualPaymentGateway implements PaymentGateway
{
    /** @var list<string> */
    private const ALLOWED_PROOF_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    private const MAX_PROOF_BYTES = 5 * 1024 * 1024;

    public function __construct(
        public AuditLogger $audit,
        public ?Notifier $notifier = null
    ) {}

    private function notifier(): Notifier
    {
        return $this->notifier ?? app(Notifier::class);
    }

    public function submitProof(
        Booking $booking,
        PaymentMethod $method,
        int $amountCentavos,
        ?string $referenceNo,
        ?UploadedFile $proofFile,
        ?User $actor = null,
    ): Payment {
        if ($amountCentavos <= 0) {
            throw new PaymentRuleException('Payment amount must be greater than zero.');
        }

        $trimmedRef = $referenceNo !== null ? trim($referenceNo) : null;
        if ($method !== PaymentMethod::Cash && ($trimmedRef === null || $trimmedRef === '') && $proofFile === null) {
            throw new PaymentRuleException('Please provide a reference number or upload payment proof.');
        }

        $storedProofPath = $this->validateAndStoreProof($booking, $proofFile);

        return DB::transaction(function () use ($booking, $method, $amountCentavos, $trimmedRef, $storedProofPath, $actor): Payment {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($lockedBooking->status, [BookingStatus::PendingPayment, BookingStatus::PendingVerification], true)) {
                throw new PaymentRuleException('Booking is not awaiting payment.');
            }

            if ($lockedBooking->hold_expires_at !== null && $lockedBooking->hold_expires_at->isPast()) {
                throw new PaymentRuleException('Booking hold has expired.');
            }

            $beforeBooking = ['status' => $lockedBooking->status->value];

            $payment = Payment::create([
                'booking_id' => $lockedBooking->id,
                'method' => $method,
                'amount_centavos' => $amountCentavos,
                'reference_no' => $trimmedRef !== '' ? $trimmedRef : null,
                'proof_path' => $storedProofPath,
                'status' => PaymentStatus::Pending,
                'verified_by' => null,
                'verified_at' => null,
                'note' => null,
            ]);

            $lockedBooking->status = BookingStatus::PendingVerification;
            $lockedBooking->save();

            $this->audit->log($actor, 'payment.submitted', $payment, $beforeBooking, [
                'booking_status' => $lockedBooking->status->value,
                'payment_status' => $payment->status->value,
                'method' => $payment->method->value,
                'amount_centavos' => $payment->amount_centavos,
            ]);

            return $payment->fresh(['booking']);
        });
    }

    public function recordManualPayment(
        Booking $booking,
        PaymentMethod $method,
        int $amountCentavos,
        ?string $referenceNo,
        User $staff,
        ?string $note = null,
    ): Payment {
        if ($amountCentavos <= 0) {
            throw new PaymentRuleException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($booking, $method, $amountCentavos, $referenceNo, $staff, $note): Payment {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $lockedBooking->status->holdsSlots() && $lockedBooking->status !== BookingStatus::Completed) {
                throw new PaymentRuleException('Cannot record payment for a cancelled or expired booking.');
            }

            $before = [
                'booking_status' => $lockedBooking->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
            ];

            $trimmedRef = $referenceNo !== null ? trim($referenceNo) : null;
            $trimmedNote = $note !== null ? trim($note) : null;

            $payment = Payment::create([
                'booking_id' => $lockedBooking->id,
                'method' => $method,
                'amount_centavos' => $amountCentavos,
                'reference_no' => $trimmedRef !== '' ? $trimmedRef : null,
                'proof_path' => null,
                'status' => PaymentStatus::Verified,
                'verified_by' => $staff->id,
                'verified_at' => now('UTC'),
                'note' => $trimmedNote !== '' ? $trimmedNote : null,
            ]);

            if (in_array($lockedBooking->status, [BookingStatus::PendingPayment, BookingStatus::PendingVerification], true)) {
                $lockedBooking->status = BookingStatus::Confirmed;
                $lockedBooking->hold_expires_at = null;
            }

            $this->recalculatePaidCentavos($lockedBooking);

            if ($lockedBooking->balanceDueCentavos() <= 0) {
                $lockedBooking->rentals()->whereNull('payment_id')->update(['payment_id' => $payment->id]);
            }

            $this->audit->log($staff, 'payment.recorded', $payment, $before, [
                'booking_status' => $lockedBooking->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
                'payment_status' => $payment->status->value,
            ]);

            return $payment->fresh(['booking', 'verifier']);
        });
    }

    public function verify(Payment $payment, User $staff, ?string $note = null): Payment
    {
        $verified = DB::transaction(function () use ($payment, $staff, $note): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw new PaymentRuleException('Only pending payments can be verified.');
            }

            if (! $lockedBooking->status->holdsSlots()) {
                throw new PaymentRuleException('Cannot verify payment because the booking no longer holds its slots.');
            }

            $before = [
                'payment_status' => $lockedPayment->status->value,
                'booking_status' => $lockedBooking->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
            ];

            $trimmedNote = $note !== null ? trim($note) : null;

            $lockedPayment->status = PaymentStatus::Verified;
            $lockedPayment->verified_by = $staff->id;
            $lockedPayment->verified_at = now('UTC');
            if ($trimmedNote !== null && $trimmedNote !== '') {
                $lockedPayment->note = $trimmedNote;
            }
            $lockedPayment->save();

            if (in_array($lockedBooking->status, [BookingStatus::PendingPayment, BookingStatus::PendingVerification], true)) {
                $lockedBooking->status = BookingStatus::Confirmed;
                $lockedBooking->hold_expires_at = null;
            }

            $this->recalculatePaidCentavos($lockedBooking);

            if ($lockedBooking->balanceDueCentavos() <= 0) {
                $lockedBooking->rentals()->whereNull('payment_id')->update(['payment_id' => $lockedPayment->id]);
            }

            $this->audit->log($staff, 'payment.verified', $lockedPayment, $before, [
                'payment_status' => $lockedPayment->status->value,
                'booking_status' => $lockedBooking->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
            ]);

            return $lockedPayment->fresh(['booking', 'verifier']);
        });

        if ($verified->booking !== null) {
            $this->notifier()->paymentVerified($verified->booking, $verified);
        }

        return $verified;
    }

    public function reject(Payment $payment, User $staff, string $reason): Payment
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new PaymentRuleException('A rejection reason is required.');
        }

        $rejected = DB::transaction(function () use ($payment, $staff, $trimmedReason): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw new PaymentRuleException('Only pending payments can be rejected.');
            }

            $before = [
                'payment_status' => $lockedPayment->status->value,
                'booking_status' => $lockedBooking->status->value,
            ];

            $lockedPayment->status = PaymentStatus::Rejected;
            $lockedPayment->verified_by = $staff->id;
            $lockedPayment->verified_at = now('UTC');
            $lockedPayment->note = $trimmedReason;
            $lockedPayment->save();

            $hasOtherPending = Payment::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('id', '!=', $lockedPayment->id)
                ->where('status', PaymentStatus::Pending)
                ->exists();

            if (! $hasOtherPending && $lockedBooking->status === BookingStatus::PendingVerification) {
                if ($lockedBooking->hold_expires_at !== null && $lockedBooking->hold_expires_at->isFuture()) {
                    $lockedBooking->status = BookingStatus::PendingPayment;
                    $lockedBooking->save();
                } else {
                    $lockedBooking->status = BookingStatus::Expired;
                    $lockedBooking->save();
                    $lockedBooking->slots()->delete();
                }
            }

            $this->audit->log($staff, 'payment.rejected', $lockedPayment, $before, [
                'payment_status' => $lockedPayment->status->value,
                'booking_status' => $lockedBooking->status->value,
                'reason' => $trimmedReason,
            ]);

            return $lockedPayment->fresh(['booking', 'verifier']);
        });

        if ($rejected->booking !== null) {
            $this->notifier()->paymentRejected($rejected->booking, $rejected, $trimmedReason);
        }

        return $rejected;
    }

    public function refund(Payment $payment, User $staff, string $reason): Payment
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new PaymentRuleException('A refund reason is required.');
        }

        return DB::transaction(function () use ($payment, $staff, $trimmedReason): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($lockedPayment->booking_id);

            if ($lockedPayment->status !== PaymentStatus::Verified) {
                throw new PaymentRuleException('Only verified payments can be refunded.');
            }

            $before = [
                'payment_status' => $lockedPayment->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
            ];

            $lockedPayment->status = PaymentStatus::Refunded;
            $lockedPayment->note = $trimmedReason;
            $lockedPayment->save();

            $this->recalculatePaidCentavos($lockedBooking);

            $this->audit->log($staff, 'payment.refunded', $lockedPayment, $before, [
                'payment_status' => $lockedPayment->status->value,
                'paid_centavos' => $lockedBooking->paid_centavos,
                'reason' => $trimmedReason,
            ]);

            return $lockedPayment->fresh(['booking', 'verifier']);
        });
    }

    private function validateAndStoreProof(Booking $booking, ?UploadedFile $proofFile): ?string
    {
        if ($proofFile === null) {
            return null;
        }

        if (! $proofFile->isValid()) {
            throw new PaymentRuleException('Uploaded proof file failed to upload cleanly.');
        }

        $size = (int) $proofFile->getSize();
        if ($size <= 0 || $size > self::MAX_PROOF_BYTES) {
            throw new PaymentRuleException('Payment proof must be 5 MB or smaller.');
        }

        $mime = strtolower((string) $proofFile->getMimeType());
        if (! in_array($mime, self::ALLOWED_PROOF_MIMES, true)) {
            throw new PaymentRuleException('Payment proof must be an image (JPG, PNG, WEBP) or PDF.');
        }

        $stored = $proofFile->store("payment-proofs/{$booking->id}", 'local');
        if ($stored === false) {
            throw new PaymentRuleException('Unable to store payment proof.');
        }

        return $stored;
    }

    private function recalculatePaidCentavos(Booking $booking): void
    {
        $booking->paid_centavos = (int) Payment::query()
            ->where('booking_id', $booking->id)
            ->where('status', PaymentStatus::Verified)
            ->sum('amount_centavos');
        $booking->save();
    }
}
