<div
    class="min-w-0 {{ $selectedSlot !== null ? 'pb-24' : '' }}"
    wire:poll.30s
>
    {{-- Alpine scope lives on an INNER element: x-data on the same element as wire:id
         breaks Livewire v4 hydration ("Snapshot missing" during Alpine's initTree walk). --}}
    <div
        class="contents space-y-5 sm:space-y-6 min-w-0"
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
    <section class="relative overflow-hidden rounded-3xl bg-[var(--court)] text-white min-h-[250px] sm:min-h-[360px] p-5 sm:p-8 flex flex-col justify-between gap-5 shadow-md">
        <img
            src="{{ $heroImageUrl ?? asset('images/hero-court.webp') }}"
            alt="Pickleball paddles and pickleballs on indoor court"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-75"
        >
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[var(--court)]/80 via-[var(--court)]/45 to-[var(--court)]/90"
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
            {{-- Right Now: live court occupancy --}}
            <div aria-label="Courts right now" class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)]">
                        Right now
                    </h2>
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--ink-soft)]">
                        <span class="inline-block h-2 w-2 rounded-full bg-[var(--ball)] animate-pulse motion-reduce:animate-none" aria-hidden="true"></span>
                        Live
                    </span>
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($courtOccupancy as $occ)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border p-3.5 min-w-0 {{ $occ['occupied'] ? 'border-[var(--line-strong)] bg-[var(--paper)]' : 'border-[var(--line)] bg-[var(--ball-tint)]' }}">
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold text-[var(--ink)] truncate">{{ $occ['court'] }}</p>
                                <p class="text-xs text-[var(--ink-soft)] truncate min-w-0">
                                    @if ($occ['occupied'])
                                        {{ $occ['group'] }} &bull; free in
                                        <span class="font-bold text-[var(--ink)] tabular-nums">{{ $occ['minutes_left'] }} min</span>
                                    @else
                                        <span class="font-bold text-[var(--ink)]">Open now</span>
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.08em] {{ $occ['occupied'] ? 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' : 'bg-[var(--ball)] text-[var(--ink)]' }}">
                                {{ $occ['occupied'] ? 'In play' : 'Open' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 1. 7-Day Date Strip --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)]">
                        1. Pick a day
                    </h2>
                    <span class="text-xs font-medium text-[var(--ink-soft)]">All times Asia/Manila</span>
                </div>

                <div class="flex gap-2 overflow-x-auto no-scrollbar date-strip-mask snap-x snap-mandatory pb-1 -mx-1 px-1 pr-6">
                    @foreach ($dateChips as $chip)
                        @php $isSelected = $selectedDate === $chip['date']; @endphp
                        <button
                            type="button"
                            wire:click="selectDate('{{ $chip['date'] }}')"
                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            class="snap-start min-h-14 min-w-[5.1rem] shrink-0 rounded-2xl px-3.5 py-2 flex flex-col items-center justify-center border text-center transition-[transform,background-color,border-color] duration-150 ease-[var(--ease-out)] active:scale-95 {{ $isSelected ? 'border-[var(--court)] bg-[var(--court)] text-white shadow-xs' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)] sm:hover:border-[var(--court)]' }}"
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
                        @php
                            $durLabel = $durationMinutes % 60 === 0
                                ? (($durationMinutes / 60) == 1 ? '1 hr' : ($durationMinutes / 60).' hrs')
                                : $durationMinutes.' min';
                        @endphp
                        <p class="text-base font-extrabold text-[var(--ink)] tabular-nums">{{ $durLabel }} &bull; {{ $durationMinutes }} min</p>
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
                                                    <p class="text-sm font-extrabold tabular-nums whitespace-nowrap">{{ $slot['label'] }} &rarr; {{ $slotEndLabel }}</p>
                                                    <p class="text-[11px] font-medium tabular-nums truncate {{ $isSlotSelected ? 'text-[var(--ink)]/80' : 'text-[var(--ink-soft)]' }}">
                                                        {{ $durLabel }}@if ($openCourts === 1) &bull; Last court @endif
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
                class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--line)] chrome-translucent px-4 py-3 shadow-lg motion-safe-fade"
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
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-[2px] p-0 sm:p-4 motion-safe-fade"
                role="dialog"
                aria-modal="true"
                aria-labelledby="confirm-sheet-title"
                x-data="{
                    dragY: 0,
                    dragging: false,
                    startY: 0,
                    samples: [],
                    rubberband(overshoot, dim = 120, c = 0.55) {
                        return (overshoot * dim * c) / (dim + c * Math.abs(overshoot));
                    },
                    onPointerDown(e) {
                        if (e.target.closest('button, a, input, textarea, select')) return;
                        this.dragging = true;
                        this.startY = e.clientY - this.dragY;
                        this.samples = [{ y: e.clientY, t: performance.now() }];
                        e.currentTarget.setPointerCapture(e.pointerId);
                    },
                    onPointerMove(e) {
                        if (!this.dragging) return;
                        const raw = e.clientY - this.startY;
                        this.dragY = raw >= 0 ? raw : -this.rubberband(-raw);
                        this.samples.push({ y: e.clientY, t: performance.now() });
                        if (this.samples.length > 5) this.samples.shift();
                    },
                    onPointerUp(e) {
                        if (!this.dragging) return;
                        this.dragging = false;
                        let velY = 0;
                        if (this.samples.length >= 2) {
                            const first = this.samples[0];
                            const last = this.samples[this.samples.length - 1];
                            const dt = last.t - first.t;
                            if (dt > 0) velY = ((last.y - first.y) / dt) * 1000;
                        }
                        if (this.dragY > 110 || velY > 550) {
                            $wire.closeConfirmSheet();
                        } else {
                            this.dragY = 0;
                        }
                    }
                }"
                x-init="$nextTick(() => $refs.sheetPanel?.focus())"
                @click.self="$wire.closeConfirmSheet()"
            >
                <div
                    x-ref="sheetPanel"
                    tabindex="-1"
                    :style="dragging
                        ? `transform: translate3d(0, ${dragY}px, 0); transition: none;`
                        : `transform: translate3d(0, ${dragY}px, 0); transition: transform 320ms var(--ease-drawer);`"
                    class="w-full sm:max-w-lg max-h-[92dvh] overflow-y-auto overscroll-contain rounded-t-3xl sm:rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4 shadow-xl focus:outline-none motion-safe-fade"
                    style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));"
                >
                    <div
                        class="touch-none select-none -mt-2 pt-2 pb-1 cursor-grab active:cursor-grabbing"
                        @pointerdown="onPointerDown($event)"
                        @pointermove="onPointerMove($event)"
                        @pointerup="onPointerUp($event)"
                        @pointercancel="onPointerUp($event)"
                    >
                        <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-[var(--line-strong)] sm:hidden" aria-hidden="true"></div>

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
                                class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-base font-bold text-[var(--ink)] flex items-center justify-center shrink-0 active:scale-95 transition-[transform,border-color] duration-150 ease-[var(--ease-out)] sm:hover:border-[var(--court)]"
                            >
                                &times;
                            </button>
                        </div>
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
                                aria-describedby="customerPhoneHint"
                                placeholder="09171234567"
                                class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                            >
                            <p id="customerPhoneHint" class="mt-1 text-[11px] text-[var(--ink-soft)]">PH mobile format: 09XX XXX XXXX or +639XX XXX XXXX</p>
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                            @enderror
                        </div>

                        @php
                            $playLabel = $durationMinutes % 60 === 0
                                ? (($durationMinutes / 60) == 1 ? '1 hr' : ($durationMinutes / 60).' hrs')
                                : $durationMinutes.' min';
                        @endphp
                        <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-2 text-sm">
                            <div class="flex justify-between gap-3">
                                <span class="text-[var(--ink-soft)] min-w-0">
                                    Court &bull; {{ $sheetStartManila->format('g:i A') }} &rarr; {{ $sheetEndManila->format('g:i A') }}
                                    ({{ $playLabel }})
                                </span>
                                <span class="font-semibold tabular-nums shrink-0">
                                    @if ($selectedSlot !== null) &#8369;{{ number_format((int) round($selectedSlot['price_centavos'] / 100)) }} @else &mdash; @endif
                                </span>
                            </div>
                            @foreach ($rentalLines as $line)
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex justify-between gap-3">
                                        <span class="text-[var(--ink-soft)] min-w-0 truncate">{{ $line['name'] }} &times;{{ $line['qty'] }}</span>
                                        <span class="font-semibold tabular-nums shrink-0">&#8369;{{ number_format((int) round($line['total_centavos'] / 100)) }}</span>
                                    </div>
                                    <p class="text-[11px] leading-snug text-[var(--ink-soft)] pl-3 tabular-nums">
                                        {{ $line['blocks'] }} block{{ $line['blocks'] > 1 ? 's' : '' }} &times;
                                        &#8369;{{ number_format((int) round($line['price_per_block_centavos'] / 100)) }}
                                        ({{ $durationMinutes }} min &divide; {{ $line['block_minutes'] }}-min block)
                                    </p>
                                </div>
                            @endforeach
                            <div class="flex justify-between border-t border-[var(--line)] pt-2 text-base font-extrabold text-[var(--ink)]">
                                <span>Total due</span>
                                <span class="tabular-nums">&#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}</span>
                            </div>
                        </div>

                        <p class="text-xs text-[var(--ink-soft)]">{{ $cancelPolicyText }}</p>

                        @unless (auth()->check())
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5">
                                <p class="text-xs leading-snug text-[var(--ink-soft)] min-w-0 flex-1 basis-40">
                                    You'll be asked to <span class="font-semibold text-[var(--ink)]">log in</span> to confirm this reservation. Your pick is saved.
                                </p>
                                <button
                                    type="button"
                                    wire:click="stashAndGoToLogin"
                                    class="min-h-12 shrink-0 inline-flex items-center justify-center rounded-full border border-[var(--court)] bg-white px-5 text-sm font-bold text-[var(--court)] transition-[background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-[var(--paper)] active:scale-[0.97]"
                                >
                                    Log in
                                </button>
                            </div>
                        @endunless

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


        {{-- House rules --}}
        @if (trim($houseRules) !== '')
            <section aria-label="House rules" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
                <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)] mb-1">House rules</p>
                <p class="text-sm text-[var(--ink-soft)] leading-relaxed break-words whitespace-pre-line">{{ $houseRules }}</p>
            </section>
        @endif
    @endif
    </div>
</div>
