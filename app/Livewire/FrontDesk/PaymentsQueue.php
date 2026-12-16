<?php

namespace App\Livewire\FrontDesk;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentRuleException;
use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class PaymentsQueue extends Component
{
    use WithPagination;

    public string $statusFilter = 'pending';

    public string $search = '';

    public ?int $previewPaymentId = null;

    public ?int $rejectingPaymentId = null;

    public string $rejectReason = '';

    public ?int $refundingPaymentId = null;

    public string $refundReason = '';

    public ?string $queueError = null;

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaff();
    }

    public function openProofModal(int $paymentId): void
    {
        $this->authorizeStaff();
        Payment::findOrFail($paymentId);
        $this->previewPaymentId = $paymentId;
    }

    public function closeProofModal(): void
    {
        $this->previewPaymentId = null;
    }

    public function verifyPayment(int $paymentId, PaymentGateway $gateway): void
    {
        $this->authorizeStaff();

        $payment = Payment::findOrFail($paymentId);
        Gate::authorize('verify', $payment);

        try {
            $gateway->verify($payment, auth()->user());
        } catch (PaymentRuleException $e) {
            $this->queueError = $e->getMessage();

            return;
        }

        $this->queueError = null;
        if ($this->previewPaymentId === $paymentId) {
            $this->previewPaymentId = null;
        }

        session()->flash('status', 'Payment verified and booking confirmed.');
    }

    public function startReject(int $paymentId): void
    {
        $this->authorizeStaff();
        Payment::findOrFail($paymentId);

        $this->rejectingPaymentId = $paymentId;
        $this->rejectReason = '';
        $this->queueError = null;
        $this->resetValidation('rejectReason');
    }

    public function cancelReject(): void
    {
        $this->rejectingPaymentId = null;
        $this->rejectReason = '';
        $this->resetValidation('rejectReason');
    }

    public function confirmReject(PaymentGateway $gateway): void
    {
        $this->authorizeStaff();

        $this->validate([
            'rejectReason' => 'required|string|max:255',
        ]);

        abort_if($this->rejectingPaymentId === null, 404);

        $payment = Payment::findOrFail((int) $this->rejectingPaymentId);
        Gate::authorize('reject', $payment);

        try {
            $gateway->reject($payment, auth()->user(), $this->rejectReason);
        } catch (PaymentRuleException $e) {
            $this->queueError = $e->getMessage();

            return;
        }

        $this->cancelReject();
        session()->flash('status', 'Payment rejected.');
    }

    public function startRefund(int $paymentId): void
    {
        $this->authorizeStaff();
        Payment::findOrFail($paymentId);

        $this->refundingPaymentId = $paymentId;
        $this->refundReason = '';
        $this->queueError = null;
        $this->resetValidation('refundReason');
    }

    public function cancelRefund(): void
    {
        $this->refundingPaymentId = null;
        $this->refundReason = '';
        $this->resetValidation('refundReason');
    }

    public function confirmRefund(PaymentGateway $gateway): void
    {
        $this->authorizeStaff();

        $this->validate([
            'refundReason' => 'required|string|max:255',
        ]);

        abort_if($this->refundingPaymentId === null, 404);

        $payment = Payment::findOrFail((int) $this->refundingPaymentId);
        Gate::authorize('refund', $payment);

        try {
            $gateway->refund($payment, auth()->user(), $this->refundReason);
        } catch (PaymentRuleException $e) {
            $this->queueError = $e->getMessage();

            return;
        }

        $this->cancelRefund();
        session()->flash('status', 'Payment refunded.');
    }

    public function render(): View
    {
        $query = Payment::query()
            ->with(['booking.court', 'verifier']);

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search !== '') {
            $term = trim($this->search);
            $query->where(function ($sub) use ($term): void {
                $sub->where('reference_no', 'like', "%{$term}%")
                    ->orWhereHas('booking', function ($bookingQuery) use ($term): void {
                        $bookingQuery->where('customer_name', 'like', "%{$term}%")
                            ->orWhere('customer_phone', 'like', "%{$term}%")
                            ->orWhere('public_token', 'like', "%{$term}%");
                    });
            });
        }

        $payments = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(25);

        $pendingCount = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->count();

        $previewPayment = $this->previewPaymentId !== null
            ? Payment::with(['booking.court', 'verifier'])->find($this->previewPaymentId)
            : null;

        return view('livewire.front-desk.payments-queue', [
            'payments' => $payments,
            'pendingCount' => $pendingCount,
            'previewPayment' => $previewPayment,
        ]);
    }
}
