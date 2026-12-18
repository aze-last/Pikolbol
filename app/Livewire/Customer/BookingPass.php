<?php

namespace App\Livewire\Customer;

use App\Enums\BookingStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\RentalRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\RentalItem;
use App\Services\BookingService;
use App\Services\CustomerAvailabilityService;
use App\Services\RentalService;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use App\Support\QrSvg;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class BookingPass extends Component
{
    public string $token = '';

    public bool $showCelebration = false;

    public bool $showMovePanel = false;

    public bool $showCancelPanel = false;

    public bool $showAddGearPanel = false;

    public ?int $addGearItemId = null;

    public int $addGearQty = 1;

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
        $this->showAddGearPanel = false;
        $this->showMovePanel = ! $this->showMovePanel;
    }

    public function openCancelPanel(): void
    {
        $this->actionError = '';
        $this->actionMessage = '';
        $this->showMovePanel = false;
        $this->showAddGearPanel = false;
        $this->showCancelPanel = ! $this->showCancelPanel;
    }

    public function toggleAddGearPanel(): void
    {
        $this->actionError = '';
        $this->actionMessage = '';
        $this->showMovePanel = false;
        $this->showCancelPanel = false;
        $this->showAddGearPanel = ! $this->showAddGearPanel;
        if ($this->showAddGearPanel && $this->addGearItemId === null) {
            $this->addGearItemId = RentalItem::query()->where('is_active', true)->orderBy('name')->value('id');
        }
    }

    public function addLateGear(RentalService $rentals): void
    {
        $this->actionError = '';
        $this->actionMessage = '';
        $booking = $this->loadAuthorizedBooking();

        $this->validate([
            'addGearItemId' => ['required', 'integer', 'exists:rental_items,id'],
            'addGearQty' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $item = RentalItem::query()->where('is_active', true)->findOrFail((int) $this->addGearItemId);

        try {
            $rentals->attachLateAddon($item, $booking, (int) $this->addGearQty, auth()->user());
            $this->showAddGearPanel = false;
            $this->addGearQty = 1;
            $this->actionMessage = "Added {$item->name} to your booking. Pick up at Front Desk.";
        } catch (RentalRuleException $e) {
            $this->actionError = $e->getMessage();
        }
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
        RentalService $rentals,
    ): View {
        $booking = $this->loadAuthorizedBooking();
        $booking->loadMissing('payments');
        $startManila = $booking->start_at->toImmutable()->setTimezone('Asia/Manila');
        $endManila = $booking->end_at->toImmutable()->setTimezone('Asia/Manila');
        $durationMinutes = max(30, (int) $booking->start_at->diffInMinutes($booking->end_at));

        $cancelCutoffHours = $settings->getInt('cancel_cutoff_hours', 2);
        $cutoffUtc = $booking->start_at->toImmutable()->utc()->subHours($cancelCutoffHours);
        $cutoffManila = $cutoffUtc->setTimezone('Asia/Manila');

        $canModify = $booking->status->holdsSlots() && now('UTC')->lte($cutoffUtc);
        $canAddGear = $booking->status->holdsSlots() && now('UTC')->lt($booking->end_at);

        $availableGearItems = [];
        if ($canAddGear) {
            $nowUtc = CarbonImmutable::now('UTC');
            $mode = (string) $settings->get('rental_addon_pricing_mode', 'remaining');
            $chargeStartUtc = ($mode === 'full' || $nowUtc->lt($booking->start_at))
                ? $booking->start_at->toImmutable()->utc()
                : $nowUtc;

            $availableGearItems = RentalItem::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (RentalItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'available' => $rentals->availableStockForWindow($item, $chargeStartUtc, $booking->end_at),
                    'unit_price_centavos' => $rentals->calculatePriceCentavos($item, 1, $chargeStartUtc, $booking->end_at),
                ])
                ->all();
        }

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

        $siteSettings = app(SiteSettingService::class);
        $venueName = $siteSettings->venueName();
        $venueSlug = Str::slug($venueName) ?: 'venue';
        $venueAddress = (string) $settings->get('venue_address', '');
        $mapsQuery = urlencode(trim($venueName.' '.$venueAddress));
        $directionsUrl = "https://www.google.com/maps/search/?api=1&query={$mapsQuery}";

        $shareText = "Booked {$startManila->format('D g:i A')} at {$venueName} — who's in?";
        $passUrl = route('customer.pass', ['token' => $booking->public_token]);

        $rentalsTotal = (int) $booking->rentals->sum('price_centavos');
        $courtTotal = max(0, $booking->total_centavos - $rentalsTotal);
        $balanceDueCentavos = $booking->balanceDueCentavos();

        return view('livewire.customer.booking-pass', [
            'booking' => $booking,
            'startManila' => $startManila,
            'endManila' => $endManila,
            'durationMinutes' => $durationMinutes,
            'cutoffManila' => $cutoffManila,
            'cancelCutoffHours' => $cancelCutoffHours,
            'canModify' => $canModify,
            'canAddGear' => $canAddGear,
            'availableGearItems' => $availableGearItems,
            'balanceDueCentavos' => $balanceDueCentavos,
            'moveOptions' => $moveOptions,
            'venueName' => $venueName,
            'venueAddress' => $venueAddress,
            'directionsUrl' => $directionsUrl,
            'shareText' => $shareText,
            'passUrl' => $passUrl,
            'courtTotal' => $courtTotal,
            'rentalsTotal' => $rentalsTotal,
            'qrSvg' => QrSvg::render("{$venueSlug}:booking:{$booking->public_token}", 176),
            'cancelPolicyText' => (string) $settings->get('cancellation_policy_text', 'Free cancellation up to 2 hours before start.'),
            'canPayNow' => Route::has('customer.pay') && ($booking->status === BookingStatus::PendingPayment || $balanceDueCentavos > 0),
        ])->layoutData(['robotsMeta' => 'noindex, nofollow'])->title($siteSettings->pageTitle('Booking Pass'));
    }
}
