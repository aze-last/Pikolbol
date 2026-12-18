<?php

namespace App\Livewire\Admin;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OpenPlaySignup;
use App\Models\OperatingHour;
use App\Models\PageView;
use App\Models\Payment;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\SiteSetting;
use App\Services\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Overview extends Component
{
    public string $period = '7d';

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function setPeriod(string $period): void
    {
        $this->authorizeAdmin();

        if (in_array($period, ['today', '7d', '30d'], true)) {
            $this->period = $period;
        }
    }

    public function refreshWidgets(): void
    {
        $this->authorizeAdmin();
        Cache::forget("admin.overview.{$this->period}.v1");
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(SettingService $settings): array
    {
        return Cache::remember("admin.overview.{$this->period}.v1", 60, function () use ($settings): array {
            $nowUtc = CarbonImmutable::now('UTC');
            $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();

            $days = match ($this->period) {
                'today' => 1,
                '30d' => 30,
                default => 7,
            };

            $rangeStartManila = $todayManila->subDays($days - 1)->startOfDay();
            $rangeEndManila = $todayManila->endOfDay();
            $prevStartManila = $rangeStartManila->subDays($days);
            $prevEndManila = $rangeStartManila->subSecond();

            // (a) Needs attention
            $needsAttention = [
                [
                    'label' => 'Pending payment verifications',
                    'count' => Payment::query()->where('status', PaymentStatus::Pending)->count(),
                    'route' => route('front-desk.payments'),
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Holds expiring < 10 min',
                    'count' => Booking::query()
                        ->where('status', BookingStatus::PendingPayment)
                        ->whereBetween('hold_expires_at', [$nowUtc, $nowUtc->addMinutes(10)])
                        ->count(),
                    'route' => route('front-desk.payments'),
                    'tone' => 'clay',
                ],
                [
                    'label' => 'Overdue rentals',
                    'count' => BookingRental::query()
                        ->whereIn('status', [BookingRentalStatus::Out, BookingRentalStatus::Late])
                        ->where('due_at', '<', $nowUtc)
                        ->count(),
                    'route' => route('front-desk.rentals'),
                    'tone' => 'clay',
                ],
                [
                    'label' => 'Low stock / lost gear',
                    'count' => RentalItem::query()->where('is_active', true)->where('stock_total', '<=', 2)->count()
                        + BookingRental::query()->whereIn('status', [BookingRentalStatus::Lost, BookingRentalStatus::Damaged])->count(),
                    'route' => route('admin.rentals'),
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Blocked / closed courts',
                    'count' => Court::query()->where('is_active', false)->count()
                        + Closure::query()->where('date', $todayManila->toDateString())->count(),
                    'route' => route('admin.courts'),
                    'tone' => 'ink',
                ],
                [
                    'label' => 'No-shows today',
                    'count' => Booking::query()
                        ->where('status', BookingStatus::NoShow)
                        ->whereBetween('start_at', [$todayManila->startOfDay()->utc(), $todayManila->endOfDay()->utc()])
                        ->count(),
                    'route' => route('front-desk.calendar'),
                    'tone' => 'clay',
                ],
            ];

            // (b) KPIs + Previous period comparison
            $slotMinutes = max(15, $settings->getInt('slot_minutes', 30));
            $activeCourts = Court::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
            $operatingHours = OperatingHour::query()->get()->keyBy('day_of_week');

            $curMetrics = $this->periodMetrics($rangeStartManila, $rangeEndManila, $activeCourts, $operatingHours, $slotMinutes);
            $prevMetrics = $this->periodMetrics($prevStartManila, $prevEndManila, $activeCourts, $operatingHours, $slotMinutes);

            $deltaPct = static function (int|float $cur, int|float $prev): ?float {
                if ($prev <= 0) {
                    return $cur > 0 ? 100.0 : 0.0;
                }

                return round((($cur - $prev) / $prev) * 100, 1);
            };

            $kpis = [
                'revenue_total' => $curMetrics['revenue_total'],
                'revenue_court' => $curMetrics['revenue_court'],
                'revenue_rental' => $curMetrics['revenue_rental'],
                'revenue_open_play' => $curMetrics['revenue_open_play'],
                'revenue_delta_pct' => $deltaPct($curMetrics['revenue_total'], $prevMetrics['revenue_total']),
                'occupancy_pct' => $curMetrics['occupancy_pct'],
                'occupancy_delta_pts' => round($curMetrics['occupancy_pct'] - $prevMetrics['occupancy_pct'], 1),
                'bookings_count' => $curMetrics['bookings_count'],
                'bookings_delta_pct' => $deltaPct($curMetrics['bookings_count'], $prevMetrics['bookings_count']),
                'no_show_cancel_rate' => $curMetrics['no_show_cancel_rate'],
                'no_show_cancel_delta_pts' => round($curMetrics['no_show_cancel_rate'] - $prevMetrics['no_show_cancel_rate'], 1),
                'avg_booking_value' => $curMetrics['avg_booking_value'],
                'avg_booking_delta_pct' => $deltaPct($curMetrics['avg_booking_value'], $prevMetrics['avg_booking_value']),
            ];

            // (c) 30-day revenue line chart
            $chartStart = $todayManila->subDays(29)->startOfDay();
            $chartEnd = $todayManila->endOfDay();
            $dayTotals = [];
            for ($i = 0; $i < 30; $i++) {
                $dayTotals[$chartStart->addDays($i)->toDateString()] = 0;
            }
            $verified30 = Payment::query()
                ->where('status', PaymentStatus::Verified)
                ->whereBetween('verified_at', [$chartStart->utc(), $chartEnd->utc()])
                ->get(['amount_centavos', 'verified_at', 'created_at']);
            foreach ($verified30 as $p) {
                $d = ($p->verified_at ?? $p->created_at)?->setTimezone('Asia/Manila')->toDateString();
                if ($d !== null && isset($dayTotals[$d])) {
                    $dayTotals[$d] += (int) $p->amount_centavos;
                }
            }
            $revenue30d = [];
            foreach ($dayTotals as $date => $amount) {
                $revenue30d[] = ['date' => $date, 'amount_centavos' => $amount];
            }

            // (c) Hour x Weekday occupancy heatmap (last 30 days)
            $heatmapCounts = [];
            $hoursRange = range(6, 21);
            foreach (range(1, 7) as $isoDay) {
                foreach ($hoursRange as $hr) {
                    $heatmapCounts[$isoDay][$hr] = 0;
                }
            }
            $slots30 = BookingSlot::query()
                ->whereBetween('slot_start', [$chartStart->utc(), $chartEnd->utc()])
                ->get(['slot_start']);
            foreach ($slots30 as $slot) {
                $m = $slot->slot_start->setTimezone('Asia/Manila');
                $isoDay = (int) $m->isoWeekday();
                $hr = (int) $m->hour;
                if (isset($heatmapCounts[$isoDay][$hr])) {
                    $heatmapCounts[$isoDay][$hr]++;
                }
            }
            $maxHeat = 1;
            foreach ($heatmapCounts as $row) {
                foreach ($row as $cnt) {
                    if ($cnt > $maxHeat) {
                        $maxHeat = $cnt;
                    }
                }
            }

            // (d) Per-court utilization, payment split, open-play fill rate, new vs returning
            $courtUtil = [];
            $capacityPerCourt = max(1, $curMetrics['capacity_per_court']);
            $slotsInRange = BookingSlot::query()
                ->whereBetween('slot_start', [$rangeStartManila->utc(), $rangeEndManila->utc()])
                ->get(['court_id']);
            $slotsByCourt = $slotsInRange->groupBy('court_id');
            foreach ($activeCourts as $court) {
                $occupied = $slotsByCourt->get($court->id)?->count() ?? 0;
                $courtUtil[] = [
                    'name' => $court->name,
                    'occupied_slots' => $occupied,
                    'pct' => min(100.0, round(($occupied / $capacityPerCourt) * 100, 1)),
                ];
            }

            $paymentSplit = [];
            $verifiedInRange = Payment::query()
                ->where('status', PaymentStatus::Verified)
                ->whereBetween('verified_at', [$rangeStartManila->utc(), $rangeEndManila->utc()])
                ->get(['method', 'amount_centavos']);
            foreach (PaymentMethod::cases() as $m) {
                $matched = $verifiedInRange->where('method', $m);
                $paymentSplit[] = [
                    'label' => $m->label(),
                    'count' => $matched->count(),
                    'amount_centavos' => (int) $matched->sum('amount_centavos'),
                ];
            }

            $openPlaySessions = OpenPlaySession::query()
                ->where('status', '!=', OpenPlaySessionStatus::Cancelled)
                ->whereBetween('start_at', [$rangeStartManila->utc(), $rangeEndManila->utc()])
                ->withCount(['signups as occupied_spots' => fn ($q) => $q->whereIn('status', [OpenPlaySignupStatus::Joined, OpenPlaySignupStatus::Attended])])
                ->get();
            $opCapacity = (int) $openPlaySessions->sum('max_players');
            $opFilled = (int) $openPlaySessions->sum('occupied_spots');
            $openPlayFillRate = $opCapacity > 0 ? round(($opFilled / $opCapacity) * 100, 1) : 0.0;

            $periodBookings = Booking::query()
                ->whereBetween('start_at', [$rangeStartManila->utc(), $rangeEndManila->utc()])
                ->whereNotIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])
                ->get(['user_id', 'customer_phone']);
            $customerKeys = $periodBookings->map(fn (Booking $b): string => $b->user_id !== null ? 'u:'.$b->user_id : 'p:'.$b->customer_phone)->unique()->values();
            $newCustomers = 0;
            $returningCustomers = 0;
            if ($customerKeys->isNotEmpty()) {
                $priorBookings = Booking::query()
                    ->where('start_at', '<', $rangeStartManila->utc())
                    ->whereNotIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])
                    ->get(['user_id', 'customer_phone']);
                $priorSet = [];
                foreach ($priorBookings as $b) {
                    $priorSet[$b->user_id !== null ? 'u:'.$b->user_id : 'p:'.(string) $b->customer_phone] = true;
                }
                foreach ($customerKeys as $ck) {
                    if (isset($priorSet[$ck])) {
                        $returningCustomers++;
                    } else {
                        $newCustomers++;
                    }
                }
            }

            // (e) Setup health checklist
            $backupRecent = false;
            $lastBackupSetting = trim((string) $settings->get('last_backup_at', ''));
            if ($lastBackupSetting !== '') {
                try {
                    $backupRecent = CarbonImmutable::parse($lastBackupSetting)->gt($nowUtc->subHours(24));
                } catch (\Throwable) {
                    $backupRecent = false;
                }
            }
            if (! $backupRecent) {
                foreach ([storage_path('app/backups'), storage_path('app/private/backups')] as $dir) {
                    if (is_dir($dir)) {
                        foreach (glob($dir.'/*.{sql,zip,gz}', GLOB_BRACE) ?: [] as $file) {
                            if (filemtime($file) >= $nowUtc->subHours(24)->timestamp) {
                                $backupRecent = true;
                                break 2;
                            }
                        }
                    }
                }
            }

            $setupHealth = [
                ['label' => 'Operating hours configured', 'ok' => OperatingHour::query()->where('is_closed', false)->exists(), 'route' => route('admin.hours')],
                ['label' => 'Pricing rules configured', 'ok' => PriceRule::query()->exists(), 'route' => route('admin.pricing')],
                ['label' => 'Payment QR uploaded', 'ok' => trim((string) $settings->get('venue_payment_qr_path', '')) !== '', 'route' => route('admin.settings')],
                ['label' => 'Site branding configured', 'ok' => SiteSetting::query()->where('key', 'hero_headline')->exists(), 'route' => route('admin.branding')],
                ['label' => 'Last backup < 24h', 'ok' => $backupRecent, 'route' => route('admin.settings')],
            ];

            // (f) Last 10 audit entries
            $recentAudits = AuditLog::query()
                ->with('user:id,name')
                ->latest('id')
                ->limit(10)
                ->get();

            // (g) Site Visitation (public GET pages)
            $visitorStats = [
                'unique_visitors' => 0,
                'visitors_delta_pct' => 0,
                'total_views' => 0,
                'top_pages' => [],
            ];
            if (Schema::hasTable('page_views')) {
                $fromDate = $rangeStartManila->toDateString();
                $toDate = $rangeEndManila->toDateString();
                $prevFromDate = $prevStartManila->toDateString();
                $prevToDate = $prevEndManila->toDateString();

                $uniqueVisitors = (int) PageView::query()
                    ->whereBetween('viewed_date', [$fromDate, $toDate])
                    ->distinct('visitor_hash')
                    ->count('visitor_hash');
                $prevUniqueVisitors = (int) PageView::query()
                    ->whereBetween('viewed_date', [$prevFromDate, $prevToDate])
                    ->distinct('visitor_hash')
                    ->count('visitor_hash');
                $totalViews = (int) PageView::query()
                    ->whereBetween('viewed_date', [$fromDate, $toDate])
                    ->count();

                $topPages = PageView::query()
                    ->whereBetween('viewed_date', [$fromDate, $toDate])
                    ->selectRaw('path, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
                    ->groupBy('path')
                    ->orderByDesc('views')
                    ->limit(5)
                    ->get()
                    ->map(fn ($row): array => [
                        'path' => (string) $row->path,
                        'views' => (int) $row->views,
                        'visitors' => (int) $row->visitors,
                    ])
                    ->all();

                $visitorStats = [
                    'unique_visitors' => $uniqueVisitors,
                    'visitors_delta_pct' => $prevUniqueVisitors > 0
                        ? (int) round((($uniqueVisitors - $prevUniqueVisitors) / $prevUniqueVisitors) * 100)
                        : ($uniqueVisitors > 0 ? 100 : 0),
                    'total_views' => $totalViews,
                    'top_pages' => $topPages,
                ];
            }

            return [
                'needsAttention' => $needsAttention,
                'kpis' => $kpis,
                'revenue30d' => $revenue30d,
                'heatmap' => $heatmapCounts,
                'heatmapMax' => $maxHeat,
                'heatmapHours' => $hoursRange,
                'courtUtil' => $courtUtil,
                'paymentSplit' => $paymentSplit,
                'openPlayFillRate' => $openPlayFillRate,
                'openPlayFilled' => $opFilled,
                'openPlayCapacity' => $opCapacity,
                'newCustomers' => $newCustomers,
                'returningCustomers' => $returningCustomers,
                'setupHealth' => $setupHealth,
                'recentAudits' => $recentAudits,
                'visitorStats' => $visitorStats,
            ];
        });
    }

    /**
     * @param  Collection<int, Court>  $activeCourts
     * @param  Collection<int, OperatingHour>  $operatingHours
     * @return array{
     *     revenue_total: int,
     *     revenue_court: int,
     *     revenue_rental: int,
     *     revenue_open_play: int,
     *     occupancy_pct: float,
     *     capacity_per_court: int,
     *     bookings_count: int,
     *     no_show_cancel_rate: float,
     *     avg_booking_value: int
     * }
     */
    private function periodMetrics(
        CarbonImmutable $startManila,
        CarbonImmutable $endManila,
        $activeCourts,
        $operatingHours,
        int $slotMinutes,
    ): array {
        $startUtc = $startManila->utc();
        $endUtc = $endManila->utc();

        $bookings = Booking::query()
            ->whereBetween('start_at', [$startUtc, $endUtc])
            ->get(['id', 'status', 'total_centavos']);

        $bookingsCount = $bookings->count();
        $noShowOrCancel = $bookings->whereIn('status', [BookingStatus::NoShow, BookingStatus::Cancelled])->count();
        $noShowCancelRate = $bookingsCount > 0 ? round(($noShowOrCancel / $bookingsCount) * 100, 1) : 0.0;

        $activeBookings = $bookings->whereNotIn('status', [BookingStatus::Cancelled, BookingStatus::Expired]);
        $avgBookingValue = $activeBookings->count() > 0 ? (int) round($activeBookings->avg('total_centavos')) : 0;

        $verifiedPayments = (int) Payment::query()
            ->where('status', PaymentStatus::Verified)
            ->whereBetween('verified_at', [$startUtc, $endUtc])
            ->sum('amount_centavos');

        $rentalRevenue = (int) BookingRental::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->get(['price_centavos', 'late_fee_centavos', 'charge_centavos'])
            ->sum(fn (BookingRental $r): int => (int) $r->price_centavos + (int) $r->late_fee_centavos + (int) ($r->charge_centavos ?? 0));

        $openPlayRevenue = (int) OpenPlaySignup::query()
            ->join('open_play_sessions', 'open_play_signups.session_id', '=', 'open_play_sessions.id')
            ->whereIn('open_play_signups.status', [OpenPlaySignupStatus::Joined, OpenPlaySignupStatus::Attended])
            ->whereBetween('open_play_sessions.start_at', [$startUtc, $endUtc])
            ->sum('open_play_sessions.price_per_player_centavos');

        $courtRevenue = max(0, $verifiedPayments - $rentalRevenue);
        $totalRevenue = $verifiedPayments + $openPlayRevenue;

        $capacityPerCourt = 0;
        $cursor = $startManila->startOfDay();
        while ($cursor->lte($endManila)) {
            $oh = $operatingHours->get($cursor->dayOfWeek);
            if ($oh !== null && ! $oh->is_closed) {
                $openAt = $cursor->setTimeFromTimeString((string) $oh->open_time);
                $closeAt = $cursor->setTimeFromTimeString((string) $oh->close_time);
                $mins = max(0, $openAt->diffInMinutes($closeAt));
                $capacityPerCourt += (int) floor($mins / $slotMinutes);
            }
            $cursor = $cursor->addDay();
        }

        $totalCapacity = max(1, $capacityPerCourt * max(1, $activeCourts->count()));
        $occupiedSlots = BookingSlot::query()
            ->whereBetween('slot_start', [$startUtc, $endUtc])
            ->count();
        $occupancyPct = min(100.0, round(($occupiedSlots / $totalCapacity) * 100, 1));

        return [
            'revenue_total' => $totalRevenue,
            'revenue_court' => $courtRevenue,
            'revenue_rental' => $rentalRevenue,
            'revenue_open_play' => $openPlayRevenue,
            'occupancy_pct' => $occupancyPct,
            'capacity_per_court' => max(1, $capacityPerCourt),
            'bookings_count' => $bookingsCount,
            'no_show_cancel_rate' => $noShowCancelRate,
            'avg_booking_value' => $avgBookingValue,
        ];
    }

    public function render(SettingService $settings): View
    {
        return view('livewire.admin.overview', $this->buildDashboardData($settings));
    }
}
