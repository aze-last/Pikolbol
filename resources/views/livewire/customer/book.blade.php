<div
    class="space-y-5 sm:space-y-6 min-w-0"
    wire:poll.30s
    x-data="{
        syncSavedDetails() {
            try {
                const raw = localStorage.getItem('pikolbol_customer_details');
                if (!raw) return;
                const saved = JSON.parse(raw);
                if (saved?.name && !$wire.customerName) $wire.set('customerName', saved.name, false);
                if (saved?.phone && !$wire.customerPhone) $wire.set('customerPhone', saved.phone, false);
            } catch (e) {}
        },
        rememberDetails() {
            try {
                if ($wire.customerName || $wire.customerPhone) {
                    localStorage.setItem('pikolbol_customer_details', JSON.stringify({
                        name: $wire.customerName,
                        phone: $wire.customerPhone,
                    }));
                }
            } catch (e) {}
        }
    }"
    x-init="syncSavedDetails()"
    x-effect="document.body.style.overflow = @json($showConfirmSheet) ? 'hidden' : ''"
    @keydown.escape.window="if (@json($showConfirmSheet)) $wire.closeConfirmSheet()"
>
    {{-- Compact Editorial Hero: keeps date & time picker reachable on mobile --}}
    <section class="relative overflow-hidden rounded-3xl bg-[var(--court-dark)] text-white min-h-[250px] sm:min-h-[360px] p-5 sm:p-8 flex flex-col justify-between gap-5 shadow-md">
        <img
            src="{{ $heroImageUrl ?? asset('images/hero-court.webp') }}"
            alt="Pickleball paddles and volt yellow pickleballs on emerald acrylic court"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
        >
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#093D2E]/85 via-[#093D2E]/55 to-[#093D2E]/92"
            aria-hidden="true"
        ></div>

        <div class="relative z-10 flex flex-col items-start sm:items-center sm:text-center gap-3 max-w-3xl sm:mx-auto min-w-0">
            <div class="inline-flex flex-wrap items-center gap-2 rounded-full border border-white/25 bg-[var(--court-dark)]/80 backdrop-blur-md px-3.5 py-1 text-[11px] sm:text-xs font-bold uppercase tracking-[0.08em] text-white">
                <span class="inline-block h-2 w-2 rounded-full bg-[var(--ball)]" aria-hidden="true"></span>
                <span>Laro tayo!</span>
                <span aria-hidden="true">&bull;</span>
                @if ($tablesReady && $totalCourts > 0)
                    <span class="tabular-nums">{{ $courtsInUse }} of {{ $totalCourts }} courts in play</span>
                @else
                    <span>Instant Court Booking</span>
                @endif
            </div>

            <h1 class="font-[family-name:var(--font-display)] text-3xl sm:text-5xl font-extrabold tracking-[-0.025em] leading-[1.08] text-white break-words">
                {{ $headline }}
            </h1>

            <p class="text-sm sm:text-base text-white/90 max-w-2xl leading-relaxed">
                @if ($tablesReady && $firstAvailable !== null)
                    Pick a time block, enter your name and mobile, and lock your court in seconds. Next opening:
                    <strong class="font-bold text-[var(--ball)] tabular-nums">{{ \Carbon\CarbonImmutable::parse($firstAvailable['start_at_manila'])->format('D g:i A') }}</strong>
                    (&#8369;{{ number_format((int) round($firstAvailable['price_centavos'] / 100)) }}).
                @else
                    Live time blocks, transparent pricing, and instant {{ $holdMinutes }}-minute court holds.
                @endif
            </p>

            <div class="flex flex-wrap items-center gap-2.5 pt-0.5 w-full sm:w-auto sm:justify-center">
                @if ($tablesReady && $firstAvailable !== null)
                    <button
                        type="button"
                        wire:click="selectFirstAvailable"
                        class="min-h-12 flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 rounded-full bg-[var(--ball)] px-4 sm:px-7 text-sm sm:text-base font-extrabold text-[var(--ink)] whitespace-nowrap shadow-sm transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                    >
                        <svg width="16" height="16" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd"/></svg>
                        <span>First available</span>
                    </button>
                @else
                    <a
                        href="#book-slots"
                        class="min-h-12 flex-1 sm:flex-initial inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-6 text-sm sm:text-base font-extrabold text-[var(--ink)] shadow-sm transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                    >
                        Book a Court
                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                    <a
                        href="{{ route('customer.open-play') }}"
                        class="min-h-12 flex-1 sm:flex-initial inline-flex items-center justify-center rounded-full bg-[var(--paper)] px-5 sm:px-6 text-sm sm:text-base font-bold text-[var(--ink)] shadow-sm transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                    >
                        Open Play
                    </a>
                @endif
            </div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-3 border-t border-white/15">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs sm:text-sm font-medium text-white/90 min-w-0">
                <span class="inline-flex items-center gap-1.5 min-w-0">
                    <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                    <span class="truncate">{{ $venueAddress }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 shrink-0">
                    <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    <span>{{ $holdMinutes }}-min hold &bull; QR Pass</span>
                </span>
                @if (count($rentalItems) > 0)
                    <span class="hidden sm:inline-flex items-center gap-1.5 shrink-0">
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        <span>Paddles on-site</span>
                    </span>
                @endif
            </div>

            @if ($tablesReady && $upcomingOpenPlay->isNotEmpty())
                @php $nextOp = $upcomingOpenPlay->first(); @endphp
                <a
                    href="{{ route('customer.open-play') }}"
                    class="min-h-12 rounded-2xl border border-white/20 bg-[var(--card)]/95 backdrop-blur-md text-[var(--ink)] px-3.5 py-2 flex items-center justify-between gap-3 shadow-md transition-[transform,background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-[var(--card)] active:scale-[0.98] lg:min-w-[310px]"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="rounded-xl bg-[var(--ball)] px-2.5 py-1 text-center shrink-0">
                            <p class="text-xs font-extrabold text-[var(--ink)] tabular-nums leading-tight">{{ $nextOp['start_manila']->format('g:i A') }}</p>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink)]">{{ $nextOp['start_manila']->format('D, M j') }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--court)]">Next Open Play</p>
                            <p class="text-sm font-extrabold text-[var(--ink)] truncate">{{ $nextOp['title'] }}</p>
                        </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-[var(--court)] px-3 py-1 text-xs font-bold text-white">Join</span>
                </a>
            @endif
        </div>
    </section>

    @if ($tablesReady)
        {{-- Primary Booking Workbench --}}
        <section id="book-slots" aria-label="Book a court" class="space-y-4 scroll-mt-20">
            {{-- 1. 7-Day Date Strip --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)]">
                        1. Pick a day
                    </h2>
                    <span class="text-xs font-medium text-[var(--ink-soft)]">All times Asia/Manila</span>
                </div>

                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1">
                    @foreach ($dateChips as $chip)
                        @php $isSelected = $selectedDate === $chip['date']; @endphp
                        <button
                            type="button"
                            wire:click="selectDate('{{ $chip['date'] }}')"
                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            class="min-h-14 min-w-[5.1rem] shrink-0 rounded-2xl px-3.5 py-2 flex flex-col items-center justify-center border text-center transition-[transform,background-color,border-color] duration-150 ease-[var(--ease-out)] active:scale-95 {{ $isSelected ? 'border-[var(--court)] bg-[var(--court)] text-white shadow-xs' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)] sm:hover:border-[var(--court)]' }}"
                        >
                            <span class="text-[11px] font-semibold {{ $isSelected ? 'text-white/85' : 'text-[var(--ink-soft)]' }}">
                                {{ $chip['dayLabel'] }}
                            </span>
                            <span class="text-sm font-bold tabular-nums flex items-center gap-1.5">
                                <span>{{ $chip['dateLabel'] }}</span>
                                <span
                                    class="inline-block h-2 w-2 rounded-full {{ $chip['hasOpenings'] ? ($isSelected ? 'bg-[var(--ball)]' : 'bg-[var(--court)]') : 'bg-[var(--line)]' }}"
                                    title="{{ $chip['hasOpenings'] ? 'Slots available' : 'No openings' }}"
                                ></span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Duration + Court Type Strip --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Duration</p>
                        <p class="text-base font-extrabold text-[var(--ink)] tabular-nums">{{ $durationMinutes }} min</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="decreaseDuration"
                            aria-label="Decrease duration"
                            @disabled($durationMinutes <= $minDuration)
                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-lg font-bold text-[var(--ink)] disabled:opacity-40 sm:hover:border-[var(--court)] active:scale-95 transition-[transform,border-color] duration-150 ease-[var(--ease-out)]"
                        >
                            &minus;
                        </button>
                        <button
                            type="button"
                            wire:click="increaseDuration"
                            aria-label="Increase duration"
                            @disabled($durationMinutes >= $maxDuration)
                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-lg font-bold text-[var(--ink)] disabled:opacity-40 sm:hover:border-[var(--court)] active:scale-95 transition-[transform,border-color] duration-150 ease-[var(--ease-out)]"
                        >
                            +
                        </button>
                    </div>
                </div>

                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3.5 flex flex-col justify-center gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Court preference</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['any' => 'Any', 'indoor' => 'Indoor', 'outdoor' => 'Outdoor'] as $key => $label)
                            @php $prefActive = $preference === $key; @endphp
                            <button
                                type="button"
                                wire:click="setPreference('{{ $key }}')"
                                aria-pressed="{{ $prefActive ? 'true' : 'false' }}"
                                class="min-h-12 rounded-full px-3 text-sm font-semibold transition-[transform,background-color,border-color] duration-150 ease-[var(--ease-out)] active:scale-95 {{ $prefActive ? 'bg-[var(--court)] text-white shadow-xs' : 'bg-[var(--paper)] text-[var(--ink)] border border-[var(--line)] sm:hover:border-[var(--court)]' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 2. Time Slots Grouped by Period --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)]">
                        2. Pick a time
                    </h2>
                    <span class="text-xs font-medium text-[var(--ink-soft)]">Auto-assigned court</span>
                </div>

                @php
                    $totalAvailableSlots = count($periods['morning']) + count($periods['afternoon']) + count($periods['evening']);
                @endphp

                @if ($totalAvailableSlots === 0)
                    <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-6 text-center space-y-2">
                        <p class="text-base font-bold text-[var(--ink)]">No openings on this day</p>
                        <p class="text-sm text-[var(--ink-soft)]">Try switching court preference to Any or tap another day above.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach (['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening'] as $periodKey => $periodTitle)
                            @if ($periods[$periodKey] !== [])
                                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-xs font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">{{ $periodTitle }}</h3>
                                        <span class="text-xs font-medium tabular-nums text-[var(--ink-soft)]">{{ count($periods[$periodKey]) }} times</span>
                                    </div>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2.5">
                                        @foreach ($periods[$periodKey] as $slot)
                                            @php
                                                $isSlotSelected = $selectedStartAt === $slot['start_at'];
                                                $slotEndLabel = \Carbon\CarbonImmutable::parse($slot['end_at_manila'])->format('g:i A');
                                                $openCourts = (int) ($slot['available_courts_count'] ?? 0);
                                            @endphp
                                            <button
                                                type="button"
                                                wire:click="selectTime('{{ $slot['start_at'] }}')"
                                                aria-pressed="{{ $isSlotSelected ? 'true' : 'false' }}"
                                                class="min-h-14 rounded-2xl px-3.5 py-2.5 border text-left flex items-center justify-between gap-2 transition-[transform,background-color,border-color] duration-150 ease-[var(--ease-out)] active:scale-[0.97] {{ $isSlotSelected ? 'border-[var(--court)] bg-[var(--ball)] text-[var(--ink)] ring-2 ring-[var(--court)] shadow-xs' : 'border-[var(--line)] bg-[var(--paper)] text-[var(--ink)] sm:hover:border-[var(--court)]' }}"
                                            >
                                                <div class="min-w-0">
                                                    <p class="text-sm font-extrabold tabular-nums whitespace-nowrap">{{ $slot['label'] }}</p>
                                                    <p class="text-[11px] font-medium tabular-nums truncate {{ $isSlotSelected ? 'text-[var(--ink)]/80' : 'text-[var(--ink-soft)]' }}">
                                                        to {{ $slotEndLabel }}@if ($openCourts === 1) &bull; Last court @endif
                                                    </p>
                                                </div>
                                                <span class="shrink-0 text-sm font-extrabold tabular-nums text-[var(--court-dark)] whitespace-nowrap">
                                                    &#8369;{{ number_format((int) round($slot['price_centavos'] / 100)) }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Inline Rental Add-Ons --}}
            @if ($rentalItems !== [])
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
                    <button
                        type="button"
                        wire:click="toggleRentals"
                        aria-expanded="{{ $showRentals ? 'true' : 'false' }}"
                        class="min-h-12 w-full flex items-center justify-between gap-3 text-left"
                    >
                        <div>
                            <p class="text-base font-bold text-[var(--ink)]">Add paddles or balls</p>
                            <p class="text-xs text-[var(--ink-soft)]">Optional gear ready at the counter</p>
                        </div>
                        <span class="rounded-full border border-[var(--line)] bg-[var(--paper)] px-3.5 py-1.5 text-xs font-bold text-[var(--ink)] shrink-0">
                            {{ $showRentals ? 'Hide' : 'Show gear' }}
                        </span>
                    </button>

                    @if ($showRentals || array_sum($rentalQuantities) > 0)
                        <div class="divide-y divide-[var(--line)] border-t border-[var(--line)] pt-2">
                            @foreach ($rentalItems as $item)
                                @php
                                    $qty = (int) ($rentalQuantities[$item['code']] ?? 0);
                                    $blocks = max(1, (int) ceil($durationMinutes / max(1, (int) $item['block_minutes'])));
                                    $itemPriceCentavos = ((int) $item['price_per_block_centavos']) * $blocks;
                                @endphp
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[var(--ink)] truncate">{{ $item['name'] }}</p>
                                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                                            &#8369;{{ number_format((int) round($itemPriceCentavos / 100)) }} &bull; {{ $item['available_qty'] }} left
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            wire:click="decrementRental('{{ $item['code'] }}')"
                                            aria-label="Remove {{ $item['name'] }}"
                                            @disabled($qty <= 0)
                                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] font-bold text-lg text-[var(--ink)] disabled:opacity-40 active:scale-95 transition-[transform,border-color] duration-150 ease-[var(--ease-out)]"
                                        >
                                            &minus;
                                        </button>
                                        <span class="w-6 text-center text-sm font-bold tabular-nums">{{ $qty }}</span>
                                        <button
                                            type="button"
                                            wire:click="incrementRental('{{ $item['code'] }}')"
                                            aria-label="Add {{ $item['name'] }}"
                                            @disabled($qty >= $item['available_qty'])
                                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] font-bold text-lg text-[var(--ink)] disabled:opacity-40 active:scale-95 transition-[transform,border-color] duration-150 ease-[var(--ease-out)]"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- Sticky Bottom CTA Bar --}}
        @if ($selectedSlot !== null)
            <div
                class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--line)] bg-[var(--card)]/95 backdrop-blur-md px-4 py-3 shadow-lg"
                style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));"
            >
                <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[var(--ink-soft)] truncate tabular-nums">
                            {{ \Carbon\CarbonImmutable::parse($selectedSlot['start_at_manila'])->format('D, M j') }} &bull; {{ $selectedSlot['label'] }} ({{ $durationMinutes }}m)
                        </p>
                        <p class="text-lg font-extrabold text-[var(--ink)] tabular-nums">
                            &#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="openConfirmSheet"
                        class="min-h-12 shrink-0 rounded-full bg-[var(--court)] px-6 text-base font-bold text-white shadow-sm sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150 ease-[var(--ease-out)]"
                    >
                        Continue
                    </button>
                </div>
            </div>
        @endif

        {{-- Confirm Bottom Sheet (100dvh safe) --}}
        @if ($showConfirmSheet && $selectedStartAt !== '')
            @php
                $sheetStartManila = $selectedSlot !== null
                    ? \Carbon\CarbonImmutable::parse($selectedSlot['start_at_manila'])
                    : \Carbon\CarbonImmutable::parse($selectedStartAt)->setTimezone('Asia/Manila');
                $sheetEndManila = $selectedSlot !== null
                    ? \Carbon\CarbonImmutable::parse($selectedSlot['end_at_manila'])
                    : $sheetStartManila->addMinutes($durationMinutes);
            @endphp
            <div
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-[2px] p-0 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="confirm-sheet-title"
            >
                <div
                    class="w-full sm:max-w-lg max-h-[92dvh] overflow-y-auto overscroll-contain rounded-t-3xl sm:rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4 shadow-xl"
                    style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));"
                >
                    <div class="mx-auto h-1.5 w-10 rounded-full bg-[var(--line)] sm:hidden" aria-hidden="true"></div>

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="confirm-sheet-title" class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)]">
                                Hold your court
                            </h2>
                            <p class="text-sm text-[var(--ink-soft)] tabular-nums">
                                {{ $sheetStartManila->format('D, M j \a\t g:i A') }} &ndash; {{ $sheetEndManila->format('g:i A') }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeConfirmSheet"
                            aria-label="Close confirm sheet"
                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-base font-bold text-[var(--ink)] flex items-center justify-center shrink-0"
                        >
                            &times;
                        </button>
                    </div>

                    @if ($conflictError !== '')
                        <div role="alert" class="rounded-2xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3.5 space-y-2">
                            <p class="text-sm font-bold text-[var(--ink)]">{{ $conflictError }}</p>
                            @if ($nearestAlternatives !== [])
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($nearestAlternatives as $alt)
                                        <button
                                            type="button"
                                            wire:click="pickNearestAlternative('{{ $alt['start_at'] }}')"
                                            class="min-h-12 rounded-full border border-[var(--court)] bg-white px-4 text-sm font-semibold text-[var(--court)] tabular-nums"
                                        >
                                            {{ $alt['label'] }} &bull; &#8369;{{ number_format((int) round($alt['price_centavos'] / 100)) }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <form wire:submit="holdCourt" @submit="rememberDetails()" class="space-y-4">
                        <div>
                            <label for="customerName" class="block text-sm font-semibold text-[var(--ink)]">Your name</label>
                            <input
                                id="customerName"
                                type="text"
                                wire:model="customerName"
                                autocomplete="name"
                                placeholder="e.g., Mia Santos"
                                class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                            >
                            @error('customerName')
                                <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="customerPhone" class="block text-sm font-semibold text-[var(--ink)]">Mobile number (GCash / SMS pass)</label>
                            <input
                                id="customerPhone"
                                type="tel"
                                inputmode="tel"
                                wire:model="customerPhone"
                                autocomplete="tel"
                                placeholder="09171234567"
                                class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                            >
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($selectedSlot !== null)
                            <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-1.5 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-[var(--ink-soft)]">Court ({{ $durationMinutes }} min, {{ ucfirst($preference) }})</span>
                                    <span class="font-semibold tabular-nums">&#8369;{{ number_format((int) round($selectedSlot['price_centavos'] / 100)) }}</span>
                                </div>
                                @if ($rentalsTotalCentavos > 0)
                                    <div class="flex justify-between">
                                        <span class="text-[var(--ink-soft)]">Gear rentals</span>
                                        <span class="font-semibold tabular-nums">&#8369;{{ number_format((int) round($rentalsTotalCentavos / 100)) }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between border-t border-[var(--line)] pt-2 text-base font-extrabold text-[var(--ink)]">
                                    <span>Total due</span>
                                    <span class="tabular-nums">&#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}</span>
                                </div>
                            </div>
                        @endif

                        <p class="text-xs text-[var(--ink-soft)]">{{ $cancelPolicyText }}</p>

                        <button
                            type="submit"
                            class="min-h-12 w-full rounded-full bg-[var(--court)] px-6 text-base font-bold text-white shadow-sm sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150 ease-[var(--ease-out)]"
                        >
                            Hold my court ({{ $holdMinutes }} min)
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Live Open Play Feed --}}
        @if ($upcomingOpenPlay->isNotEmpty())
            <section aria-label="Upcoming Open Play sessions" class="space-y-3 pt-2">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Open Play &bull; Drop-in Mixers</p>
                        <h2 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.015em] text-[var(--ink)]">
                            Drop in. Play this week.
                        </h2>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a href="{{ route('customer.open-play') }}" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--card)] text-sm font-bold text-[var(--ink)] shrink-0 sm:hover:border-[var(--court)]">
                            All sessions
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($upcomingOpenPlay as $session)
                        <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex items-center justify-between gap-3 min-w-0">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-[var(--paper)] border border-[var(--line)] px-2.5 py-0.5 text-xs font-bold text-[var(--ink)] tabular-nums">
                                        {{ $session['start_manila']->format('D g:i A') }}
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $session['spots_left'] > 0 ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-ink)] text-white' }}">
                                        {{ $session['spots_left'] }} left
                                    </span>
                                </div>
                                <h3 class="text-base font-extrabold text-[var(--ink)] truncate">{{ $session['title'] }}</h3>
                                <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                                    {{ $session['court_type'] }} &bull; Skill {{ $session['skill_label'] }} &bull; &#8369;{{ number_format((int) round($session['price_centavos'] / 100)) }}
                                </p>
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                                <a
                                    href="{{ route('customer.open-play') }}"
                                    class="min-h-12 shrink-0 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white transition-[transform,background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-[var(--court-dark)] active:scale-[0.97]"
                                >
                                    Join
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Compact 3-Card Club & How It Works Bento (replaces bloated multi-section promo stack) --}}
        <section aria-label="How it works and club highlights" class="space-y-4 pt-2">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">How it works</p>
                    <h2 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                        Two-tap holds, GCash/Maya pay, QR check-in.
                    </h2>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                    <a href="{{ route('customer.venue') }}" class="min-h-12 self-start sm:self-auto inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--card)] text-sm font-bold text-[var(--ink)] shrink-0 sm:hover:border-[var(--court)]">
                        Venue &amp; hours
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <article class="md:col-span-4 rounded-2xl bg-[var(--court-dark)] text-white p-5 flex flex-col justify-between gap-4 min-w-0">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-0.5 text-xs font-extrabold text-[var(--ink)]">
                            1. Hold &amp; Pay
                        </span>
                        <h3 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight">
                            Instant {{ $holdMinutes }}-min holds &amp; QR pass
                        </h3>
                        <p class="text-sm text-white/85 leading-relaxed">
                            Lock your court with your name and mobile number — pay via GCash, Maya, or bank transfer and scan straight in.
                        </p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a
                            href="{{ route('customer.find') }}"
                            class="min-h-12 inline-flex items-center justify-center self-start rounded-full bg-[var(--paper)] px-5 text-sm font-extrabold text-[var(--ink)] transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                        >
                            Find my pass
                        </a>
                    @endif
                </article>

                <article class="md:col-span-4 relative overflow-hidden rounded-2xl bg-[var(--court)] text-white p-5 flex flex-col justify-between gap-4 min-h-[210px] min-w-0">
                    <img
                        src="{{ asset('images/court-surface.webp') }}"
                        alt="Indoor emerald acrylic pickleball court"
                        class="pointer-events-none absolute inset-0 h-full w-full object-cover"
                    >
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#093D2E]/92 via-[#093D2E]/45 to-[#093D2E]/55" aria-hidden="true"></div>
                    <div class="relative z-10">
                        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-0.5 text-xs font-extrabold text-[var(--ink)]">
                            2. Auto-Assigned
                        </span>
                    </div>
                    <div class="relative z-10 space-y-1.5">
                        <h3 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-white">
                            {{ $totalCourts > 0 ? $totalCourts.' active courts' : 'Dedicated courts' }}, zero conflicts.
                        </h3>
                        <p class="text-sm text-white/90 leading-relaxed">
                            Choose Indoor, Outdoor, or Any preference and get a guaranteed court immediately.
                        </p>
                    </div>
                </article>

                <article class="md:col-span-4 relative overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 flex flex-col justify-between gap-4 min-w-0">
                    <svg width="220" height="140" viewBox="0 0 360 190" class="pointer-events-none absolute -bottom-4 -right-6 w-48 h-auto opacity-20" role="img" aria-label="Illustrated pickleball court diagram">
                        <rect x="6" y="6" width="348" height="178" rx="14" fill="none" stroke="#0E5A44" stroke-width="3"/>
                        <rect x="28" y="24" width="304" height="142" fill="none" stroke="#0E5A44" stroke-width="2.5"/>
                        <line x1="180" y1="20" x2="180" y2="170" stroke="#0E5A44" stroke-width="3" stroke-dasharray="5 4"/>
                        <line x1="126" y1="24" x2="126" y2="166" stroke="#0E5A44" stroke-width="2"/>
                        <line x1="234" y1="24" x2="234" y2="166" stroke="#0E5A44" stroke-width="2"/>
                    </svg>
                    <div class="relative z-10 space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-0.5 text-xs font-extrabold text-[var(--ink)]">
                            3. Show Up &amp; Play
                        </span>
                        <h3 class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)] tracking-tight">
                            Paddles &amp; Open Play ready.
                        </h3>
                        <p class="text-sm text-[var(--ink-soft)] leading-relaxed">
                            Reserve carbon paddles and ball sets inline, or drop solo into skill-matched Open Play mixers.
                        </p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="relative z-10 min-h-12 inline-flex items-center justify-center self-start rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white transition-[transform,background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-[var(--court-dark)] active:scale-[0.97]"
                        >
                            Open Play board
                        </a>
                    @endif
                </article>
            </div>
        </section>

        {{-- 1. Facilities Carousel & CTA + Wide Group Banner --}}
        @php
            $facilitySlides = [
                [
                    'category' => 'Social Lounge',
                    'title' => 'The Social Hub',
                    'description' => 'Unwind in our members-only lounge featuring high-speed Wi-Fi and a curated selection of post-match refreshments.',
                    'image' => asset('images/landing/amenity-lounge.webp'),
                    'alt' => 'The Social Hub members lounge with seating and refreshments',
                ],
                [
                    'category' => 'Pro Shop & Gear',
                    'title' => 'Gear Up Like a Pro',
                    'description' => "From tournament-grade carbon fiber paddles to high-performance court shoes, stock up on gear and apparel from the world's leading brands.",
                    'image' => asset('images/landing/amenity-proshop.webp'),
                    'alt' => 'Carbon fiber pickleball paddles, balls, and court shoes on display',
                ],
                [
                    'category' => 'Locker & Showers',
                    'title' => 'Fresh & Functional',
                    'description' => "Stay ready for whatever's next. Our clean, stocked changing rooms are equipped with private showers and premium skincare essentials.",
                    'image' => asset('images/landing/amenity-locker.webp'),
                    'alt' => 'Modern club changing room vanity with private showers and skincare essentials',
                ],
                [
                    'category' => 'Warm-Up & Mobility',
                    'title' => 'The Prep Zone',
                    'description' => "Maximize your performance in dedicated areas for stretching and mobility to ensure you're match-ready the moment you step on court.",
                    'image' => asset('images/landing/amenity-performance.webp'),
                    'alt' => 'Sunlit athletic warm-up and mobility zone',
                ],
            ];
        @endphp
        <section
            id="facilities"
            aria-label="Club amenities and facilities"
            class="scroll-mt-20 rounded-3xl border border-[var(--line)] bg-[var(--card)] px-4 py-6 sm:px-6 md:px-8 md:py-10 space-y-6"
            x-data="{
                activeSlide: 0,
                totalSlides: {{ count($facilitySlides) }},
                touchStartX: null,
                touchStartY: null,
                slideTitles: @js(array_column($facilitySlides, 'title')),
                prev() { this.activeSlide = (this.activeSlide - 1 + this.totalSlides) % this.totalSlides; },
                next() { this.activeSlide = (this.activeSlide + 1) % this.totalSlides; },
                goTo(index) { this.activeSlide = index; },
                onTouchStart(event) {
                    this.touchStartX = event.changedTouches[0].clientX;
                    this.touchStartY = event.changedTouches[0].clientY;
                },
                onTouchEnd(event) {
                    if (this.touchStartX === null) { return; }
                    const dx = event.changedTouches[0].clientX - this.touchStartX;
                    const dy = event.changedTouches[0].clientY - this.touchStartY;
                    this.touchStartX = null;
                    this.touchStartY = null;
                    if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) { return; }
                    if (dx < 0) { this.next(); } else { this.prev(); }
                }
            }"
        >
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <span class="text-[11px] font-bold tracking-[0.1em] uppercase text-[var(--court)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3.5 py-1 inline-block">
                        FACILITIES
                    </span>
                    <h2 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl md:text-4xl font-extrabold text-[var(--ink)] tracking-[-0.025em]">
                        Elite Amenities for the Ultimate Play
                    </h2>
                    <p class="text-sm text-[var(--ink-soft)] leading-relaxed">
                        Swipe or step through our courtside lounge, pro shop, private lockers, and warm-up zone.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span
                        class="rounded-full border border-[var(--line)] bg-[var(--paper)] px-3.5 py-2 text-xs font-extrabold tracking-[0.1em] text-[var(--ink)]"
                        x-text="String(activeSlide + 1).padStart(2, '0') + ' / ' + String(totalSlides).padStart(2, '0')"
                    >
                        01 / 04
                    </span>
                    <button
                        type="button"
                        @click="prev()"
                        aria-label="Previous facility"
                        aria-controls="facilities-carousel-track"
                        class="min-h-12 min-w-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] text-[var(--ink)] transition-[transform,border-color,background-color] duration-150 ease-[var(--ease-out)] sm:hover:border-[var(--court)] sm:hover:bg-[var(--card)] active:scale-[0.97]"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click="next()"
                        aria-label="Next facility"
                        aria-controls="facilities-carousel-track"
                        class="min-h-12 min-w-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] text-[var(--ink)] transition-[transform,border-color,background-color] duration-150 ease-[var(--ease-out)] sm:hover:border-[var(--court)] sm:hover:bg-[var(--card)] active:scale-[0.97]"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                        </svg>
                    </button>
                </div>
            </div>

            <div
                role="region"
                aria-roledescription="carousel"
                aria-label="Club facilities carousel"
                tabindex="0"
                @keydown.arrow-left.prevent="prev()"
                @keydown.arrow-right.prevent="next()"
                @touchstart.passive="onTouchStart($event)"
                @touchend.passive="onTouchEnd($event)"
                class="relative overflow-hidden rounded-2xl bg-[var(--court-dark)] min-h-[280px] aspect-[16/10] sm:aspect-[16/9] max-h-[500px] w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--court)] focus-visible:ring-offset-2"
            >
                <div
                    id="facilities-carousel-track"
                    class="flex h-full transition-transform duration-300 ease-[var(--ease-out)] motion-reduce:transition-none"
                    :style="'transform: translate3d(-' + (activeSlide * 100) + '%, 0, 0)'"
                >
                    @foreach ($facilitySlides as $slideIndex => $slide)
                        <article
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ ($slideIndex + 1) . ' of ' . count($facilitySlides) }}"
                            :aria-hidden="(activeSlide !== {{ $slideIndex }}).toString()"
                            class="relative w-full h-full shrink-0 min-w-0"
                        >
                            <img
                                src="{{ $slide['image'] }}"
                                alt="{{ $slide['alt'] }}"
                                class="pointer-events-none absolute inset-0 h-full w-full object-cover"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#093D2E]/95 via-[#093D2E]/45 to-transparent" aria-hidden="true"></div>
                            <div class="relative z-10 p-5 sm:p-8 sm:px-16 md:px-20 flex flex-col justify-end h-full min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-[var(--ball)] mb-1">
                                    {{ $slide['category'] }}
                                </span>
                                <h3 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl md:text-3xl font-bold text-white">
                                    {{ $slide['title'] }}
                                </h3>
                                <p class="text-xs sm:text-sm text-white/90 mt-1.5 max-w-lg leading-relaxed">
                                    {{ $slide['description'] }}
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <button
                    type="button"
                    @click="prev()"
                    aria-label="Previous facility slide"
                    aria-controls="facilities-carousel-track"
                    class="hidden sm:inline-flex min-h-12 min-w-12 items-center justify-center rounded-full bg-white/90 text-[var(--court-dark)] shadow-md backdrop-blur-sm absolute left-4 top-1/2 -translate-y-1/2 z-20 transition-[transform,background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-white active:scale-[0.97]"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="next()"
                    aria-label="Next facility slide"
                    aria-controls="facilities-carousel-track"
                    class="hidden sm:inline-flex min-h-12 min-w-12 items-center justify-center rounded-full bg-white/90 text-[var(--court-dark)] shadow-md backdrop-blur-sm absolute right-4 top-1/2 -translate-y-1/2 z-20 transition-[transform,background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-white active:scale-[0.97]"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                    </svg>
                </button>

                <p class="sr-only" aria-live="polite" x-text="slideTitles[activeSlide] + ', ' + (activeSlide + 1) + ' of ' + totalSlides"></p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5" role="group" aria-label="Select facility slide">
                @foreach ($facilitySlides as $slideIndex => $slide)
                    <button
                        type="button"
                        @click="goTo({{ $slideIndex }})"
                        :aria-current="activeSlide === {{ $slideIndex }} ? 'true' : 'false'"
                        :class="activeSlide === {{ $slideIndex }}
                            ? 'bg-[var(--court-dark)] text-white border-[var(--court-dark)] shadow-sm'
                            : 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)] sm:hover:border-[var(--court)]'"
                        class="min-h-12 rounded-xl border px-3 py-2 text-left transition-[transform,background-color,border-color,color] duration-150 ease-[var(--ease-out)] active:scale-[0.98] min-w-0"
                    >
                        <span
                            class="block text-[10px] font-bold uppercase tracking-[0.12em]"
                            :class="activeSlide === {{ $slideIndex }} ? 'text-[var(--ball)]' : 'text-[var(--ink-soft)]'"
                        >
                            0{{ $slideIndex + 1 }}
                        </span>
                        <span class="block text-xs sm:text-sm font-bold truncate">
                            {{ $slide['title'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="pt-4 pb-2 text-center">
                <a
                    href="{{ \Illuminate\Support\Facades\Route::has('customer.venue') ? route('customer.venue') : '#book-slots' }}"
                    class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court-dark)] sm:hover:bg-[var(--court)] text-white text-xs font-bold uppercase tracking-[0.08em] px-7 py-3.5 transition-[transform,background-color] duration-150 ease-[var(--ease-out)] active:scale-[0.97]"
                >
                    SEE ALL FACILITIES
                </a>
            </div>

            <div class="rounded-3xl overflow-hidden aspect-[16/8] max-h-[520px] w-full bg-[var(--paper)] border border-[var(--line)]">
                <img
                    src="{{ asset('images/social-rally.webp') }}"
                    alt="Four smiling pickleball players holding paddles and yellow pickleballs on court"
                    class="w-full h-full object-cover"
                >
            </div>
        </section>

        {{-- 3. Testimonials Section ("Real Stories from the Court") (00:14 - 00:15) --}}
        <section aria-label="Member testimonials" class="rounded-3xl border border-[var(--line)] bg-[var(--card)] px-5 py-10 sm:px-8 md:py-16">
            <div class="text-center max-w-2xl mx-auto mb-10 md:mb-14">
                <span class="text-[11px] font-bold tracking-[0.1em] uppercase text-[var(--court)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3.5 py-1 inline-block mb-4">
                    TESTIMONIALS
                </span>
                <h2 class="font-[family-name:var(--font-display)] text-3xl sm:text-4xl md:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.025em]">
                    Real Stories from the Court
                </h2>
                <p class="text-sm sm:text-base text-[var(--ink-soft)] mt-3 leading-relaxed">
                    Join the hundreds of members in our community who have traded screen time for court time and leveled up their game.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 md:gap-10 items-center max-w-6xl mx-auto">
                <div class="md:col-span-6 space-y-5 min-w-0">
                    <div class="text-4xl font-serif text-[var(--line)] leading-none select-none" aria-hidden="true">&ldquo;&rdquo;</div>

                    <div class="text-[var(--amber)] flex items-center gap-1" role="img" aria-label="5 out of 5 stars">
                        @for ($star = 0; $star < 5; $star++)
                            <svg width="20" height="20" class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd"/>
                            </svg>
                        @endfor
                    </div>

                    <blockquote class="text-lg sm:text-xl font-medium text-[var(--ink)] leading-relaxed break-words">
                        &ldquo;The facilities here are truly world-class. I&rsquo;ve seen a massive improvement in my game thanks to the professional coaching and the high-quality court surfaces.&rdquo;
                    </blockquote>

                    <div>
                        <p class="text-sm font-bold text-[var(--ink)]">Alan Rivera</p>
                        <p class="text-xs font-medium text-[var(--ink-soft)]">Senior Project Manager</p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <span class="text-[11px] font-bold tracking-[0.08em] uppercase text-[var(--ink-soft)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3 py-1">
                            CORPORATE EVENTS
                        </span>
                        <span class="text-[11px] font-bold tracking-[0.08em] uppercase text-[var(--ink-soft)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3 py-1">
                            OPEN PLAY
                        </span>
                    </div>
                </div>

                <div class="md:col-span-6">
                    <div class="rounded-3xl overflow-hidden aspect-[4/3] w-full bg-[var(--paper)] border border-[var(--line)]">
                        <img
                            src="{{ asset('images/landing/training-action.webp') }}"
                            alt="Smiling club player Alan Rivera holding a pickleball paddle on court"
                            class="object-cover object-top w-full h-full"
                        >
                    </div>
                </div>
            </div>
        </section>

        {{-- 1. Membership Pricing Tiers ("Choose Your Perfect Play Style") (00:16 - 00:17) --}}
        <section id="membership" aria-label="Membership plans" class="scroll-mt-20 rounded-3xl border border-[var(--line)] bg-[var(--card)] px-4 py-12 sm:px-6 md:px-8 md:py-16">
            <div class="text-center max-w-2xl mx-auto mb-10 md:mb-14">
                <span class="text-[11px] font-bold tracking-[0.1em] uppercase text-[var(--court)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3.5 py-1 inline-block mb-4">
                    MEMBERSHIP
                </span>
                <h2 class="font-[family-name:var(--font-display)] text-3xl sm:text-4xl md:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.025em]">
                    Choose Your Perfect Play Style
                </h2>
                <p class="text-sm sm:text-base text-[var(--ink-soft)] mt-3 leading-relaxed">
                    Flexible options designed to match your schedule, budget, and appetite for pickleball.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch max-w-6xl mx-auto">
                {{-- Left Card: The Socialite --}}
                <article class="bg-[var(--paper)] border border-[var(--line)] rounded-3xl p-6 sm:p-8 flex flex-col justify-between min-w-0">
                    <div>
                        <h3 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">The Socialite</h3>
                        <div class="mt-3 flex items-baseline gap-1.5">
                            <span class="font-[family-name:var(--font-display)] text-4xl font-extrabold text-[var(--ink)] tabular-nums">&#8369;2,490</span>
                            <span class="text-xs font-semibold text-[var(--ink-soft)]">/Month</span>
                        </div>
                        <p class="mt-3 text-sm text-[var(--ink-soft)] leading-relaxed">
                            Ideal for casual players who want regular court access and community vibes.
                        </p>

                        <ul class="space-y-2.5 text-sm text-[var(--ink)] my-6">
                            @foreach ([
                                'Off-peak court reservations (7 days ahead)',
                                'Open social play mixer access',
                                'Members lounge & high-speed Wi-Fi',
                                '2 monthly guest passes included',
                            ] as $perk)
                                <li class="flex items-start gap-2.5">
                                    <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--court)] mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    <span>{{ $perk }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <a
                        href="#book-slots"
                        class="min-h-12 w-full inline-flex items-center justify-center rounded-full bg-[var(--court-dark)] sm:hover:bg-[var(--court)] text-white text-xs font-bold uppercase tracking-[0.08em] px-6 py-3.5 transition-[transform,background-color] duration-150 ease-[var(--ease-out)] active:scale-[0.97]"
                    >
                        BOOK A COURT
                    </a>
                </article>

                {{-- Center Featured Card: The Rally --}}
                <article class="bg-[var(--court-dark)] text-white rounded-3xl p-6 sm:p-8 flex flex-col justify-between shadow-xl min-w-0">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-white">The Rally</h3>
                            <span class="bg-[var(--ball)] text-[var(--ink)] text-[11px] font-extrabold uppercase tracking-[0.08em] px-3 py-1 rounded-full shrink-0">
                                MOST POPULAR
                            </span>
                        </div>
                        <div class="mt-3 flex items-baseline gap-1.5">
                            <span class="font-[family-name:var(--font-display)] text-4xl font-extrabold text-white tabular-nums">&#8369;3,490</span>
                            <span class="text-xs font-semibold text-white/75">/Month</span>
                        </div>
                        <p class="mt-3 text-sm text-white/85 leading-relaxed">
                            Built for frequent players seeking prime court times, clinics, and progression.
                        </p>

                        <ul class="space-y-2.5 text-sm text-white/90 my-6">
                            @foreach ([
                                'Priority peak evening & weekend bookings',
                                'Weekly skill clinics & Open Play perks',
                                'Club ladder & league eligibility',
                                'Pro-shop paddle & lounge privileges',
                            ] as $perk)
                                <li class="flex items-start gap-2.5">
                                    <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)] mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    <span>{{ $perk }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <a
                        href="#book-slots"
                        class="min-h-12 w-full inline-flex items-center justify-center rounded-full bg-[var(--ball)] sm:hover:brightness-95 text-[var(--ink)] text-xs font-extrabold uppercase tracking-[0.08em] px-6 py-3.5 transition-[transform,filter] duration-150 ease-[var(--ease-out)] active:scale-[0.97]"
                    >
                        BOOK A COURT
                    </a>
                </article>

                {{-- Right Card: The Executive --}}
                <article class="bg-[var(--paper)] border border-[var(--line)] rounded-3xl p-6 sm:p-8 flex flex-col justify-between min-w-0">
                    <div>
                        <h3 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">The Executive</h3>
                        <div class="mt-3 flex items-baseline gap-1.5">
                            <span class="font-[family-name:var(--font-display)] text-4xl font-extrabold text-[var(--ink)] tabular-nums">&#8369;4,990</span>
                            <span class="text-xs font-semibold text-[var(--ink-soft)]">/Month</span>
                        </div>
                        <p class="mt-3 text-sm text-[var(--ink-soft)] leading-relaxed">
                            Designed for dedicated competitors and professionals wanting full-access privileges.
                        </p>

                        <ul class="space-y-2.5 text-sm text-[var(--ink)] my-6">
                            @foreach ([
                                'Priority all-hours court access',
                                'Monthly 1-on-1 coaching session credit',
                                'Corporate event & VIP guest privileges',
                                'Dedicated locker & complimentary gear',
                            ] as $perk)
                                <li class="flex items-start gap-2.5">
                                    <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--court)] mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    <span>{{ $perk }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <a
                        href="#book-slots"
                        class="min-h-12 w-full inline-flex items-center justify-center rounded-full bg-[var(--court-dark)] sm:hover:bg-[var(--court)] text-white text-xs font-bold uppercase tracking-[0.08em] px-6 py-3.5 transition-[transform,background-color] duration-150 ease-[var(--ease-out)] active:scale-[0.97]"
                    >
                        BOOK A COURT
                    </a>
                </article>
            </div>
        </section>

        {{-- 2. FAQ Accordion Section (00:18 - 00:19) --}}
        @php
            $faqItems = [
                [
                    'q' => 'What equipment do I need to bring?',
                    'a' => 'Just bring comfortable athletic clothing and non-marking court shoes—paddles, balls, and locker amenities are available on-site or right inside the booking checkout.',
                ],
                [
                    'q' => 'Do I need prior pickleball experience to join?',
                    'a' => 'Not at all! Beginners are welcome across all private bookings and skill-grouped Open Play mixers. Our front desk can also pair you with starter paddles.',
                ],
                [
                    'q' => 'How do court reservations and open play sessions work?',
                    'a' => ($faqText !== '' ? $faqText.' ' : "Pick a time block and enter your name and mobile to hold a court for {$holdMinutes} minutes, then pay via GCash, Maya, or bank transfer. ") . $cancelPolicyText,
                ],
                [
                    'q' => 'Can I host corporate events or private group sessions?',
                    'a' => 'Yes! Multi-court bookings, team mixers, and private coaching blocks can be arranged directly through our venue desk—reach out via Venue Info for group rates.',
                ],
                [
                    'q' => 'How can I upgrade, pause, or manage my membership?',
                    'a' => 'Check your active bookings anytime under Find booking using your pass code, or speak with our front desk team to adjust upcoming play plans or sessions.',
                ],
            ];
            if ($houseRules !== '') {
                $faqItems[] = [
                    'q' => 'What are the club house rules?',
                    'a' => $houseRules,
                ];
            }
        @endphp
        <section
            id="faq"
            aria-label="Before you ask"
            class="scroll-mt-20 rounded-3xl border border-[var(--line)] bg-[var(--card)] px-4 py-12 sm:px-6 md:px-8 md:py-16"
            x-data="{ openFaq: 0 }"
        >
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start max-w-6xl mx-auto">
                <div class="lg:col-span-5 lg:sticky lg:top-24 min-w-0">
                    <span class="text-[11px] font-bold tracking-[0.1em] uppercase text-[var(--court)] border border-[var(--line)] bg-[var(--paper)] rounded-full px-3.5 py-1 inline-block mb-4">
                        FAQ &bull; Before you ask
                    </span>
                    <h2 class="font-[family-name:var(--font-display)] text-3xl sm:text-4xl md:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.025em] leading-[1.08]">
                        Any question? We got you.
                    </h2>
                    <p class="text-sm sm:text-base text-[var(--ink-soft)] mt-4 leading-relaxed max-w-sm">
                        Have questions about memberships, court bookings, or programs? Find quick answers below or reach out to our team.
                    </p>
                    <div class="flex flex-wrap gap-2.5 pt-5">
                        <a href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-12 inline-flex items-center px-5 rounded-full border border-[var(--line)] bg-[var(--paper)] text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)]">
                            Get directions
                        </a>
                        @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                            <a href="{{ route('customer.venue') }}" class="min-h-12 inline-flex items-center px-5 rounded-full bg-[var(--court)] text-xs font-bold text-white sm:hover:bg-[var(--court-dark)]">
                                Full venue info
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7 divide-y divide-[var(--line)] border-t border-b border-[var(--line)] min-w-0">
                    @foreach ($faqItems as $idx => $faq)
                        <div>
                            <button
                                type="button"
                                @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}"
                                :aria-expanded="(openFaq === {{ $idx }}).toString()"
                                aria-controls="faq-panel-{{ $idx }}"
                                class="min-h-12 w-full py-4 flex items-center justify-between gap-4 text-left"
                            >
                                <span class="text-sm sm:text-base font-bold text-[var(--ink)]">{{ $faq['q'] }}</span>
                                <span
                                    class="shrink-0 inline-flex h-8 w-8 items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] text-base font-bold text-[var(--ink)] tabular-nums"
                                    aria-hidden="true"
                                    x-text="openFaq === {{ $idx }} ? '−' : '+'"
                                >
                                    {{ $idx === 0 ? '−' : '+' }}
                                </span>
                            </button>
                            <div
                                id="faq-panel-{{ $idx }}"
                                x-show="openFaq === {{ $idx }}"
                                @if ($idx !== 0) x-cloak @endif
                                class="text-sm text-[var(--ink-soft)] pt-1 pb-5 leading-relaxed whitespace-pre-line break-words"
                            >
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3. Pre-Footer Call-to-Action Banner (00:20) --}}
        <section aria-label="Book your session" class="pb-4">
            <div class="rounded-3xl overflow-hidden relative min-h-[360px] md:min-h-[420px] flex items-center justify-center text-center px-6 py-12 bg-[var(--court-dark)]">
                <img
                    src="{{ asset('images/landing/community-banner.webp') }}"
                    alt="Smiling pickleball players walking together beside emerald courts"
                    class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
                >
                <div class="pointer-events-none absolute inset-0 bg-[#093D2E]/70" aria-hidden="true"></div>
                <div class="relative z-10 max-w-xl mx-auto">
                    <span class="bg-white/15 backdrop-blur-md border border-white/25 text-white text-[11px] font-bold tracking-[0.1em] uppercase px-3.5 py-1 rounded-full inline-block mb-4">
                        JOIN THE MOVEMENT
                    </span>
                    <h2 class="font-[family-name:var(--font-display)] text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-[-0.025em] leading-tight">
                        Your Court is Waiting. Join the Vibe.
                    </h2>
                    <p class="text-sm sm:text-base text-white/90 mt-3 max-w-md mx-auto leading-relaxed">
                        Reserve a court, join a social mixer, or start your membership today and make every session count.
                    </p>
                    <a
                        href="#book-slots"
                        class="mt-7 min-h-12 inline-flex items-center justify-center bg-[var(--ball)] sm:hover:brightness-95 text-[var(--ink)] text-xs font-extrabold uppercase tracking-[0.08em] px-7 py-3.5 rounded-full shadow-sm transition-[transform,filter] duration-150 ease-[var(--ease-out)] active:scale-[0.97]"
                    >
                        BOOK YOUR SESSION
                    </a>
                </div>
            </div>
        </section>
    @endif
</div>
