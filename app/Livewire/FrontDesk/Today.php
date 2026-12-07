<?php

namespace App\Livewire\FrontDesk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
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

    public function render(): View
    {
        $startOfToday = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $endOfToday = CarbonImmutable::now('Asia/Manila')->endOfDay();

        $startUtc = $startOfToday->setTimezone('UTC');
        $endUtc = $endOfToday->setTimezone('UTC');

        $todayBookings = Booking::query()
            ->whereBetween('start_at', [$startUtc, $endUtc]);

        return view('livewire.front-desk.today', [
            'activeCourtsCount' => Court::query()->where('is_active', true)->count(),
            'todayBookingsCount' => (clone $todayBookings)->count(),
            'checkedInCount' => (clone $todayBookings)->where('status', BookingStatus::CheckedIn)->count(),
            'pendingHoldsCount' => Booking::query()
                ->where('status', BookingStatus::PendingPayment)
                ->where('hold_expires_at', '>', CarbonImmutable::now('UTC'))
                ->count(),
            'upcomingBookings' => (clone $todayBookings)
                ->with('court')
                ->orderBy('start_at')
                ->get(),
        ]);
    }
}
