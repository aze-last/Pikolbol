<?php

namespace App\Livewire\FrontDesk;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\Payment;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Today extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function handOverRental(int $rentalId, RentalService $rentals): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
        $rental = BookingRental::findOrFail($rentalId);
        $rentals->issue($rental, auth()->user());
        session()->flash('status', 'Gear handed over.');
    }

    public function returnRental(int $rentalId, RentalService $rentals): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
        $rental = BookingRental::findOrFail($rentalId);
        $rentals->returnRental($rental, auth()->user(), $rental->deposit_centavos > 0);
        session()->flash('status', 'Gear returned.');
    }

    public function render(): View
    {
        $nowUtc = CarbonImmutable::now('UTC');
        $startOfToday = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $endOfToday = CarbonImmutable::now('Asia/Manila')->endOfDay();

        $startUtc = $startOfToday->setTimezone('UTC');
        $endUtc = $endOfToday->setTimezone('UTC');

        $todayBookings = Booking::query()
            ->whereBetween('start_at', [$startUtc, $endUtc]);

        $courtsInUseCount = Booking::query()
            ->where('status', BookingStatus::CheckedIn)
            ->where('start_at', '<=', $nowUtc)
            ->where('end_at', '>', $nowUtc)
            ->distinct('court_id')
            ->count('court_id');

        $pendingPaymentsCount = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->count();

        $overdueRentalsCount = BookingRental::query()
            ->where(function ($query) use ($nowUtc): void {
                $query->where('status', BookingRentalStatus::Late)
                    ->orWhere(function ($sub) use ($nowUtc): void {
                        $sub->where('status', BookingRentalStatus::Out)
                            ->where('due_at', '<=', $nowUtc);
                    });
            })
            ->count();

        $recentActivity = AuditLog::query()
            ->with('user')
            ->latest()
            ->limit(8)
            ->get();

        return view('livewire.front-desk.today', [
            'courtsInUseCount' => $courtsInUseCount,
            'todayBookingsCount' => (clone $todayBookings)->count(),
            'pendingPaymentsCount' => $pendingPaymentsCount,
            'overdueRentalsCount' => $overdueRentalsCount,
            'upcomingBookings' => (clone $todayBookings)
                ->with(['court', 'rentals.rentalItem', 'payments'])
                ->orderBy('start_at')
                ->limit(100)
                ->get(),
            'recentActivity' => $recentActivity,
        ]);
    }
}
