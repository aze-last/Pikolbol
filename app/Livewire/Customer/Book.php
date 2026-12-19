<?php

namespace App\Livewire\Customer;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\OpenPlaySessionStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\RentalRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\RentalItem;
use App\Services\BookingService;
use App\Services\CustomerAvailabilityService;
use App\Services\RentalService;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class Book extends Component
{
    public string $selectedDate = '';

    public int $durationMinutes = 60;

    public string $preference = 'any';

    public string $selectedStartAt = '';

    /** @var array<string, int> */
    public array $rentalQuantities = [];

    public string $rentalError = '';

    public bool $showConfirmSheet = false;

    public string $customerName = '';

    public string $customerPhone = '';

    public string $conflictError = '';

    /** @var list<array<string, mixed>> */
    public array $nearestAlternatives = [];

    public int $minDuration = 60;

    public int $maxDuration = 120;

    public int $slotStep = 30;

    public function mount(
        SettingService $settings,
        CustomerAvailabilityService $availability,
    ): void {
        if (! $this->tablesReady()) {
            $this->selectedDate = CarbonImmutable::now('Asia/Manila')->format('Y-m-d');

            return;
        }

        $this->slotStep = max(15, $settings->getInt('slot_minutes', 30));
        $this->minDuration = $settings->getInt('min_booking_minutes', 60);
        $this->maxDuration = $settings->getInt('max_booking_minutes', 120);

        $requestedDuration = (int) request()->query('duration', $this->minDuration);
        if (
            $requestedDuration >= $this->minDuration
            && $requestedDuration <= $this->maxDuration
            && ($requestedDuration % $this->slotStep) === 0
        ) {
            $this->durationMinutes = $requestedDuration;
        } else {
            $this->durationMinutes = $this->minDuration;
        }

        $requestedPref = (string) request()->query('preference', 'any');
        if (in_array($requestedPref, ['any', 'indoor', 'outdoor'], true)) {
            $this->preference = $requestedPref;
        }

        if (auth()->check()) {
            $this->customerName = (string) auth()->user()?->name;
            $this->customerPhone = (string) (auth()->user()?->phone ?? '');
        }

        $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $requestedDate = (string) request()->query('date', '');

        if ($requestedDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate) === 1) {
            $this->selectedDate = $requestedDate;
        } else {
            $this->selectedDate = $todayManila->format('Y-m-d');
            $maxDays = min(7, max(1, $settings->getInt('max_advance_days', 7)));
            for ($offset = 0; $offset < $maxDays; $offset++) {
                $candidate = $todayManila->addDays($offset)->format('Y-m-d');
                try {
                    $day = $availability->dayAvailability($candidate, $this->durationMinutes, $this->courtPreferenceEnum());
                    if ($day['first_available'] !== null) {
                        $this->selectedDate = $candidate;
                        break;
                    }
                } catch (BookingRuleException) {
                    continue;
                }
            }
        }

        if (auth()->check()) {
            $this->restorePendingReservation();
        }

        $this->initializeRentalQuantities();
    }

    private function initializeRentalQuantities(): void
    {
        if (! Schema::hasTable('rental_items')) {
            return;
        }

        foreach (RentalItem::query()->where('is_active', true)->get(['id', 'code']) as $item) {
            $key = $this->rentalItemKey($item);
            if ($key !== '' && ! array_key_exists($key, $this->rentalQuantities)) {
                $this->rentalQuantities[$key] = 0;
            }
        }
    }

    private function rentalItemKey(RentalItem $item): string
    {
        $code = trim((string) ($item->code ?? ''));

        return $code !== '' ? $code : (string) $item->id;
    }

    private function findActiveRentalItem(string $key): ?RentalItem
    {
        $trimmed = trim($key);
        if ($trimmed === '') {
            return null;
        }

        return RentalItem::query()
            ->where('is_active', true)
            ->where(function ($q) use ($trimmed): void {
                $q->where('code', $trimmed);
                if (ctype_digit($trimmed)) {
                    $q->orWhere('id', (int) $trimmed);
                }
            })
            ->first();
    }

    private function resetRentalSelections(): void
    {
        foreach (array_keys($this->rentalQuantities) as $code) {
            $this->rentalQuantities[$code] = 0;
        }
        $this->rentalError = '';
    }

    /**
     * Stash the current selection in the session so the customer can resume
     * after logging in, then send them to the login page.
     */
    public function stashAndGoToLogin(): void
    {
        $this->stashPendingReservation();

        $this->redirect(route('login', absolute: false), navigate: false);
    }

    /**
     * Persist the in-progress reservation for resumption after login.
     */
    private function stashPendingReservation(): void
    {
        session()->put('resume_booking', [
            'selectedDate' => $this->selectedDate,
            'selectedStartAt' => $this->selectedStartAt,
            'durationMinutes' => $this->durationMinutes,
            'preference' => $this->preference,
            'rentalQuantities' => $this->rentalQuantities,
        ]);
        session()->flash('status', 'Please log in to confirm your reservation.');
    }

    /**
     * Restore a reservation stashed before the login redirect, then reopen the
     * confirm sheet so the customer only needs one tap to finish booking.
     */
    private function restorePendingReservation(): void
    {
        $resume = session()->pull('resume_booking');

        if (! is_array($resume)) {
            return;
        }

        $date = (string) ($resume['selectedDate'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $this->selectedDate = $date;
        }

        $duration = (int) ($resume['durationMinutes'] ?? 0);
        if ($duration >= $this->minDuration && $duration <= $this->maxDuration && ($duration % $this->slotStep) === 0) {
            $this->durationMinutes = $duration;
        }

        $preference = (string) ($resume['preference'] ?? 'any');
        if (in_array($preference, ['any', 'indoor', 'outdoor'], true)) {
            $this->preference = $preference;
        }

        $startAt = (string) ($resume['selectedStartAt'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $startAt) === 1) {
            $this->selectedStartAt = $startAt;
        }

        $quantities = $resume['rentalQuantities'] ?? [];
        if (! is_array($quantities)) {
            $quantities = [];
        }

        $activeCodes = RentalItem::query()->where('is_active', true)->pluck('code')->all();

        $this->rentalQuantities = collect($quantities)
            ->only($activeCodes)
            ->filter(fn ($qty): bool => is_numeric($qty) && (int) $qty > 0)
            ->map(fn ($qty): int => (int) $qty)
            ->all();

        if ($this->selectedStartAt !== '') {
            $this->showConfirmSheet = true;
        }
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedStartAt = '';
        $this->conflictError = '';
        $this->nearestAlternatives = [];
        $this->resetRentalSelections();
    }

    public function setPreference(string $preference): void
    {
        if (! in_array($preference, ['any', 'indoor', 'outdoor'], true)) {
            return;
        }

        $this->preference = $preference;
        $this->selectedStartAt = '';
        $this->conflictError = '';
        $this->nearestAlternatives = [];
        $this->resetRentalSelections();
    }

    public function increaseDuration(): void
    {
        $next = $this->durationMinutes + $this->slotStep;
        if ($next <= $this->maxDuration) {
            $this->durationMinutes = $next;
            $this->conflictError = '';
            $this->nearestAlternatives = [];
        }
    }

    public function decreaseDuration(): void
    {
        $prev = $this->durationMinutes - $this->slotStep;
        if ($prev >= $this->minDuration) {
            $this->durationMinutes = $prev;
            $this->conflictError = '';
            $this->nearestAlternatives = [];
        }
    }

    public function selectTime(string $startAtIso): void
    {
        if ($this->selectedStartAt !== $startAtIso) {
            $this->resetRentalSelections();
        }
        $this->selectedStartAt = $startAtIso;
        $this->conflictError = '';
        $this->nearestAlternatives = [];
    }

    public function selectFirstAvailable(CustomerAvailabilityService $availability): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        try {
            $day = $availability->dayAvailability(
                $this->selectedDate,
                $this->durationMinutes,
                $this->courtPreferenceEnum()
            );

            if ($day['first_available'] !== null) {
                $nextStart = (string) $day['first_available']['start_at'];
                if ($this->selectedStartAt !== $nextStart) {
                    $this->resetRentalSelections();
                }
                $this->selectedStartAt = $nextStart;
                $this->conflictError = '';
                $this->nearestAlternatives = [];
            }
        } catch (BookingRuleException) {
            // Leave unselected if date unavailable
        }
    }

    public function incrementRental(string $code, RentalService $rentals): void
    {
        if ($this->selectedStartAt === '') {
            $this->rentalError = 'Pick a time slot first.';

            return;
        }

        $current = (int) ($this->rentalQuantities[$code] ?? 0);
        $item = $this->findActiveRentalItem($code);

        if ($item === null) {
            $this->rentalError = 'This gear item is no longer available.';

            return;
        }

        $available = $this->resolveAvailableStock($item, $rentals);

        if ($current >= $available) {
            $this->rentalError = $available <= 0
                ? "{$item->name} is out of stock for this slot."
                : "Only {$available} left for {$item->name}.";

            return;
        }

        $this->rentalError = '';
        $this->rentalQuantities[$code] = $current + 1;
    }

    public function decrementRental(string $code): void
    {
        $this->rentalError = '';
        $current = (int) ($this->rentalQuantities[$code] ?? 0);
        $this->rentalQuantities[$code] = max(0, $current - 1);
    }

    private function resolveAvailableStock(RentalItem $item, RentalService $rentals): int
    {
        if ($this->selectedStartAt !== '') {
            try {
                $startUtc = CarbonImmutable::parse($this->selectedStartAt)->utc();
                $endUtc = $startUtc->addMinutes($this->durationMinutes);

                return $rentals->availableStockForWindow($item, $startUtc, $endUtc);
            } catch (\Throwable) {
                // Fall back to selected day window if timestamp is unparseable
            }
        }

        $dayManila = CarbonImmutable::createFromFormat('Y-m-d', $this->selectedDate, 'Asia/Manila')
            ?: CarbonImmutable::now('Asia/Manila');

        return $rentals->availableStockForWindow(
            $item,
            $dayManila->startOfDay()->utc(),
            $dayManila->endOfDay()->utc()
        );
    }

    #[Computed]
    public function grandTotalCentavos(): int
    {
        if (! $this->tablesReady() || $this->selectedStartAt === '') {
            return 0;
        }

        $courtPriceCentavos = 0;
        try {
            $dayData = app(CustomerAvailabilityService::class)->dayAvailability(
                $this->selectedDate,
                $this->durationMinutes,
                $this->courtPreferenceEnum()
            );
            $allSlots = array_merge(
                $dayData['periods']['morning'],
                $dayData['periods']['afternoon'],
                $dayData['periods']['evening']
            );
            foreach ($allSlots as $slot) {
                if ($slot['start_at'] === $this->selectedStartAt) {
                    $courtPriceCentavos = (int) $slot['price_centavos'];
                    break;
                }
            }
        } catch (BookingRuleException) {
            return 0;
        }

        $rentalsTotalCentavos = 0;
        foreach (RentalItem::query()->where('is_active', true)->get() as $item) {
            $qty = (int) ($this->rentalQuantities[$this->rentalItemKey($item)] ?? 0);
            if ($qty > 0) {
                $blocks = max(1, (int) ceil($this->durationMinutes / max(1, (int) $item->block_minutes)));
                $rentalsTotalCentavos += ((int) $item->price_per_block_centavos) * $blocks * $qty;
            }
        }

        return $courtPriceCentavos + $rentalsTotalCentavos;
    }

    public function openConfirmSheet(): void
    {
        if ($this->selectedStartAt === '') {
            return;
        }

        $this->conflictError = '';
        $this->nearestAlternatives = [];
        $this->showConfirmSheet = true;
    }

    public function closeConfirmSheet(): void
    {
        $this->showConfirmSheet = false;
        $this->conflictError = '';
        $this->nearestAlternatives = [];
    }

    public function pickNearestAlternative(string $startAtIso): void
    {
        $this->selectedStartAt = $startAtIso;
        $this->conflictError = '';
        $this->nearestAlternatives = [];
    }

    public function holdCourt(
        BookingService $bookingService,
        RentalService $rentalService,
        CustomerAvailabilityService $availability,
    ): void {
        if (! $this->tablesReady()) {
            return;
        }

        if (! auth()->check()) {
            // Reservations require an account. Stash the selection so the
            // customer resumes exactly where they left off after logging in.
            $this->stashPendingReservation();
            $this->redirect(route('login', absolute: false), navigate: false);

            return;
        }

        $validated = $this->validate([
            'selectedStartAt' => ['required', 'string'],
            'durationMinutes' => ['required', 'integer'],
            'customerName' => ['required', 'string', 'max:120'],
            'customerPhone' => ['required', 'string', 'max:30'],
        ], [
            'selectedStartAt.required' => 'Please pick a play time first.',
            'customerName.required' => 'Please enter your name.',
            'customerPhone.required' => 'Please enter your mobile number.',
        ]);

        $preferenceEnum = $this->courtPreferenceEnum();
        $startUtc = CarbonImmutable::parse($validated['selectedStartAt'])->utc();
        $duration = (int) $validated['durationMinutes'];

        try {
            $booking = DB::transaction(function () use (
                $validated,
                $preferenceEnum,
                $startUtc,
                $duration,
                $bookingService,
                $rentalService,
            ) {
                $actor = auth()->user();

                $created = $bookingService->createBooking([
                    'customer_name' => trim($validated['customerName']),
                    'customer_phone' => trim($validated['customerPhone']),
                    'start_at' => $startUtc,
                    'duration_minutes' => $duration,
                    'source' => BookingSource::Online,
                    'court_preference' => $preferenceEnum,
                    'strict_preference' => $preferenceEnum !== null,
                ], $actor);

                foreach ($this->rentalQuantities as $code => $qty) {
                    if ($qty <= 0) {
                        continue;
                    }

                    $item = $this->findActiveRentalItem((string) $code);

                    if ($item === null) {
                        throw new RentalRuleException('Selected rental item is no longer available.');
                    }

                    $rentalService->attachToBooking($item, $created, (int) $qty, $actor);
                }

                return $created;
            });

            $this->redirectRoute('customer.pay', ['token' => $booking->public_token], navigate: false);
        } catch (SlotConflictException) {
            $this->conflictError = 'That time was just taken — pick a nearby time below.';
            $this->nearestAlternatives = $availability->nearestAlternatives($startUtc, $duration, $preferenceEnum, 4);
        } catch (BookingRuleException|RentalRuleException $e) {
            $this->conflictError = $e->getMessage();
        }
    }

    public function render(
        SettingService $settings,
        SiteSettingService $siteSettings,
        CustomerAvailabilityService $availability,
        RentalService $rentals,
    ): View {
        if (! $this->tablesReady()) {
            return view('livewire.customer.book', [
                'tablesReady' => false,
                'headline' => 'Book your pickleball court in two taps.',
                'heroImageUrl' => null,
                'totalCourts' => 0,
                'courtsInUse' => 0,
                'dateChips' => [],
                'periods' => ['morning' => [], 'afternoon' => [], 'evening' => []],
                'firstAvailable' => null,
                'rentalItems' => [],
                'selectedSlot' => null,
                'rentalsTotalCentavos' => 0,
                'grandTotalCentavos' => 0,
                'rentalLines' => [],
                'cancelPolicyText' => 'Free cancellation up to 2 hours before start.',
                'holdMinutes' => 30,
                'upcomingOpenPlay' => collect(),
                'courtOccupancy' => [],
                'houseRules' => '',
                'venueAddress' => 'Metro Manila',
            ]);
        }

        $branding = $siteSettings->all();
        $nowUtc = CarbonImmutable::now('UTC');
        $activeCourts = Court::query()->where('is_active', true)->get(['id', 'name', 'type']);
        $totalCourts = $activeCourts->count();
        $hasIndoor = $activeCourts->contains(fn (Court $c): bool => $c->type === CourtType::Indoor);
        $hasOutdoor = $activeCourts->contains(fn (Court $c): bool => $c->type === CourtType::Outdoor);

        $headline = trim((string) ($branding['hero_headline'] ?? ''));
        if ($headline === '' || ($hasIndoor && $hasOutdoor && stripos($headline, 'Dedicated Indoor Courts') !== false)) {
            $headline = 'Book your pickleball court in two taps.';
        }

        $occupying = Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])
            ->where('start_at', '<=', $nowUtc)
            ->where('end_at', '>', $nowUtc)
            ->get(['court_id', 'end_at']);

        $courtsInUse = $occupying->pluck('court_id')->unique()->count();

        $courtOccupancy = $activeCourts
            ->map(function (Court $court) use ($occupying, $nowUtc): array {
                $current = $occupying->firstWhere('court_id', $court->id);
                $rawMinutes = $current !== null ? max(1, (int) ceil($nowUtc->diffInMinutes($current->end_at))) : 0;
                $roundedMinutes = $rawMinutes > 0 ? (int) (ceil($rawMinutes / 5) * 5) : 0;

                return [
                    'court' => $court->name,
                    'occupied' => $current !== null,
                    'minutes_left' => $roundedMinutes,
                ];
            })
            ->all();

        $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $maxDays = min(7, max(1, $settings->getInt('max_advance_days', 7)));
        $preferenceEnum = $this->courtPreferenceEnum();

        $dateChips = [];
        for ($i = 0; $i < $maxDays; $i++) {
            $d = $todayManila->addDays($i);
            $dateStr = $d->format('Y-m-d');
            $hasOpenings = false;

            try {
                $cacheKey = sprintf('book:chip:%s:%d:%s', $dateStr, $this->durationMinutes, $this->preference);
                $hasOpenings = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($availability, $dateStr, $preferenceEnum): bool {
                    $probe = $availability->dayAvailability($dateStr, $this->durationMinutes, $preferenceEnum);

                    return $probe['first_available'] !== null;
                });
            } catch (BookingRuleException) {
                $hasOpenings = false;
            }

            $dateChips[] = [
                'date' => $dateStr,
                'dayLabel' => $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : $d->format('D')),
                'dateLabel' => $d->format('M j'),
                'hasOpenings' => $hasOpenings,
            ];
        }

        $dayData = [
            'periods' => ['morning' => [], 'afternoon' => [], 'evening' => []],
            'first_available' => null,
            'rental_items' => [],
        ];

        try {
            $dayData = $availability->dayAvailability($this->selectedDate, $this->durationMinutes, $preferenceEnum);
        } catch (BookingRuleException) {
            // Keep empty fallback for invalid/out-of-range query
        }

        $allSlots = array_merge(
            $dayData['periods']['morning'],
            $dayData['periods']['afternoon'],
            $dayData['periods']['evening']
        );

        $selectedSlot = null;
        foreach ($allSlots as $slot) {
            if ($slot['start_at'] === $this->selectedStartAt) {
                $selectedSlot = $slot;
                break;
            }
        }

        // Compute half-open session range [selectedStartUtc, selectedEndUtc) for multi-slot highlighting
        $selectedStartUtc = null;
        $selectedEndUtc = null;
        if ($selectedSlot !== null) {
            try {
                $selectedStartUtc = CarbonImmutable::parse($selectedSlot['start_at'])->utc();
                $selectedEndUtc = $selectedStartUtc->addMinutes($this->durationMinutes);
            } catch (\Throwable) {
                $selectedStartUtc = null;
                $selectedEndUtc = null;
            }
        }

        foreach (['morning', 'afternoon', 'evening'] as $periodKey) {
            foreach ($dayData['periods'][$periodKey] as &$slotItem) {
                $state = 'default';
                if ($selectedStartUtc !== null && $selectedEndUtc !== null) {
                    $slotStartUtc = CarbonImmutable::parse($slotItem['start_at'])->utc();
                    if ($slotStartUtc->eq($selectedStartUtc)) {
                        $state = 'start';
                    } elseif ($slotStartUtc->gt($selectedStartUtc) && $slotStartUtc->lt($selectedEndUtc)) {
                        $state = 'covered';
                    }
                }
                $slotItem['selection_state'] = $state;
            }
            unset($slotItem);
        }

        if (
            $this->showConfirmSheet
            && $selectedSlot === null
            && $this->conflictError === ''
            && $this->selectedStartAt !== ''
        ) {
            $this->conflictError = 'That time is no longer available — pick a nearby time below.';
            try {
                $this->nearestAlternatives = $availability->nearestAlternatives(
                    CarbonImmutable::parse($this->selectedStartAt)->utc(),
                    $this->durationMinutes,
                    $preferenceEnum,
                    4
                );
            } catch (\Throwable) {
                $this->nearestAlternatives = [];
            }
        }

        $activeRentalModels = RentalItem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->keyBy(fn (RentalItem $item): string => $this->rentalItemKey($item));

        $rentalItems = collect($dayData['rental_items'])->map(function (array $item) use ($activeRentalModels, $rentals): array {
            $key = trim((string) ($item['code'] ?? '')) !== ''
                ? trim((string) $item['code'])
                : (string) ($item['id'] ?? '');
            $item['key'] = $key;
            $model = $activeRentalModels->get($key);
            if ($model !== null) {
                $item['available_qty'] = $this->resolveAvailableStock($model, $rentals);
            }

            return $item;
        })->all();

        $rentalsTotalCentavos = 0;
        $rentalLines = [];
        foreach ($rentalItems as $item) {
            $qty = (int) ($this->rentalQuantities[$item['key']] ?? 0);
            if ($qty > 0) {
                $blockMinutes = max(1, (int) $item['block_minutes']);
                $blocks = max(1, (int) ceil($this->durationMinutes / $blockMinutes));
                $lineTotal = ((int) $item['price_per_block_centavos']) * $blocks * $qty;
                $rentalsTotalCentavos += $lineTotal;
                $rentalLines[] = [
                    'name' => $item['name'],
                    'qty' => $qty,
                    'blocks' => $blocks,
                    'block_minutes' => $blockMinutes,
                    'price_per_block_centavos' => (int) $item['price_per_block_centavos'],
                    'total_centavos' => $lineTotal,
                ];
            }
        }

        $courtPriceCentavos = $selectedSlot !== null ? (int) $selectedSlot['price_centavos'] : 0;
        $grandTotalCentavos = $courtPriceCentavos + $rentalsTotalCentavos;

        $upcomingOpenPlay = collect();
        if (Schema::hasTable('open_play_sessions')) {
            $upcomingOpenPlay = OpenPlaySession::query()
                ->with(['court', 'signups'])
                ->where('status', OpenPlaySessionStatus::Scheduled)
                ->where('end_at', '>', $nowUtc)
                ->where('title', 'not like', 'Probe %')
                ->where('title', 'not like', 'Sim %')
                ->orderBy('start_at')
                ->limit(2)
                ->get()
                ->map(function (OpenPlaySession $session): array {
                    $taken = $session->signups->filter(fn ($s): bool => $s->status->occupiesSpot())->count();

                    return [
                        'title' => $session->title,
                        'start_manila' => $session->start_at->toImmutable()->setTimezone('Asia/Manila'),
                        'end_manila' => $session->end_at->toImmutable()->setTimezone('Asia/Manila'),
                        'court_type' => ucfirst($session->court?->type?->value ?? 'court'),
                        'skill_label' => $session->skillRangeLabel(),
                        'price_centavos' => $session->price_per_player_centavos,
                        'spots_left' => max(0, $session->max_players - $taken),
                    ];
                });
        }

        $venueName = $siteSettings->venueName();
        $venueAddress = (string) (($branding['address'] ?? '') !== '' ? $branding['address'] : $settings->get('venue_address', ''));

        return view('livewire.customer.book', [
            'tablesReady' => true,
            'headline' => $headline,
            'heroImageUrl' => ($branding['hero_image_path'] ?? '') !== '' ? Storage::disk('public')->url($branding['hero_image_path']) : null,
            'totalCourts' => $totalCourts,
            'courtsInUse' => $courtsInUse,
            'dateChips' => $dateChips,
            'periods' => $dayData['periods'],
            'firstAvailable' => $dayData['first_available'],
            'rentalItems' => $rentalItems,
            'selectedSlot' => $selectedSlot,
            'rentalsTotalCentavos' => $rentalsTotalCentavos,
            'rentalLines' => $rentalLines,
            'grandTotalCentavos' => $grandTotalCentavos,
            'cancelPolicyText' => (string) $settings->get('cancellation_policy_text', 'Free cancellation up to 2 hours before start.'),
            'holdMinutes' => $settings->getInt('payment_hold_minutes', 30),
            'upcomingOpenPlay' => $upcomingOpenPlay,
            'courtOccupancy' => $courtOccupancy,
            'houseRules' => trim((string) ($branding['house_rules'] ?? '')),
            'venueAddress' => $venueAddress,
        ])->title($siteSettings->pageTitle('Book a Court'));
    }

    /**
     * Privacy-safe group label for the public occupancy board: first name plus
     * last initial, defensively truncated for long names.
     */
    private function groupLabel(?string $customerName): string
    {
        $name = trim((string) $customerName);

        if ($name === '') {
            return 'Reserved group';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $first = mb_substr($parts[0], 0, 20);
        $lastInitial = isset($parts[1]) && $parts[1] !== ''
            ? ' '.mb_strtoupper(mb_substr($parts[1], 0, 1)).'.'
            : '';

        return 'Group '.$first.$lastInitial;
    }

    private function courtPreferenceEnum(): ?CourtType
    {
        return match ($this->preference) {
            'indoor' => CourtType::Indoor,
            'outdoor' => CourtType::Outdoor,
            default => null,
        };
    }

    private ?bool $tablesReadyCache = null;

    private function tablesReady(): bool
    {
        if ($this->tablesReadyCache !== null) {
            return $this->tablesReadyCache;
        }

        return $this->tablesReadyCache = Schema::hasTable('courts')
            && Schema::hasTable('settings')
            && Schema::hasTable('operating_hours');
    }
}
