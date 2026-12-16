<?php

namespace App\Livewire\FrontDesk;

use App\Contracts\PaymentGateway;
use App\Enums\BookingSource;
use App\Enums\PaymentMethod;
use App\Exceptions\BookingRuleException;
use App\Exceptions\PaymentRuleException;
use App\Exceptions\RentalRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Services\BookingService;
use App\Services\RentalService;
use App\Services\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Calendar extends Component
{
    public string $date = '';

    public string $statusFilter = 'all';

    public string $search = '';

    public int|string|null $mobileCourtId = null;

    public bool $showWalkInModal = false;

    public int|string|null $walkInCourtId = null;

    public string $walkInStartTime = '09:00';

    public int $walkInDuration = 60;

    public string $walkInName = '';

    public string $walkInPhone = '';

    public string $walkInNotes = '';

    public ?string $walkInError = null;

    public ?int $selectedBookingId = null;

    public int|string|null $moveCourtId = null;

    public string $moveStartTime = '';

    public string $cancelReason = '';

    public string $paymentMethod = 'cash';

    public string $paymentAmountPesos = '';

    public string $paymentReferenceNo = '';

    public string $paymentNote = '';

    public int|string|null $rentalItemId = null;

    public int $rentalQty = 1;

    public ?string $drawerError = null;

    public function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaff();

        $this->date = now('Asia/Manila')->toDateString();
        $dayParam = (string) request()->query('day', '');
        if ($dayParam === 'prev') {
            $this->date = CarbonImmutable::parse($this->date, 'Asia/Manila')->subDay()->toDateString();
        } elseif ($dayParam === 'next') {
            $this->date = CarbonImmutable::parse($this->date, 'Asia/Manila')->addDay()->toDateString();
        }

        $searchParam = trim((string) request()->query('search', ''));
        if ($searchParam !== '') {
            $this->search = $searchParam;
        }

        $this->mobileCourtId = Court::where('is_active', true)->orderBy('sort_order')->value('id');

        if ((string) request()->query('walkin', '') === '1') {
            $this->openWalkIn();
        }

        $bookingId = request()->query('booking');
        if ($bookingId !== null && is_numeric($bookingId)) {
            $booking = Booking::find((int) $bookingId);
            if ($booking !== null) {
                $this->date = $booking->start_at->setTimezone('Asia/Manila')->toDateString();
                $this->selectBooking($booking->id);
            }
        }
    }

    public function previousDay(): void
    {
        $this->date = CarbonImmutable::parse($this->date, 'Asia/Manila')->subDay()->toDateString();
    }

    public function nextDay(): void
    {
        $this->date = CarbonImmutable::parse($this->date, 'Asia/Manila')->addDay()->toDateString();
    }

    public function goToToday(): void
    {
        $this->date = now('Asia/Manila')->toDateString();
    }

    public function openWalkIn(?int $courtId = null, ?string $startTime = null): void
    {
        $this->showWalkInModal = true;
        $this->walkInCourtId = $courtId ?? Court::where('is_active', true)->orderBy('sort_order')->value('id');
        $this->walkInStartTime = $startTime ?? '09:00';
        $this->walkInName = '';
        $this->walkInPhone = '';
        $this->walkInNotes = '';
        $this->walkInError = null;
    }

    public function closeWalkIn(): void
    {
        $this->showWalkInModal = false;
        $this->walkInError = null;
    }

    public function createWalkIn(BookingService $bookings): void
    {
        $this->authorizeStaff();
        Gate::authorize('createWalkIn', Booking::class);

        $this->validate([
            'walkInCourtId' => 'required|integer|exists:courts,id',
            'walkInStartTime' => 'required|date_format:H:i',
            'walkInDuration' => 'required|integer|min:30',
            'walkInName' => 'required|string|max:120',
            'walkInPhone' => 'required|string|max:30',
        ]);

        $startUtc = CarbonImmutable::parse($this->date.' '.$this->walkInStartTime, 'Asia/Manila')->utc();

        try {
            $bookings->createBooking([
                'customer_name' => $this->walkInName,
                'customer_phone' => $this->walkInPhone,
                'court_id' => (int) $this->walkInCourtId,
                'start_at' => $startUtc,
                'duration_minutes' => (int) $this->walkInDuration,
                'source' => BookingSource::Staff,
                'notes' => $this->walkInNotes ?: null,
            ], auth()->user());
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->walkInError = $e->getMessage();

            return;
        }

        $this->closeWalkIn();
        session()->flash('status', 'Walk-in booking created.');
    }

    public function selectBooking(int $bookingId): void
    {
        $booking = Booking::findOrFail($bookingId);

        $this->selectedBookingId = $booking->id;
        $this->moveCourtId = $booking->court_id;
        $this->moveStartTime = $booking->start_at->setTimezone('Asia/Manila')->format('H:i');
        $this->cancelReason = '';
        $balanceCentavos = max(0, $booking->total_centavos - $booking->paid_centavos);
        $this->paymentAmountPesos = number_format(($balanceCentavos > 0 ? $balanceCentavos : $booking->total_centavos) / 100, 2, '.', '');
        $this->paymentReferenceNo = '';
        $this->paymentNote = '';
        $this->rentalItemId = RentalItem::where('is_active', true)->orderBy('name')->value('id');
        $this->rentalQty = 1;
        $this->drawerError = null;
    }

    public function closeDrawer(): void
    {
        $this->selectedBookingId = null;
        $this->drawerError = null;
    }

    public function checkInSelected(BookingService $bookings): void
    {
        $this->authorizeStaff();

        $booking = $this->findSelectedBooking();
        Gate::authorize('checkIn', $booking);

        try {
            $bookings->checkIn($booking, auth()->user());
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Booking checked in.');
    }

    public function extendSelected(int $minutes, BookingService $bookings): void
    {
        $this->authorizeStaff();

        $booking = $this->findSelectedBooking();
        Gate::authorize('extend', $booking);

        try {
            $bookings->extend($booking, $minutes, auth()->user());
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Booking extended.');
    }

    public function moveSelected(BookingService $bookings): void
    {
        $this->authorizeStaff();

        $booking = $this->findSelectedBooking();
        Gate::authorize('move', $booking);

        $this->validate([
            'moveCourtId' => 'required|integer|exists:courts,id',
            'moveStartTime' => 'required|string',
        ]);

        $court = Court::findOrFail((int) $this->moveCourtId);
        $startUtc = CarbonImmutable::parse($this->date.' '.$this->moveStartTime, 'Asia/Manila')->utc();

        try {
            $bookings->move($booking, $court, $startUtc, auth()->user());
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Booking moved.');
    }

    public function markNoShowSelected(BookingService $bookings): void
    {
        $this->authorizeStaff();

        $booking = $this->findSelectedBooking();
        Gate::authorize('markNoShow', $booking);

        try {
            $bookings->markNoShow($booking, auth()->user());
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Booking marked as no-show.');
    }

    public function cancelSelected(BookingService $bookings): void
    {
        $this->authorizeStaff();

        $this->validate([
            'cancelReason' => 'required|string|max:255',
        ]);

        $booking = $this->findSelectedBooking();
        Gate::authorize('cancel', $booking);

        try {
            $bookings->cancel($booking, auth()->user(), $this->cancelReason);
        } catch (SlotConflictException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->selectedBookingId = $booking->id;
        $this->drawerError = null;
        session()->flash('status', 'Booking cancelled.');
    }

    public function recordPayment(PaymentGateway $gateway): void
    {
        $this->authorizeStaff();
        Gate::authorize('record', Payment::class);

        $this->validate([
            'paymentMethod' => 'required|in:gcash,maya,bank,cash',
            'paymentAmountPesos' => 'required|numeric|min:0.01|max:500000',
            'paymentReferenceNo' => 'nullable|string|max:120',
            'paymentNote' => 'nullable|string|max:255',
        ]);

        $booking = $this->findSelectedBooking();
        $amountCentavos = (int) round(((float) $this->paymentAmountPesos) * 100);

        try {
            $gateway->recordManualPayment(
                $booking,
                PaymentMethod::from($this->paymentMethod),
                $amountCentavos,
                $this->paymentReferenceNo !== '' ? $this->paymentReferenceNo : null,
                auth()->user(),
                $this->paymentNote !== '' ? $this->paymentNote : null,
            );
        } catch (PaymentRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $booking->refresh();
        $balanceCentavos = max(0, $booking->total_centavos - $booking->paid_centavos);
        $this->paymentAmountPesos = number_format($balanceCentavos / 100, 2, '.', '');
        $this->paymentReferenceNo = '';
        $this->paymentNote = '';
        $this->drawerError = null;
        session()->flash('status', 'Payment recorded.');
    }

    public function attachRental(RentalService $rentals): void
    {
        $this->authorizeStaff();
        Gate::authorize('attachToBooking', BookingRental::class);

        $this->validate([
            'rentalItemId' => 'required|integer|exists:rental_items,id',
            'rentalQty' => 'required|integer|min:1|max:50',
        ]);

        $booking = $this->findSelectedBooking();
        $item = RentalItem::findOrFail((int) $this->rentalItemId);

        try {
            $rentals->attachToBooking($item, $booking, (int) $this->rentalQty, auth()->user());
        } catch (RentalRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->rentalQty = 1;
        $this->drawerError = null;
        session()->flash('status', 'Rental added to booking.');
    }

    public function issueBookingRental(int $rentalId, RentalService $rentals): void
    {
        $this->authorizeStaff();
        $booking = $this->findSelectedBooking();
        $rental = BookingRental::where('booking_id', $booking->id)->findOrFail($rentalId);

        try {
            $rentals->issue($rental, auth()->user());
        } catch (RentalRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Rental issued.');
    }

    public function returnBookingRental(int $rentalId, RentalService $rentals): void
    {
        $this->authorizeStaff();
        $booking = $this->findSelectedBooking();
        $rental = BookingRental::where('booking_id', $booking->id)->findOrFail($rentalId);

        try {
            $rentals->returnRental($rental, auth()->user(), $rental->deposit_centavos > 0);
        } catch (RentalRuleException $e) {
            $this->drawerError = $e->getMessage();

            return;
        }

        $this->drawerError = null;
        session()->flash('status', 'Rental returned.');
    }

    public function render(SettingService $settings, RentalService $rentals): View
    {
        $courts = Court::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        $dayStartManila = CarbonImmutable::parse($this->date.' 00:00:00', 'Asia/Manila');
        $dayStartUtc = $dayStartManila->utc();
        $dayEndUtc = $dayStartManila->addDay()->utc();

        $bookingsQuery = Booking::with(['court', 'user'])
            ->where('start_at', '<', $dayEndUtc)
            ->where('end_at', '>', $dayStartUtc);

        if ($this->statusFilter !== 'all') {
            $bookingsQuery->where('status', $this->statusFilter);
        }

        if ($this->search !== '') {
            $search = $this->search;

            $bookingsQuery->where(function ($query) use ($search): void {
                $query->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('public_token', 'like', "%{$search}%");
            });
        }

        $bookings = $bookingsQuery->orderBy('start_at')->get();

        $slotMinutes = $settings->getInt('slot_minutes', 30);

        if ($slotMinutes <= 0) {
            $slotMinutes = 30;
        }

        $hours = OperatingHour::where('day_of_week', $dayStartManila->dayOfWeek)->first();

        $timeSlots = [];

        if ($hours === null || ! $hours->is_closed) {
            $openTime = $hours?->open_time ?? '06:00';
            $closeTime = $hours?->close_time ?? '22:00';

            $openAt = $dayStartManila->setTimeFromTimeString($openTime);
            $closeAt = in_array($closeTime, ['24:00', '24:00:00'], true)
                ? $dayStartManila->addDay()
                : $dayStartManila->setTimeFromTimeString($closeTime);

            $cursor = $openAt;

            while ($cursor->lt($closeAt)) {
                $timeSlots[] = $cursor->format('H:i');
                $cursor = $cursor->addMinutes($slotMinutes);
            }
        }

        $selectedBooking = null;
        $selectedAuditLogs = collect();
        $availableRentalItems = collect();

        if ($this->selectedBookingId !== null) {
            $selectedBooking = Booking::with(['court', 'user', 'payments.verifier', 'rentals.rentalItem'])->find($this->selectedBookingId);

            if ($selectedBooking !== null) {
                $availableRentalItems = RentalItem::where('is_active', true)
                    ->orderBy('name')
                    ->get()
                    ->map(fn (RentalItem $item): array => [
                        'item' => $item,
                        'available' => $rentals->availableStockForWindow($item, $selectedBooking->start_at, $selectedBooking->end_at),
                    ]);
            }

            $selectedAuditLogs = AuditLog::with('user')
                ->where('subject_type', Booking::class)
                ->where('subject_id', $this->selectedBookingId)
                ->latest()
                ->limit(50)
                ->get();
        }

        return view('livewire.front-desk.calendar', [
            'courts' => $courts,
            'bookings' => $bookings,
            'timeSlots' => $timeSlots,
            'selectedBooking' => $selectedBooking,
            'selectedAuditLogs' => $selectedAuditLogs,
            'availableRentalItems' => $availableRentalItems,
            'slotMinutes' => $slotMinutes,
        ]);
    }

    private function findSelectedBooking(): Booking
    {
        abort_if($this->selectedBookingId === null, 404);

        return Booking::findOrFail((int) $this->selectedBookingId);
    }
}
