<div
    class="min-w-0 {{ $selectedSlot !== null ? 'pb-28' : '' }}"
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
        {{-- Compact Court-Line Editorial Hero: keeps date & time chips above the fold on mobile --}}
        <section class="relative overflow-hidden rounded-3xl bg-[var(--court)] text-white p-4 sm:p-6 lg:p-7 shadow-[0_22px_50px_-24px_rgba(7,17,32,0.45)]">
            <img
                src="{{ $heroImageUrl ?? asset('images/hero-court.webp') }}"
                alt="Pickleball paddles and pickleballs on indoor court"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-75"
            >
            {{-- Directional dark scrim guarantees WCAG AAA contrast over bright court photography on mobile & desktop --}}
            <div
                class="pointer-events-none absolute inset-0 sm:hidden"
                style="background: linear-gradient(180deg, rgba(7, 17, 32, 0.88) 0%, rgba(7, 17, 32, 0.78) 55%, rgba(7, 17, 32, 0.90) 100%);"
                aria-hidden="true"
            ></div>
            <div
                class="pointer-events-none absolute inset-0 hidden sm:block"
                style="background: linear-gradient(95deg, rgba(7, 17, 32, 0.92) 0%, rgba(7, 17, 32, 0.82) 52%, rgba(7, 17, 32, 0.48) 100%), linear-gradient(0deg, rgba(7, 17, 32, 0.55) 0%, transparent 50%);"
                aria-hidden="true"
            ></div>
            {{-- Signature architectural kitchen-line court overlay --}}
            <svg
                class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.10] mix-blend-screen"
                viewBox="0 0 1000 320"
                fill="none"
                preserveAspectRatio="xMidYMid slice"
                aria-hidden="true"
            >
                <rect x="40" y="24" width="920" height="272" stroke="white" stroke-width="2" />
                <line x1="500" y1="24" x2="500" y2="296" stroke="white" stroke-width="2.5" stroke-dasharray="8 7" />
                <line x1="340" y1="24" x2="340" y2="296" stroke="white" stroke-width="1.5" />
                <line x1="660" y1="24" x2="660" y2="296" stroke="white" stroke-width="1.5" />
                <line x1="40" y1="160" x2="340" y2="160" stroke="white" stroke-width="1.5" />
                <line x1="660" y1="160" x2="960" y2="160" stroke="white" stroke-width="1.5" />
            </svg>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4 min-w-0">
                <div class="space-y-2 min-w-0">
                    <div class="inline-flex flex-wrap items-center gap-2 rounded-full border border-white/25 bg-black/35 backdrop-blur-md px-3 py-1 text-[11px] font-bold uppercase tracking-[0.08em] text-white">
                        <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[var(--ball)] opacity-60 motion-reduce:hidden"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-[var(--ball)]"></span>
                        </span>
                        <span>Laro tayo!</span>
                        <span aria-hidden="true" class="text-white/50">&bull;</span>
                        @if ($tablesReady && $totalCourts > 0)
                            @php $courtsFree = max(0, $totalCourts - $courtsInUse); @endphp
                            <span class="tabular-nums font-mono">{{ $courtsFree }} of {{ $totalCourts }} courts free</span>
                        @else
                            <span>Instant Court Booking</span>
                        @endif
                    </div>

                    <h1
                        class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-[-0.03em] leading-[1.06] text-white break-words text-balance"
                        style="text-shadow: 0 2px 14px rgba(7, 17, 32, 0.55);"
                    >
                        {{ $headline }}
                    </h1>

                    <p
                        class="text-xs sm:text-sm text-white/95 leading-snug max-w-xl"
                        style="text-shadow: 0 1px 8px rgba(7, 17, 32, 0.55);"
                    >
                        @if ($tablesReady && $firstAvailable !== null)
                            Fastest opening:
                            <strong class="font-bold text-[var(--ball)] tabular-nums">{{ \Carbon\CarbonImmutable::parse($firstAvailable['start_at_manila'])->format('D g:i A') }}</strong>
                            (&#8369;{{ number_format((int) round($firstAvailable['price_centavos'] / 100)) }}) &bull; {{ $holdMinutes }}-min hold &bull; Zero account wall to browse
                        @else
                            Live time blocks, transparent peso pricing, and {{ $holdMinutes }}-minute holds.
                        @endif
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                    @if ($tablesReady && $firstAvailable !== null)
                        <div class="hidden sm:flex items-center gap-3 rounded-2xl border border-white/15 bg-black/20 backdrop-blur-md px-4 py-2 text-xs text-white/85">
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-[0.08em] text-[var(--ball)]">Next Open</p>
                                <p class="font-bold tabular-nums text-white">{{ \Carbon\CarbonImmutable::parse($firstAvailable['start_at_manila'])->format('D g:i A') }}</p>
                            </div>
                            <span class="h-6 w-px bg-white/15" aria-hidden="true"></span>
                            <div>
                                <p class="text-[10px] font-mono font-bold uppercase tracking-[0.08em] text-white/60">Hold</p>
                                <p class="font-bold tabular-nums text-white">{{ $holdMinutes }}m</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="selectFirstAvailable"
                            class="min-h-12 w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-full bg-[var(--ball)] px-6 text-sm font-extrabold text-[var(--ink)] whitespace-nowrap shadow-[0_10px_26px_-10px_rgba(214,242,58,0.65)] transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                        >
                            <svg width="16" height="16" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd"/></svg>
                            <span>First available</span>
                        </button>
                    @else
                        <a
                            href="#book-slots"
                            class="min-h-12 w-full sm:w-auto inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-6 text-sm font-extrabold text-[var(--ink)] shadow-sm transition-[transform,filter] duration-150 ease-[var(--ease-out)] sm:hover:brightness-95 active:scale-[0.97]"
                        >
                            Book a Court
                        </a>
                    @endif
                </div>
            </div>
        </section>

        @if ($tablesReady)
            {{-- Primary Booking Workbench --}}
            <section id="book-slots" aria-label="Book a court" class="space-y-5 scroll-mt-20">
                {{-- Step 01: 7-Day Date Strip --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex h-6 items-center rounded-full bg-[var(--court)] px-2.5 font-mono text-[10px] font-bold tracking-[0.08em] text-[var(--ball)] shrink-0">01</span>
                            <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)] truncate">
                                Pick a day
                            </h2>
                        </div>
                        <span class="font-mono text-[11px] font-semibold text-[var(--ink-soft)] shrink-0">Asia/Manila</span>
                    </div>

                    <div class="flex gap-2 overflow-x-auto no-scrollbar date-strip-mask snap-x snap-mandatory pb-1 -mx-1 px-1 pr-6">
                        @foreach ($dateChips as $chip)
                            @php $isSelected = $selectedDate === $chip['date']; @endphp
                            <button
                                type="button"
                                wire:click="selectDate('{{ $chip['date'] }}')"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                class="snap-start min-h-[4.1rem] min-w-[5.35rem] shrink-0 rounded-2xl px-3.5 py-2 flex flex-col items-center justify-center border text-center transition-[transform,background-color,border-color,box-shadow] duration-150 ease-[var(--ease-out)] active:scale-95 {{ $isSelected ? 'border-[var(--court)] bg-[var(--court)] text-white shadow-[0_10px_22px_-12px_rgba(11,25,44,0.55)]' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)] sm:hover:border-[var(--court)]/50' }}"
                            >
                                <span class="text-[11px] font-semibold uppercase tracking-[0.05em] {{ $isSelected ? 'text-white/75' : 'text-[var(--ink-soft)]' }}">
                                    {{ $chip['dayLabel'] }}
                                </span>
                                <span class="text-sm font-extrabold tabular-nums flex items-center gap-1.5 mt-0.5">
                                    <span>{{ $chip['dateLabel'] }}</span>
                                    <span
                                        class="inline-block h-2 w-2 rounded-full {{ $chip['hasOpenings'] ? ($isSelected ? 'bg-[var(--ball)]' : 'bg-[var(--court)]') : 'bg-[var(--line-strong)]/60' }}"
                                        title="{{ $chip['hasOpenings'] ? 'Slots available' : 'No openings' }}"
                                    ></span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Duration Stepper + Segmented Court Preference --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex items-center justify-between gap-3 shadow-[0_2px_10px_-6px_rgba(11,25,44,0.08)]">
                        <div class="min-w-0">
                            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">Session length</p>
                            @php
                                $durLabel = $durationMinutes % 60 === 0
                                    ? (($durationMinutes / 60) == 1 ? '1 hr' : ($durationMinutes / 60).' hrs')
                                    : $durationMinutes.' min';
                            @endphp
                            <p class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)] tabular-nums leading-tight mt-0.5">
                                {{ $durLabel }} <span class="text-xs font-semibold text-[var(--ink-soft)]">&bull; {{ $durationMinutes }}m</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                wire:click="decreaseDuration"
                                aria-label="Decrease duration"
                                @disabled($durationMinutes <= $minDuration)
                                class="touch-manipulation min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--mist)] text-lg font-bold text-[var(--ink)] disabled:opacity-35 sm:hover:border-[var(--court)] sm:hover:bg-[var(--paper)] active:scale-95 transition-[transform,border-color,background-color] duration-150 ease-[var(--ease-out)]"
                            >
                                &minus;
                            </button>
                            <button
                                type="button"
                                wire:click="increaseDuration"
                                aria-label="Increase duration"
                                @disabled($durationMinutes >= $maxDuration)
                                class="touch-manipulation min-h-12 min-w-12 rounded-full border border-[var(--line)] bg-[var(--mist)] text-lg font-bold text-[var(--ink)] disabled:opacity-35 sm:hover:border-[var(--court)] sm:hover:bg-[var(--paper)] active:scale-95 transition-[transform,border-color,background-color] duration-150 ease-[var(--ease-out)]"
                            >
                                +
                            </button>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex flex-col justify-center gap-2 shadow-[0_2px_10px_-6px_rgba(11,25,44,0.08)]">
                        <p class="font-mono text-[10px] font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">Court preference</p>
                        <div class="grid grid-cols-3 gap-1 rounded-full bg-[var(--mist)] p-1 border border-[var(--line)]">
                            @foreach (['any' => 'Any', 'indoor' => 'Indoor', 'outdoor' => 'Outdoor'] as $key => $label)
                                @php $prefActive = $preference === $key; @endphp
                                <button
                                    type="button"
                                    wire:click="setPreference('{{ $key }}')"
                                    aria-pressed="{{ $prefActive ? 'true' : 'false' }}"
                                    class="min-h-11 rounded-full px-3 text-sm font-bold transition-[transform,background-color,color,box-shadow] duration-150 ease-[var(--ease-out)] active:scale-95 {{ $prefActive ? 'bg-[var(--court)] text-white shadow-sm' : 'text-[var(--ink-soft)] sm:hover:text-[var(--ink)]' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Step 02: Ticket-Style Time Slots Grouped by Period --}}
                <div class="space-y-3.5 pt-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex h-6 items-center rounded-full bg-[var(--court)] px-2.5 font-mono text-[10px] font-bold tracking-[0.08em] text-[var(--ball)] shrink-0">02</span>
                            <h2 class="font-[family-name:var(--font-display)] text-lg sm:text-xl font-extrabold tracking-tight text-[var(--ink)] truncate">
                                Pick a time
                            </h2>
                        </div>
                        <span class="text-xs font-medium text-[var(--ink-soft)] shrink-0">Auto-assigned court</span>
                    </div>

                    @php
                        $totalAvailableSlots = count($periods['morning']) + count($periods['afternoon']) + count($periods['evening']);
                    @endphp

                    @if ($totalAvailableSlots === 0)
                        <div class="rounded-3xl border border-dashed border-[var(--line-strong)] bg-[var(--card)] p-8 text-center space-y-2">
                            <div class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[var(--mist)] text-[var(--court)]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/><path stroke-linecap="round" d="m10 14 4 4m0-4-4 4"/></svg>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">No openings on this day</p>
                            <p class="text-sm text-[var(--ink-soft)] max-w-sm mx-auto">Try switching court preference to Any or tap another day above to jump straight in.</p>
                        </div>
                    @else
                        <div class="space-y-6">
                            @foreach (['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening'] as $periodKey => $periodTitle)
                                @if ($periods[$periodKey] !== [])
                                    <div class="rounded-3xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-3.5 shadow-[0_4px_18px_-14px_rgba(11,25,44,0.14)]">
                                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-dashed border-[var(--line)]">
                                            <div class="inline-flex items-center gap-2">
                                                @if ($periodKey === 'morning')
                                                    <svg class="h-4 w-4 text-[var(--amber-ink)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                                                @elseif ($periodKey === 'afternoon')
                                                    <svg class="h-4 w-4 text-[var(--sky-ink)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m14.36-5.36-1.42 1.42M7.05 16.95l-1.41 1.41M17.66 17.66l-1.41-1.41M7.05 7.05 5.64 5.64"/><circle cx="12" cy="12" r="3.5"/></svg>
                                                @else
                                                    <svg class="h-4 w-4 text-[var(--court)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>
                                                @endif
                                                <h3 class="font-mono text-xs font-bold uppercase tracking-[0.09em] text-[var(--ink)]">{{ $periodTitle }}</h3>
                                            </div>
                                            <span class="rounded-full bg-[var(--mist)] px-2.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-[var(--ink-soft)]">
                                                {{ count($periods[$periodKey]) }} open
                                            </span>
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
                                                    class="group relative min-h-[4.35rem] w-full rounded-2xl px-3.5 py-2.5 border text-left flex flex-col justify-between gap-1.5 transition-[transform,background-color,border-color,box-shadow] duration-150 ease-[var(--ease-out)] active:scale-[0.97] {{ $isSlotSelected ? 'border-[var(--court)] bg-[var(--ball)] text-[var(--ink)] ring-2 ring-[var(--court)] shadow-[0_10px_22px_-12px_rgba(11,25,44,0.35)]' : 'border-[var(--line)] bg-[var(--paper)] text-[var(--ink)] sm:hover:border-[var(--court)] sm:hover:-translate-y-0.5 sm:hover:shadow-sm' }}"
                                                >
                                                    <div class="flex items-baseline justify-between gap-1.5 w-full">
                                                        <span class="font-[family-name:var(--font-display)] text-base font-extrabold tabular-nums whitespace-nowrap leading-none">{{ $slot['label'] }}</span>
                                                        <span class="shrink-0 font-mono text-xs font-bold tabular-nums text-[var(--court-dark)] whitespace-nowrap">
                                                            &#8369;{{ number_format((int) round($slot['price_centavos'] / 100)) }}
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center justify-between gap-1.5 w-full">
                                                        <p class="text-[11px] font-medium tabular-nums truncate {{ $isSlotSelected ? 'text-[var(--ink)]/80' : 'text-[var(--ink-soft)]' }}">
                                                            &rarr; {{ $slotEndLabel }}
                                                        </p>
                                                        @if ($openCourts === 1)
                                                            <span class="shrink-0 rounded-full px-1.5 py-0.5 font-mono text-[9.5px] font-bold uppercase tracking-[0.04em] {{ $isSlotSelected ? 'bg-[var(--court)] text-[var(--ball)]' : 'bg-[var(--amber-tint)] text-[var(--amber-ink)]' }}">
                                                                Last
                                                            </span>
                                                        @elseif ($isSlotSelected)
                                                            <span class="shrink-0 inline-flex h-4 w-4 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)]" aria-hidden="true">
                                                                <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                                            </span>
                                                        @endif
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- Sticky Bottom Dock --}}
            @if ($selectedSlot !== null)
                <div
                    class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--line)] chrome-translucent px-4 py-3 shadow-[0_-12px_32px_-16px_rgba(11,25,44,0.2)] motion-safe-fade"
                    style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));"
                >
                    <div class="max-w-5xl mx-auto flex items-center justify-between gap-3">
                        <div class="min-w-0 flex items-center gap-3">
                            <span class="hidden sm:inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-[var(--court)] text-[var(--ball)] shrink-0" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-[var(--ink-soft)] truncate tabular-nums">
                                    {{ \Carbon\CarbonImmutable::parse($selectedSlot['start_at_manila'])->format('D, M j') }} &bull; {{ $selectedSlot['label'] }} ({{ $durationMinutes }}m)
                                </p>
                                <p class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)] tabular-nums leading-tight">
                                    &#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="openConfirmSheet"
                            class="min-h-12 shrink-0 inline-flex items-center justify-center gap-2 rounded-full bg-[var(--ball)] px-6 text-base font-extrabold text-[var(--on-ball)] shadow-[0_8px_22px_-8px_rgba(214,242,58,0.8)] sm:hover:opacity-90 active:scale-[0.97] transition-[transform,opacity] duration-150 ease-[var(--ease-out)]"
                        >
                            <span>Continue</span>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>
            @endif

            {{-- Perforated Court-Pass Confirm Bottom Sheet (100dvh safe) --}}
            @if ($showConfirmSheet && $selectedStartAt !== '')
                @php
                    $sheetStartManila = $selectedSlot !== null
                        ? \Carbon\CarbonImmutable::parse($selectedSlot['start_at_manila'])
                        : \Carbon\CarbonImmutable::parse($selectedStartAt)->setTimezone('Asia/Manila');
                    $sheetEndManila = $selectedSlot !== null
                        ? \Carbon\CarbonImmutable::parse($selectedSlot['end_at_manila'])
                        : $sheetStartManila->addMinutes($durationMinutes);
                    $playLabel = $durationMinutes % 60 === 0
                        ? (($durationMinutes / 60) == 1 ? '1 hr' : ($durationMinutes / 60).' hrs')
                        : $durationMinutes.' min';
                @endphp
                <div
                    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/55 backdrop-blur-[3px] p-0 sm:p-4 motion-safe-fade"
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
                        class="w-full sm:max-w-lg max-h-[92dvh] overflow-y-auto overscroll-contain rounded-t-3xl sm:rounded-3xl border border-[var(--line)] bg-[var(--card)] shadow-2xl focus:outline-none motion-safe-fade"
                        style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));"
                    >
                        {{-- Ticket Header Band --}}
                        <div
                            class="relative overflow-hidden bg-[var(--court)] text-white px-5 sm:px-6 pt-3 pb-5 touch-none select-none cursor-grab active:cursor-grabbing"
                            @pointerdown="onPointerDown($event)"
                            @pointermove="onPointerMove($event)"
                            @pointerup="onPointerUp($event)"
                            @pointercancel="onPointerUp($event)"
                        >
                            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-white/30 sm:hidden" aria-hidden="true"></div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.1em] text-[var(--ball)]">
                                        Court Reservation Ticket &bull; {{ $holdMinutes }}m Hold
                                    </p>
                                    <h2 id="confirm-sheet-title" class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-tight text-white">
                                        Hold your court
                                    </h2>
                                    <p class="text-sm text-white/80 tabular-nums font-medium">
                                        {{ $sheetStartManila->format('D, M j \a\t g:i A') }} &ndash; {{ $sheetEndManila->format('g:i A') }} ({{ $playLabel }})
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="closeConfirmSheet"
                                    aria-label="Close confirm sheet"
                                    class="min-h-12 min-w-12 rounded-full border border-white/20 bg-white/10 text-lg font-bold text-white flex items-center justify-center shrink-0 active:scale-95 transition-[transform,background-color] duration-150 sm:hover:bg-white/20"
                                >
                                    &times;
                                </button>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            @if ($conflictError !== '')
                                <div role="alert" class="rounded-2xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3.5 space-y-2">
                                    <p class="text-sm font-bold text-[var(--ink)]">{{ $conflictError }}</p>
                                    @if (str_contains($conflictError, 'unpaid court holds'))
                                        <a
                                            href="{{ route('customer.find') }}"
                                            class="min-h-11 inline-flex items-center rounded-full border border-[var(--court)] bg-white px-4 text-xs font-bold text-[var(--court)] hover:bg-[var(--paper)]"
                                        >
                                            View or cancel pending holds &rarr;
                                        </a>
                                    @endif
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

                            @if ($rentalItems !== [])
                                <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-4 space-y-2.5">
                                    <p class="font-mono text-[10px] font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">
                                        Optional gear rental
                                    </p>
                                    @if ($rentalError !== '')
                                        <p role="alert" class="text-xs font-semibold text-[var(--clay-ink)]">{{ $rentalError }}</p>
                                    @endif
                                    <div class="divide-y divide-[var(--line)]">
                                        @foreach ($rentalItems as $item)
                                            @php
                                                $itemKey = (string) ($item['key'] ?? ($item['code'] ?: ($item['id'] ?? '')));
                                                $qty = (int) ($rentalQuantities[$itemKey] ?? 0);
                                                $blocks = max(1, (int) ceil($durationMinutes / max(1, (int) $item['block_minutes'])));
                                                $itemPriceCentavos = ((int) $item['price_per_block_centavos']) * $blocks;
                                            @endphp
                                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2" wire:key="sheet-rental-{{ $itemKey }}">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-bold text-[var(--ink)] truncate">{{ $item['name'] }}</p>
                                                    <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                                                        &#8369;{{ number_format((int) round($itemPriceCentavos / 100)) }} &bull; {{ $item['available_qty'] }} left
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <button
                                                        type="button"
                                                        wire:click.prevent.stop="decrementRental('{{ $itemKey }}')"
                                                        aria-label="Remove {{ $item['name'] }} in sheet"
                                                        @disabled($qty <= 0)
                                                        class="touch-manipulation min-h-11 min-w-11 rounded-full border border-[var(--line)] bg-[var(--card)] font-bold text-base text-[var(--ink)] disabled:opacity-35"
                                                    >
                                                        &minus;
                                                    </button>
                                                    <span class="w-6 text-center text-sm font-bold tabular-nums">{{ $qty }}</span>
                                                    <button
                                                        type="button"
                                                        wire:click.prevent.stop="incrementRental('{{ $itemKey }}')"
                                                        aria-label="Add {{ $item['name'] }} in sheet"
                                                        @disabled($qty >= $item['available_qty'])
                                                        class="touch-manipulation min-h-11 min-w-11 rounded-full border border-[var(--line)] bg-[var(--card)] font-bold text-base text-[var(--ink)] disabled:opacity-35"
                                                    >
                                                        +
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <form wire:submit="holdCourt" @submit="rememberDetails()" class="space-y-4">
                                <div>
                                    <label for="customerName" class="block text-sm font-bold text-[var(--ink)]">Your name</label>
                                    <input
                                        id="customerName"
                                        type="text"
                                        wire:model="customerName"
                                        autocomplete="name"
                                        placeholder="e.g., Mia Santos"
                                        class="mt-1.5 min-h-12 w-full rounded-xl border border-[var(--line-strong)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                                    >
                                    @error('customerName')
                                        <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="customerPhone" class="block text-sm font-bold text-[var(--ink)]">Mobile number (GCash / SMS pass)</label>
                                    <input
                                        id="customerPhone"
                                        type="tel"
                                        inputmode="tel"
                                        wire:model="customerPhone"
                                        autocomplete="tel"
                                        aria-describedby="customerPhoneHint"
                                        placeholder="09171234567"
                                        class="mt-1.5 min-h-12 w-full rounded-xl border border-[var(--line-strong)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                                    >
                                    <p id="customerPhoneHint" class="mt-1 text-[11px] text-[var(--ink-soft)]">PH mobile format: 09XX XXX XXXX or +639XX XXX XXXX</p>
                                    @error('customerPhone')
                                        <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Perforated Receipt Breakdown --}}
                                <div class="rounded-2xl border border-dashed border-[var(--line-strong)] bg-[var(--mist)] p-4 space-y-2 text-sm">
                                    <div class="flex justify-between gap-3">
                                        <span class="text-[var(--ink-soft)] min-w-0">
                                            Court &bull; {{ $sheetStartManila->format('g:i A') }} &rarr; {{ $sheetEndManila->format('g:i A') }}
                                            ({{ $playLabel }})
                                        </span>
                                        <span class="font-bold tabular-nums shrink-0 text-[var(--ink)]">
                                            @if ($selectedSlot !== null) &#8369;{{ number_format((int) round($selectedSlot['price_centavos'] / 100)) }} @else &mdash; @endif
                                        </span>
                                    </div>
                                    @foreach ($rentalLines as $line)
                                        <div class="space-y-0.5 min-w-0">
                                            <div class="flex justify-between gap-3">
                                                <span class="text-[var(--ink-soft)] min-w-0 truncate">{{ $line['name'] }} &times;{{ $line['qty'] }}</span>
                                                <span class="font-bold tabular-nums shrink-0 text-[var(--ink)]">&#8369;{{ number_format((int) round($line['total_centavos'] / 100)) }}</span>
                                            </div>
                                            <p class="text-[11px] leading-snug text-[var(--ink-soft)] pl-3 tabular-nums">
                                                {{ $line['blocks'] }} block{{ $line['blocks'] > 1 ? 's' : '' }} &times;
                                                &#8369;{{ number_format((int) round($line['price_per_block_centavos'] / 100)) }}
                                                ({{ $durationMinutes }} min &divide; {{ $line['block_minutes'] }}-min block)
                                            </p>
                                        </div>
                                    @endforeach
                                    <div class="flex items-baseline justify-between border-t border-dashed border-[var(--line-strong)] pt-2.5 text-base font-extrabold text-[var(--ink)]">
                                        <span>Total due</span>
                                        <span class="font-[family-name:var(--font-display)] text-2xl tabular-nums">&#8369;{{ number_format((int) round($grandTotalCentavos / 100)) }}</span>
                                    </div>
                                </div>

                                <p class="text-xs text-[var(--ink-soft)]">{{ $cancelPolicyText }}</p>

                                @unless (auth()->check())
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5">
                                        <p class="text-xs leading-snug text-[var(--ink-soft)] min-w-0 flex-1 basis-40">
                                            You'll be asked to <span class="font-bold text-[var(--ink)]">log in</span> to confirm this reservation. Your pick is saved.
                                        </p>
                                        <button
                                            type="button"
                                            wire:click="stashAndGoToLogin"
                                            class="min-h-12 shrink-0 inline-flex items-center justify-center rounded-full border border-[var(--court)] bg-white px-5 text-sm font-bold text-[var(--court)] transition-[background-color] duration-150 ease-[var(--ease-out)] sm:hover:bg-[var(--mist)] active:scale-[0.97]"
                                        >
                                            Log in
                                        </button>
                                    </div>
                                @endunless

                                <button
                                    type="submit"
                                    @disabled($selectedSlot === null)
                                    wire:loading.attr="disabled"
                                    wire:target="holdCourt"
                                    class="min-h-12 w-full rounded-full bg-[var(--ball)] px-6 text-base font-extrabold text-[var(--on-ball)] shadow-[0_10px_24px_-10px_rgba(214,242,58,0.85)] sm:hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.97] transition-[transform,opacity] duration-150 ease-[var(--ease-out)]"
                                >
                                    @if ($selectedSlot === null)
                                        <span>Pick an available time above</span>
                                    @else
                                        <span wire:loading.remove wire:target="holdCourt">Hold my court ({{ $holdMinutes }} min)</span>
                                        <span wire:loading wire:target="holdCourt">Holding your court...</span>
                                    @endif
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Live Open Play Feed --}}
            @if ($upcomingOpenPlay->isNotEmpty())
                <section aria-label="Upcoming Open Play sessions" class="space-y-3.5 pt-3">
                    <div class="flex items-end justify-between gap-3">
                        <div>
                            <p class="font-mono text-[10.5px] font-bold uppercase tracking-[0.09em] text-[var(--court)]">Open Play &bull; Drop-in Mixers</p>
                            <h2 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                                Drop in. Play this week.
                            </h2>
                        </div>
                        @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                            <a href="{{ route('customer.open-play') }}" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] bg-[var(--card)] text-sm font-bold text-[var(--ink)] shrink-0 sm:hover:border-[var(--court)]">
                                All sessions &rarr;
                            </a>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach ($upcomingOpenPlay as $session)
                            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 flex items-center justify-between gap-3 min-w-0 shadow-[0_2px_12px_-8px_rgba(11,25,44,0.12)] sm:hover:border-[var(--court)]/40 transition-colors">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full bg-[var(--mist)] border border-[var(--line)] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[var(--ink)] tabular-nums">
                                            {{ $session['start_manila']->format('D g:i A') }}
                                        </span>
                                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold tabular-nums {{ $session['spots_left'] > 0 ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-ink)] text-white' }}">
                                            {{ $session['spots_left'] }} left
                                        </span>
                                    </div>
                                    <h3 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)] truncate">{{ $session['title'] }}</h3>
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
                <section aria-label="House rules" class="rounded-2xl border border-[var(--line)] bg-[var(--mist)] p-5">
                    <p class="font-mono text-[10.5px] font-bold uppercase tracking-[0.09em] text-[var(--court)] mb-1.5">House rules</p>
                    <p class="text-sm text-[var(--ink-soft)] leading-relaxed break-words whitespace-pre-line">{{ $houseRules }}</p>
                </section>
            @endif
        @endif
    </div>
</div>
