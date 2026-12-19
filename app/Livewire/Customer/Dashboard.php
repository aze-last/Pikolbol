<?php

namespace App\Livewire\Customer;

use App\Enums\BookingStatus;
use App\Enums\OpenPlaySessionStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Services\CustomerAvailabilityService;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class Dashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->check(), 403);
    }

    public function render(
        SettingService $settings,
        SiteSettingService $siteSettings,
        CustomerAvailabilityService $availability,
    ): View {
        $user = auth()->user();
        $nowUtc = CarbonImmutable::now('UTC');
        $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();

        $totalCourts = 0;
        $courtsFreeNow = 0;

        if (Schema::hasTable('courts')) {
            $totalCourts = Court::query()->where('is_active', true)->count();
            if (Schema::hasTable('bookings')) {
                $inUse = Booking::query()
                    ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])
                    ->where('start_at', '<=', $nowUtc)
                    ->where('end_at', '>', $nowUtc)
                    ->distinct('court_id')
                    ->count('court_id');
                $courtsFreeNow = max(0, $totalCourts - $inUse);
            } else {
                $courtsFreeNow = $totalCourts;
            }
        }

        $maxActiveHolds = max(1, $settings->getInt('max_active_bookings_per_player', 3));
        $cancelCutoffHours = max(0, $settings->getInt('cancel_cutoff_hours', 2));
        $minDuration = max(30, $settings->getInt('min_booking_minutes', 60));

        $priorityBooking = Booking::query()
            ->with(['court', 'rentals.rentalItem'])
            ->where('user_id', $user->id)
            ->where(function ($query) use ($nowUtc): void {
                $query->where(function ($q) use ($nowUtc): void {
                    $q->where('status', BookingStatus::PendingPayment)
                        ->where('hold_expires_at', '>', $nowUtc);
                })->orWhere(function ($q) use ($nowUtc): void {
                    $q->whereIn('status', [
                        BookingStatus::PendingVerification,
                        BookingStatus::Confirmed,
                        BookingStatus::CheckedIn,
                    ])->where('end_at', '>', $nowUtc);
                });
            })
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END ASC', [BookingStatus::PendingPayment->value])
            ->orderBy('start_at')
            ->first();

        $activeHolds = Booking::query()
            ->where('user_id', $user->id)
            ->where('status', BookingStatus::PendingPayment)
            ->where('hold_expires_at', '>', $nowUtc)
            ->count();

        $gamesPlayed = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [BookingStatus::Completed, BookingStatus::CheckedIn])
            ->count();

        $recentBookings = Booking::query()
            ->with('court')
            ->where('user_id', $user->id)
            ->latest('start_at')
            ->limit(3)
            ->get();

        $quickOpenings = [];
        if (Schema::hasTable('operating_hours') && Schema::hasTable('courts')) {
            foreach ([$todayManila, $todayManila->addDay()] as $idx => $day) {
                if (count($quickOpenings) >= 3) {
                    break;
                }
                try {
                    $avail = $availability->dayAvailability($day->format('Y-m-d'), $minDuration);
                    $dayLabel = $idx === 0 ? 'Today' : 'Tomorrow';
                    foreach (($avail['periods'] ?? []) as $periodSlots) {
                        if (! is_array($periodSlots)) {
                            continue;
                        }
                        foreach ($periodSlots as $slot) {
                            if (count($quickOpenings) >= 3) {
                                break 2;
                            }
                            $quickOpenings[] = [
                                'date' => $day->format('Y-m-d'),
                                'day_label' => $dayLabel,
                                'label' => (string) ($slot['label'] ?? ''),
                                'price_pesos' => (int) round(((int) ($slot['price_centavos'] ?? 0)) / 100),
                                'duration' => $minDuration,
                            ];
                        }
                    }
                } catch (\Throwable) {
                    // Skip closed/invalid days gracefully
                }
            }
        }

        $openPlaySessions = collect();
        if (Schema::hasTable('open_play_sessions')) {
            $openPlaySessions = OpenPlaySession::query()
                ->with(['court', 'signups'])
                ->where('status', OpenPlaySessionStatus::Scheduled)
                ->where('end_at', '>', $nowUtc)
                ->orderBy('start_at')
                ->limit(2)
                ->get()
                ->map(function (OpenPlaySession $session): array {
                    $taken = $session->signups->filter(fn ($s): bool => $s->status->occupiesSpot())->count();

                    return [
                        'title' => $session->title,
                        'start_manila' => $session->start_at->toImmutable()->setTimezone('Asia/Manila'),
                        'court_type' => ucfirst($session->court?->type?->value ?? 'Court'),
                        'skill_label' => $session->skillRangeLabel(),
                        'price_pesos' => (int) round($session->price_per_player_centavos / 100),
                        'spots_left' => max(0, $session->max_players - $taken),
                    ];
                });
        }

        $clubHoursLabel = 'Open daily';
        if (Schema::hasTable('operating_hours')) {
            $firstHour = OperatingHour::query()
                ->where('is_closed', false)
                ->orderBy('day_of_week')
                ->first(['open_time', 'close_time']);
            if ($firstHour !== null) {
                $openFmt = CarbonImmutable::createFromFormat('H:i:s', substr((string) $firstHour->open_time, 0, 5).':00');
                $closeFmt = CarbonImmutable::createFromFormat('H:i:s', substr((string) $firstHour->close_time, 0, 5).':00');
                if ($openFmt && $closeFmt) {
                    $clubHoursLabel = "Open daily • {$openFmt->format('g:i A')} – {$closeFmt->format('g:i A')}";
                }
            }
        }

        $cheapestRentalPesos = null;
        $cheapestRentalBlock = 60;
        if (Schema::hasTable('rental_items')) {
            $item = RentalItem::query()
                ->where('is_active', true)
                ->orderBy('price_per_block_centavos')
                ->first();
            if ($item !== null) {
                $cheapestRentalPesos = (int) round($item->price_per_block_centavos / 100);
                $cheapestRentalBlock = max(15, (int) $item->block_minutes);
            }
        }

        $firstName = trim(explode(' ', (string) $user->name)[0] ?? '') ?: 'Player';

        return view('livewire.customer.dashboard', [
            'user' => $user,
            'firstName' => $firstName,
            'totalCourts' => $totalCourts,
            'courtsFreeNow' => $courtsFreeNow,
            'priorityBooking' => $priorityBooking,
            'activeHolds' => $activeHolds,
            'maxActiveHolds' => $maxActiveHolds,
            'gamesPlayed' => $gamesPlayed,
            'recentBookings' => $recentBookings,
            'quickOpenings' => $quickOpenings,
            'openPlaySessions' => $openPlaySessions,
            'clubHoursLabel' => $clubHoursLabel,
            'cancelCutoffHours' => $cancelCutoffHours,
            'cheapestRentalPesos' => $cheapestRentalPesos,
            'cheapestRentalBlock' => $cheapestRentalBlock,
        ])->title($siteSettings->pageTitle('Player Home'));
    }
}
