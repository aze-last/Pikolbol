<?php

namespace App\Livewire\Customer;

use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\PaymentRuleException;
use App\Models\Booking;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.customer')]
class PayBooking extends Component
{
    use WithFileUploads;

    public string $token = '';

    public string $method = 'gcash';

    public string $referenceNo = '';

    /** @var TemporaryUploadedFile|null */
    public $proof = null;

    public string $paymentError = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->loadAuthorizedBooking();
    }

    private function loadAuthorizedBooking(): Booking
    {
        $booking = Booking::query()
            ->with(['court', 'rentals.rentalItem'])
            ->where('public_token', $this->token)
            ->firstOrFail();

        if (auth()->check() && ! auth()->user()->isStaffOrAdmin() && $booking->user_id !== auth()->id()) {
            abort(403);
        }

        return $booking;
    }

    public function setMethod(string $method): void
    {
        if (in_array($method, [PaymentMethod::Gcash->value, PaymentMethod::Maya->value, PaymentMethod::Bank->value], true)) {
            $this->method = $method;
        }
    }

    public function submit(PaymentGateway $gateway): void
    {
        $booking = $this->loadAuthorizedBooking();
        $this->paymentError = '';

        $validated = $this->validate([
            'method' => ['required', Rule::in([
                PaymentMethod::Gcash->value,
                PaymentMethod::Maya->value,
                PaymentMethod::Bank->value,
            ])],
            'referenceNo' => ['nullable', 'string', 'max:120'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'proof.required' => 'Please attach a screenshot or PDF of your payment.',
            'proof.mimes' => 'Proof must be a JPG, PNG, or PDF file.',
            'proof.max' => 'Proof file must not exceed 5 MB.',
        ]);

        $amountDue = max(0, $booking->total_centavos - $booking->paid_centavos);
        if ($amountDue <= 0) {
            $this->paymentError = 'This booking is already paid.';

            return;
        }

        try {
            $gateway->submitProof(
                booking: $booking,
                method: PaymentMethod::from($validated['method']),
                amountCentavos: $amountDue,
                referenceNo: $validated['referenceNo'] ?? null,
                proofFile: $this->proof,
                actor: auth()->user(),
            );

            $this->redirectRoute('customer.pass', [
                'token' => $booking->public_token,
                'celebrate' => 1,
            ], navigate: false);
        } catch (PaymentRuleException $e) {
            $this->paymentError = $e->getMessage();
        }
    }

    public function render(SettingService $settings): View
    {
        $booking = $this->loadAuthorizedBooking();

        $amountDueCentavos = max(0, $booking->total_centavos - $booking->paid_centavos);
        $holdExpiresIso = $booking->hold_expires_at?->toImmutable()->utc()->toIso8601String();
        $holdTotalSeconds = max(60, $settings->getInt('payment_hold_minutes', 30) * 60);
        $secondsLeft = $booking->hold_expires_at !== null
            ? max(0, (int) now('UTC')->diffInSeconds($booking->hold_expires_at, false))
            : 0;

        $qrPath = trim((string) $settings->get('payment_qr_path', ''));
        $hasQr = $qrPath !== '' && (Storage::disk('local')->exists($qrPath) || Storage::disk('public')->exists($qrPath));
        $venueQrUrl = $hasQr ? route('customer.payment-qr') : null;

        return view('livewire.customer.pay-booking', [
            'booking' => $booking,
            'amountDueCentavos' => $amountDueCentavos,
            'amountCopyText' => number_format($amountDueCentavos / 100, 2, '.', ''),
            'holdExpiresIso' => $holdExpiresIso,
            'holdTotalSeconds' => $holdTotalSeconds,
            'secondsLeft' => $secondsLeft,
            'venueQrUrl' => $venueQrUrl,
            'paymentInstructions' => (string) $settings->get('payment_instructions', 'Send payment and upload your screenshot.'),
            'cancelPolicyText' => (string) $settings->get('cancellation_policy_text', 'Free cancellation up to 2 hours before start.'),
            'isExpiredOrClosed' => in_array($booking->status, [BookingStatus::Expired, BookingStatus::Cancelled, BookingStatus::NoShow], true),
        ])->layoutData(['robotsMeta' => 'noindex, nofollow'])->title(app(SiteSettingService::class)->pageTitle('Pay for Booking'));
    }
}
