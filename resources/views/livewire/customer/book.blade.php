<div
    class="space-y-6 min-w-0"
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
>
    {{-- Live Split Court Hero (booking-first workflow with framed club polish) --}}
    <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--court-dark)] text-white p-5 sm:p-7 shadow-xs">
        @if ($heroImageUrl !== null)
            <img
                src="{{ $heroImageUrl }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-20"
            >
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[var(--court-dark)] via-[var(--court-dark)]/90 to-[var(--court)]/80" aria-hidden="true"></div>
        @endif

        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-7 space-y-4 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[var(--ball)] text-[var(--ink)] text-xs sm:text-sm font-bold tracking-tight">
                        <span class="inline-block h-2.5 w-2.5 rounded-full bg-[var(--court)] animate-pikolbol-bounce" aria-hidden="true"></span>
                        Laro tayo! &bull;
                        @if ($tablesReady && $totalCourts > 0)
                            <span class="tabular-nums">{{ $courtsInUse }} of {{ $totalCourts }} courts in play</span>
                        @else
                            Pickleball Club
                        @endif
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 text-white/95 text-xs font-semibold tabular-nums">
                        {{ $holdMinutes }}-min hold &bull; Instant QR pass
                    </span>
                </div>

                <h1 class="font-[family-name:var(--font-display)] text-3xl sm:text-5xl font-extrabold tracking-[-0.02em] leading-[1.08] break-words">
                    {{ $headline }}
                </h1>

                <p class="text-sm sm:text-base text-white/90 max-w-xl leading-relaxed">
                    @if ($tablesReady && $firstAvailable !== null)
                        Tap a time block, enter your name and mobile, and lock your court in seconds. Next opening:
                        <strong class="font-semibold text-[var(--ball)] tabular-nums">{{ \Carbon\CarbonImmutable::parse($firstAvailable['start_at_manila'])->format('D g:i A') }}</strong>
                        (&#8369;{{ number_format((int) round($firstAvailable['price_centavos'] / 100)) }}).
                    @else
                        Live time blocks, transparent pricing, and instant {{ $holdMinutes }}-minute court holds built for quick play.
                    @endif
                </p>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    @if ($tablesReady && $firstAvailable !== null)
                        <button
                            type="button"
                            wire:click="selectFirstAvailable"
                            class="min-h-12 inline-flex items-center gap-2 rounded-full bg-[var(--ball)] px-5 text-sm sm:text-base font-extrabold text-[var(--ink)] shadow-xs transition-[transform,filter] duration-150 sm:hover:brightness-95 active:scale-[0.97]"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd"/></svg>
                            <span>First available slot</span>
                        </button>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="min-h-12 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 px-5 text-sm font-bold text-white transition-[transform,background-color] duration-150 sm:hover:bg-white/20 active:scale-[0.97]"
                        >
                            Drop-in Open Play
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a
                            href="{{ route('customer.find') }}"
                            class="min-h-12 inline-flex items-center justify-center rounded-full border border-white/25 px-4 text-sm font-semibold text-white/95 transition-[transform,background-color] duration-150 sm:hover:bg-white/10 active:scale-[0.97]"
                        >
                            Find booking
                        </a>
                    @endif
                </div>

                {{-- Compact Club Reassurance Strip --}}
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-2 border-t border-white/15 text-xs font-medium text-white/85">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/></svg>
                        <span class="truncate">{{ $venueAddress }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 shrink-0">
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        <span>GCash, Maya &amp; Bank accepted</span>
                    </span>
                    @if (count($rentalItems) > 0)
                        <span class="inline-flex items-center gap-1.5 shrink-0">
                            <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ball)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>Paddles &amp; balls on-site</span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Right Visual Stage: Club Court Card + Live Floating Shortcut --}}
            <div class="lg:col-span-5 relative flex flex-col gap-3 min-w-0">
                @if ($heroImageUrl !== null)
                    <img src="{{ $heroImageUrl }}" alt="Pikolbol courts" class="h-44 sm:h-52 w-full rounded-2xl object-cover border border-white/20">
                @else
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-3">
                        <svg viewBox="0 0 360 190" class="w-full h-auto" role="img" aria-label="Illustrated pickleball court diagram">
                            <rect x="6" y="6" width="348" height="178" rx="14" fill="#0E5A44" stroke="#D6F23A" stroke-width="2" stroke-opacity="0.45"/>
                            <rect x="28" y="24" width="304" height="142" fill="none" stroke="#FAF7F0" stroke-width="2.2"/>
                            <line x1="180" y1="20" x2="180" y2="170" stroke="#D6F23A" stroke-width="3" stroke-dasharray="4 3"/>
                            <line x1="126" y1="24" x2="126" y2="166" stroke="#FAF7F0" stroke-width="1.8"/>
                            <line x1="234" y1="24" x2="234" y2="166" stroke="#FAF7F0" stroke-width="1.8"/>
                            <line x1="28" y1="95" x2="126" y2="95" stroke="#FAF7F0" stroke-width="1.8"/>
                            <line x1="234" y1="95" x2="332" y2="95" stroke="#FAF7F0" stroke-width="1.8"/>
                            <circle cx="255" cy="64" r="9" fill="#D6F23A"/>
                            <circle cx="252" cy="62" r="1.5" fill="#093D2E"/>
                            <circle cx="258" cy="65" r="1.5" fill="#093D2E"/>
                            <circle cx="254" cy="68" r="1.5" fill="#093D2E"/>
                        </svg>
                    </div>
                @endif

                @if ($tablesReady && ($upcomingOpenPlay->isNotEmpty() || $firstAvailable !== null))
                    @php $nextOp = $upcomingOpenPlay->first(); @endphp
                    @if ($nextOp !== null)
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="min-h-12 rounded-2xl border border-white/20 bg-[var(--card)] text-[var(--ink)] p-3.5 flex items-center justify-between gap-3 shadow-sm transition-[transform,background-color] duration-150 sm:hover:bg-[var(--paper)] active:scale-[0.98]"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="rounded-xl bg-[var(--ball)] px-2.5 py-1.5 text-center shrink-0">
                                    <p class="text-xs font-extrabold text-[var(--ink)] tabular-nums leading-tight">{{ $nextOp['start_manila']->format('g:i A') }}</p>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink)]">{{ $nextOp['start_manila']->format('D, M j') }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--court)]">Next Open Play</p>
                                    <p class="text-sm font-extrabold text-[var(--ink)] truncate">{{ $nextOp['title'] }}</p>
                                    <p class="text-xs text-[var(--ink-soft)] tabular-nums truncate">{{ $nextOp['spots_left'] }} spots left &bull; {{ $nextOp['skill_label'] }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-[var(--court)] px-3 py-1.5 text-xs font-bold text-white">Join</span>
                        </a>
                    @elseif ($firstAvailable !== null)
                        <button
                            type="button"
                            wire:click="selectFirstAvailable"
                            class="min-h-12 w-full text-left rounded-2xl border border-white/20 bg-[var(--card)] text-[var(--ink)] p-3.5 flex items-center justify-between gap-3 shadow-sm transition-[transform,background-color] duration-150 sm:hover:bg-[var(--paper)] active:scale-[0.98]"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="rounded-xl bg-[var(--ball)] px-2.5 py-1.5 text-center shrink-0">
                                    <p class="text-xs font-extrabold text-[var(--ink)] tabular-nums leading-tight">{{ $firstAvailable['label'] }}</p>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink)]">{{ \Carbon\CarbonImmutable::parse($firstAvailable['start_at_manila'])->format('D, M j') }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--court)]">Quickest Opening</p>
                                    <p class="text-sm font-extrabold text-[var(--ink)] truncate">{{ $durationMinutes }}m Court Session</p>
                                    <p class="text-xs text-[var(--ink-soft)] tabular-nums truncate">&#8369;{{ number_format((int) round($firstAvailable['price_centavos'] / 100)) }} &bull; {{ $firstAvailable['available_courts_count'] }} courts open</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full bg-[var(--court)] px-3 py-1.5 text-xs font-bold text-white">Pick</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </section>

    @if ($tablesReady)
        {{-- 7-Day Date Strip --}}
        <section aria-label="Choose play date" class="space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">1. Pick a day</h2>
                @if ($firstAvailable !== null)
                    <button
                        type="button"
                        wire:click="selectFirstAvailable"
                        class="min-h-12 inline-flex items-center gap-1.5 px-4 rounded-full bg-[var(--ball)] text-[var(--ink)] text-sm font-bold shadow-xs sm:hover:brightness-95 active:scale-95 transition"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd"/></svg>
                        <span>First available</span>
                    </button>
                @endif
            </div>

            <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @foreach ($dateChips as $chip)
                    @php
                        $isSelected = $selectedDate === $chip['date'];
                    @endphp
                    <button
                        type="button"
                        wire:click="selectDate('{{ $chip['date'] }}')"
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        class="min-h-12 min-w-[5.25rem] shrink-0 rounded-2xl px-3.5 py-2 flex flex-col items-center justify-center border text-center transition active:scale-95 {{ $isSelected ? 'border-[var(--court)] bg-[var(--court)] text-white shadow-xs' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)] sm:hover:border-[var(--court)]' }}"
                    >
                        <span class="text-xs font-semibold {{ $isSelected ? 'text-white/90' : 'text-[var(--ink-soft)]' }}">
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
        </section>

        {{-- Duration + Preference Filter Strip --}}
        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3.5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Duration</p>
                    <p class="text-base font-bold text-[var(--ink)] tabular-nums">{{ $durationMinutes }} min</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="decreaseDuration"
                        aria-label="Decrease duration"
                        @disabled($durationMinutes <= $minDuration)
                        class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-lg font-bold text-[var(--ink)] disabled:opacity-40 sm:hover:border-[var(--court)] active:scale-95 transition"
                    >
                        &minus;
                    </button>
                    <button
                        type="button"
                        wire:click="increaseDuration"
                        aria-label="Increase duration"
                        @disabled($durationMinutes >= $maxDuration)
                        class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-lg font-bold text-[var(--ink)] disabled:opacity-40 sm:hover:border-[var(--court)] active:scale-95 transition"
                    >
                        +
                    </button>
                </div>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3.5 flex flex-col justify-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Court type</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['any' => 'Any', 'indoor' => 'Indoor', 'outdoor' => 'Outdoor'] as $key => $label)
                        @php $prefActive = $preference === $key; @endphp
                        <button
                            type="button"
                            wire:click="setPreference('{{ $key }}')"
                            aria-pressed="{{ $prefActive ? 'true' : 'false' }}"
                            class="min-h-12 rounded-full px-3 text-sm font-semibold transition active:scale-95 {{ $prefActive ? 'bg-[var(--court)] text-white' : 'bg-[var(--paper)] text-[var(--ink)] border border-[var(--line)] sm:hover:border-[var(--court)]' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Time Chips Grouped by Period --}}
        <section aria-label="Available play times" class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">2. Pick a time</h2>
                <span class="text-xs font-medium text-[var(--ink-soft)]">Courts auto-assigned &bull; Asia/Manila</span>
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
                <div class="space-y-4">
                    @foreach (['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening'] as $periodKey => $periodTitle)
                        @if ($periods[$periodKey] !== [])
                            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
                                <h3 class="text-sm font-bold uppercase tracking-wide text-[var(--ink-soft)]">{{ $periodTitle }}</h3>
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                                    @foreach ($periods[$periodKey] as $slot)
                                        @php $isSlotSelected = $selectedStartAt === $slot['start_at']; @endphp
                                        <button
                                            type="button"
                                            wire:click="selectTime('{{ $slot['start_at'] }}')"
                                            aria-pressed="{{ $isSlotSelected ? 'true' : 'false' }}"
                                            class="min-h-12 rounded-full px-4 py-2 border text-left flex items-center justify-between gap-2 transition-[transform,background-color] duration-150 active:scale-[0.97] {{ $isSlotSelected ? 'border-[var(--court)] bg-[var(--ball)] text-[var(--ink)] font-bold ring-2 ring-[var(--court)]' : 'border-[var(--line)] bg-[var(--paper)] text-[var(--ink)] sm:hover:border-[var(--court)]' }}"
                                        >
                                            <span class="text-sm font-semibold tabular-nums whitespace-nowrap">{{ $slot['label'] }}</span>
                                            <span class="text-xs font-bold tabular-nums text-[var(--court-dark)] whitespace-nowrap">&#8369;{{ number_format((int) round($slot['price_centavos'] / 100)) }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Inline Rental Add-Ons --}}
        @if ($rentalItems !== [])
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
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
                    <span class="rounded-full border border-[var(--line)] bg-[var(--paper)] px-3.5 py-1.5 text-xs font-bold text-[var(--ink)]">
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
                                        class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] font-bold text-lg text-[var(--ink)] disabled:opacity-40 active:scale-95 transition"
                                    >
                                        &minus;
                                    </button>
                                    <span class="w-6 text-center text-sm font-bold tabular-nums">{{ $qty }}</span>
                                    <button
                                        type="button"
                                        wire:click="incrementRental('{{ $item['code'] }}')"
                                        aria-label="Add {{ $item['name'] }}"
                                        @disabled($qty >= $item['available_qty'])
                                        class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] font-bold text-lg text-[var(--ink)] disabled:opacity-40 active:scale-95 transition"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Sticky Bottom CTA Bar --}}
        @if ($selectedSlot !== null)
            <div
                class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--line)] bg-[var(--card)]/95 backdrop-blur px-4 py-3 shadow-lg"
                style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));"
            >
                <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-[var(--ink-soft)] truncate">
                            {{ \Carbon\CarbonImmutable::parse($selectedSlot['start_at_manila'])->format('D, M j') }} &bull; {{ $selectedSlot['label'] }} ({{ $durationMinutes }}m)
                        </p>
                        <p class="text-lg font-extrabold text-[var(--ink)] tabular-nums">
                            &#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="openConfirmSheet"
                        class="min-h-12 shrink-0 rounded-full bg-[var(--court)] px-6 text-base font-bold text-white shadow-sm sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150"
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
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 p-0 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="confirm-sheet-title"
            >
                <div
                    class="w-full sm:max-w-lg max-h-[90dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4 shadow-xl"
                    style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="confirm-sheet-title" class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)]">
                                Hold your court
                            </h2>
                            <p class="text-sm text-[var(--ink-soft)]">
                                {{ $sheetStartManila->format('D, M j \a\t g:i A') }} &ndash; {{ $sheetEndManila->format('g:i A') }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeConfirmSheet"
                            aria-label="Close confirm sheet"
                            class="min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--paper)] text-base font-bold text-[var(--ink)] flex items-center justify-center"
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

                        {{-- Price Breakdown --}}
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
                            class="min-h-12 w-full rounded-full bg-[var(--court)] px-6 text-base font-bold text-white shadow-sm sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150"
                        >
                            Hold my court ({{ $holdMinutes }} min)
                        </button>
                    </form>
                </div>
            </div>
        @endif

        {{-- Live Open Play Feed ("Drop in. Play this week.") --}}
        @if ($upcomingOpenPlay->isNotEmpty())
            <section aria-label="Upcoming Open Play sessions" class="space-y-3 pt-2">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Open Play &bull; Live Feed</p>
                        <h2 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.015em] text-[var(--ink)]">
                            Drop in. Play this week.
                        </h2>
                        <p class="text-sm text-[var(--ink-soft)]">Join solo and play rotations at your level — no group chat needed.</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a href="{{ route('customer.open-play') }}" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--card)] text-sm font-bold text-[var(--ink)] shrink-0 sm:hover:border-[var(--court)]">
                            View all sessions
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
                                    class="min-h-12 shrink-0 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white transition-[transform,background-color] duration-150 sm:hover:bg-[var(--court-dark)] active:scale-[0.97]"
                                >
                                    Join
                                </a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 3-Card Bento Club Highlights ("Why Play Here", inspired by PickleFit Bento rhythm) --}}
        <section aria-label="Club highlights" class="space-y-3 pt-2">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Why Pikolbol</p>
                    <h2 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.015em] text-[var(--ink)]">
                        Built for quick rallies and good company.
                    </h2>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                    <a href="{{ route('customer.venue') }}" class="min-h-12 self-start sm:self-auto inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--card)] text-sm font-bold text-[var(--ink)] shrink-0 sm:hover:border-[var(--court)]">
                        Explore venue &amp; hours
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5">
                {{-- Card 1: Dark Court-Green Primary Highlight --}}
                <article class="md:col-span-5 rounded-2xl bg-[var(--court-dark)] text-white p-5 flex flex-col justify-between gap-5 min-w-0">
                    <div class="space-y-2.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-[var(--ball)]">
                            <svg width="20" height="20" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h.008v.008H13.5v-.008Zm0 3h.008v.008H13.5v-.008Zm3-3h.008v.008H16.5v-.008Zm0 3h.008v.008H16.5v-.008Zm3-3h.008v.008H19.5v-.008Zm0 3h.008v.008H19.5v-.008Z"/>
                            </svg>
                        </span>
                        <h3 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight">
                            Instant {{ $holdMinutes }}-min holds &amp; QR pass
                        </h3>
                        <p class="text-sm text-white/85 leading-relaxed">
                            Lock your court with just your name and mobile number — no account required. Upload GCash or Maya proof and scan straight in.
                        </p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a
                            href="{{ route('customer.find') }}"
                            class="min-h-12 inline-flex items-center justify-center self-start rounded-full bg-[var(--paper)] px-5 text-sm font-extrabold text-[var(--ink)] transition-[transform,filter] duration-150 sm:hover:brightness-95 active:scale-[0.97]"
                        >
                            Find my pass
                        </a>
                    @endif
                </article>

                {{-- Card 2: Courts & Gear Availability --}}
                <article class="md:col-span-4 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 flex flex-col justify-between gap-4 min-w-0">
                    <div class="space-y-2.5">
                        <span class="inline-flex items-center rounded-full bg-[var(--court)]/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[var(--court-dark)]">
                            Courts &amp; Gear
                        </span>
                        <h3 class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)] tracking-tight">
                            {{ $totalCourts > 0 ? $totalCourts.' active courts' : 'Club-grade courts' }}, paddles ready.
                        </h3>
                        <p class="text-sm text-[var(--ink-soft)] leading-relaxed">
                            Pick Indoor, Outdoor, or Any court preference and reserve carbon paddles or ball tubes inline with live stock counts.
                        </p>
                    </div>
                    @if ($firstAvailable !== null)
                        <button
                            type="button"
                            wire:click="selectFirstAvailable"
                            class="min-h-12 inline-flex items-center justify-center self-start rounded-full border border-[var(--court)] px-5 text-sm font-bold text-[var(--court-dark)] transition-[transform,background-color] duration-150 sm:hover:bg-[var(--court)]/10 active:scale-[0.97]"
                        >
                            Grab next slot
                        </button>
                    @endif
                </article>

                {{-- Card 3: Drop-In Open Play Card --}}
                <article class="md:col-span-3 rounded-2xl border border-[var(--line)] bg-[var(--ball)]/25 p-5 flex flex-col justify-between gap-4 min-w-0">
                    <div class="space-y-2">
                        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-1 text-xs font-bold uppercase tracking-wider text-[var(--ink)]">
                            Drop-In Mixers
                        </span>
                        <h3 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)] tracking-tight">
                            Playing solo?
                        </h3>
                        <p class="text-sm text-[var(--ink-soft)] leading-relaxed">
                            Join Open Play sessions filtered by skill level with live spot counters.
                        </p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="min-h-12 inline-flex items-center justify-center self-start rounded-full bg-[var(--court)] px-4 text-sm font-bold text-white transition-[transform,background-color] duration-150 sm:hover:bg-[var(--court-dark)] active:scale-[0.97]"
                        >
                            Open Play board
                        </a>
                    @endif
                </article>
            </div>
        </section>

        {{-- Compact 3-Step Booking Rhythm --}}
        <section aria-label="How booking works" class="space-y-3 pt-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">How it works</p>
                <h2 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.015em] text-[var(--ink)]">
                    Court booked in two taps.
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5 min-w-0">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[var(--ball)] text-xs font-extrabold text-[var(--ink)] tabular-nums">01</span>
                    <h3 class="text-base font-bold text-[var(--ink)]">Pick a time block</h3>
                    <p class="text-sm text-[var(--ink-soft)]">See real prices up front across Morning, Afternoon, and Evening slots.</p>
                </div>
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5 min-w-0">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[var(--ball)] text-xs font-extrabold text-[var(--ink)] tabular-nums">02</span>
                    <h3 class="text-base font-bold text-[var(--ink)]">Hold &amp; send proof</h3>
                    <p class="text-sm text-[var(--ink-soft)]">Enter just your name and mobile, then upload GCash or Maya proof within {{ $holdMinutes }}m.</p>
                </div>
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5 min-w-0">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[var(--ball)] text-xs font-extrabold text-[var(--ink)] tabular-nums">03</span>
                    <h3 class="text-base font-bold text-[var(--ink)]">Scan QR pass at check-in</h3>
                    <p class="text-sm text-[var(--ink-soft)]">Add the session to your calendar, share with your group, and walk straight on court.</p>
                </div>
            </div>
        </section>

        {{-- Split FAQ Accordion & Quick Venue Links --}}
        <section aria-label="Before you ask" class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-2 items-start">
            <div class="lg:col-span-5 lg:sticky lg:top-24 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-3 min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Quick answers</p>
                <h2 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.015em] text-[var(--ink)]">
                    Any question? We got you.
                </h2>
                <p class="text-sm text-[var(--ink-soft)] leading-relaxed">
                    Everything you need to know about holds, paddles, Open Play, and arriving at the club.
                </p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <a href="{{ $directionsUrl }}" target="_blank" rel="noopener noreferrer" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--paper)] text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)]">
                        Get directions
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                        <a href="{{ route('customer.venue') }}" class="min-h-12 inline-flex items-center px-4 rounded-full bg-[var(--court)] text-xs font-bold text-white sm:hover:bg-[var(--court-dark)]">
                            Full venue info
                        </a>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-7 space-y-2.5 text-sm min-w-0">
                <details class="group rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-1" open>
                    <summary class="min-h-12 flex cursor-pointer items-center justify-between gap-3 py-2 font-bold text-[var(--ink)] list-none [&::-webkit-details-marker]:hidden">
                        <span>How do {{ $holdMinutes }}-minute holds and GCash / Maya payments work?</span>
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ink-soft)] transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </summary>
                    <p class="pb-3 text-[var(--ink-soft)] whitespace-pre-line break-words">
                        {{ $faqText !== '' ? $faqText : "Tap a slot and submit your name and mobile to hold your court for {$holdMinutes} minutes. On the next screen, pay via GCash, Maya, or bank transfer and upload your receipt for front-desk verification." }}
                    </p>
                </details>

                <details class="group rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-1">
                    <summary class="min-h-12 flex cursor-pointer items-center justify-between gap-3 py-2 font-bold text-[var(--ink)] list-none [&::-webkit-details-marker]:hidden">
                        <span>Do I need to bring my own paddles and balls?</span>
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ink-soft)] transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </summary>
                    <p class="pb-3 text-[var(--ink-soft)]">
                        Nope! Expand the "Add paddles &amp; balls" toggle right under court preference before you lock your slot, or grab walk-in rentals at the front desk.
                    </p>
                </details>

                <details class="group rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-1">
                    <summary class="min-h-12 flex cursor-pointer items-center justify-between gap-3 py-2 font-bold text-[var(--ink)] list-none [&::-webkit-details-marker]:hidden">
                        <span>How do I check in or open my booking pass later?</span>
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ink-soft)] transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </summary>
                    <p class="pb-3 text-[var(--ink-soft)]">
                        Once confirmed, you get a ticket-style QR pass with court assignment and calendar export. You can pull it up anytime under "Find booking" using your mobile number and booking token.
                    </p>
                </details>

                <details class="group rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-1">
                    <summary class="min-h-12 flex cursor-pointer items-center justify-between gap-3 py-2 font-bold text-[var(--ink)] list-none [&::-webkit-details-marker]:hidden">
                        <span>What is the cancellation or reschedule policy?</span>
                        <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ink-soft)] transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                        </svg>
                    </summary>
                    <p class="pb-3 text-[var(--ink-soft)]">{{ $cancelPolicyText }}</p>
                </details>

                @if ($houseRules !== '')
                    <details class="group rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-1">
                        <summary class="min-h-12 flex cursor-pointer items-center justify-between gap-3 py-2 font-bold text-[var(--ink)] list-none [&::-webkit-details-marker]:hidden">
                            <span>What are the club house rules?</span>
                            <svg width="16" height="16" class="h-4 w-4 shrink-0 text-[var(--ink-soft)] transition-transform duration-150 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <p class="pb-3 text-[var(--ink-soft)] whitespace-pre-line break-words">{{ $houseRules }}</p>
                    </details>
                @endif
            </div>
        </section>
    @endif
</div>
