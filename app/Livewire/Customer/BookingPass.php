<?php

namespace App\Livewire\Customer;

use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\CustomerAvailabilityService;
use App\Services\SettingService;
use App\Support\QrSvg;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.customer')]
#[Title('Booking Pass — Pikolbol')]
class BookingPass extends Component
{
    public string $token = '';

    public bool $showCelebration = false;

    public bool $showMovePanel = false;

    public bool $showCancelPanel = false;

    public string $moveDate = '';

    public string $moveStartAt = '';

    public string $cancelReason = '';

    public string $actionError = '';

    public string $actionMessage = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $booking = $this->loadAuthorizedBooking();

        $this->showCelebration = request()->boolean('celebrate')
            || in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true);

        $this->moveDate = $booking->start_at->toImmutable()->setTimezone('Asia/Manila')->format('Y-m-d');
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

    public function dismissCelebration(): void
    {
        $this->showCelebration = false;
    }

    public function openMovePanel(): void
    {
        $this->actionError = '';
        $this->actionMessage = '';
        $this->showCancelPanel = false;
        $this->showMovePanel = ! $this->showMovePanel;
    }

    public function openCancelPanel(): void
    {
        $this->actionError = '';
        $this->actionMessage = '';
        $this->showMovePanel = false;
        $this->showCancelPanel = ! $this->showCancelPanel;
    }

    public function confirmMove(BookingService $bookingService): void
    {
        $booking = $this->loadAuthorizedBooking();
        $this->actionError = '';
        $this->actionMessage = '';

        if ($this->moveStartAt === '') {
            $this->actionError = 'Please select a new time slot.';

            return;
        }

        try {
            $newStartUtc = CarbonImmutable::parse($this->moveStartAt)->utc();
            $bookingService->move(
                booking: $booking,
                targetCourt: null,
                newStartUtc: $newStartUtc,
                actor: auth()->user(),
                viaPublicToken: true,
            );

            $this->showMovePanel = false;
            $this->moveStartAt = '';
            $this->actionMessage = 'Booking moved to your new time.';
        } catch (SlotConflictException) {
            $this->actionError = 'That time slot is no longer free. Please choose another.';
        } catch (BookingRuleException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function confirmCancel(BookingService $bookingService): void
    {
        $booking = $this->loadAuthorizedBooking();
        $this->actionError = '';
        $this->actionMessage = '';

        try {
            $bookingService->cancel(
                booking: $booking,
                actor: auth()->user(),
                reason: trim($this->cancelReason) !== '' ? trim($this->cancelReason) : 'Cancelled by customer',
                viaPublicToken: true,
            );

            $this->showCancelPanel = false;
            $this->actionMessage = 'Booking cancelled and slots released.';
        } catch (BookingRuleException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function render(
        SettingService $settings,
        CustomerAvailabilityService $availability,
    ): View {
        $booking = $this->loadAuthorizedBooking();
        $startManila = $booking->start_at->toImmutable()->setTimezone('Asia/Manila');
        $endManila = $booking->end_at->toImmutable()->setTimezone('Asia/Manila');
        $durationMinutes = max(30, (int) $booking->start_at->diffInMinutes($booking->end_at));

        $cancelCutoffHours = $settings->getInt('cancel_cutoff_hours', 2);
        $cutoffUtc = $booking->start_at->toImmutable()->utc()->subHours($cancelCutoffHours);
        $cutoffManila = $cutoffUtc->setTimezone('Asia/Manila');

        $canModify = $booking->status->holdsSlots() && now('UTC')->lte($cutoffUtc);

        $moveOptions = [];
        if ($this->showMovePanel && $canModify) {
            try {
                $day = $availability->dayAvailability($this->moveDate, $durationMinutes, $booking->court?->type);
                $moveOptions = array_merge(
                    $day['periods']['morning'],
                    $day['periods']['afternoon'],
                    $day['periods']['evening']
                );
            } catch (BookingRuleException) {
                $moveOptions = [];
            }
        }

        $venueName = (string) $settings->get('venue_name', 'Pikolbol Club');
        $venueAddress = (string) $settings->get('venue_address', 'Metro Manila');
        $mapsQuery = urlencode(trim($venueName.' '.$venueAddress));
        $directionsUrl = "https://www.google.com/maps/search/?api=1&query={$mapsQuery}";

        $shareText = "Booked {$startManila->format('D g:i A')} at {$venueName} — who's in?";
        $passUrl = route('customer.pass', ['token' => $booking->public_token]);

        $rentalsTotal = (int) $booking->rentals->sum('price_centavos');
        $courtTotal = max(0, $booking->total_centavos - $rentalsTotal);

        return view('livewire.customer.booking-pass', [
            'booking' => $booking,
            'startManila' => $startManila,
            'endManila' => $endManila,
            'durationMinutes' => $durationMinutes,
            'cutoffManila' => $cutoffManila,
            'cancelCutoffHours' => $cancelCutoffHours,
            'canModify' => $canModify,
            'moveOptions' => $moveOptions,
            'venueName' => $venueName,
            'venueAddress' => $venueAddress,
            'directionsUrl' => $directionsUrl,
            'shareText' => $shareText,
            'passUrl' => $passUrl,
            'courtTotal' => $courtTotal,
            'rentalsTotal' => $rentalsTotal,
            'qrSvg' => QrSvg::render("pikolbol:booking:{$booking->public_token}", 176),
            'cancelPolicyText' => (string) $settings->get('cancellation_policy_text', 'Free cancellation up to 2 hours before start.'),
            'canPayNow' => Route::has('customer.pay') && $booking->status === BookingStatus::PendingPayment,
        ]);
    }
}
