<div class="min-w-0" wire:poll.30s>
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.55fr)_minmax(320px,0.85fr)] items-start gap-6 lg:gap-8">
        {{-- Primary Column --}}
        <div class="flex flex-col gap-7 min-w-0">
            {{-- Greeting + Side-by-Side Primary CTAs --}}
            <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-2 rounded-full border border-[var(--active)]/25 bg-[var(--active-tint)] px-3 py-1 font-mono text-[11px] font-bold uppercase tracking-[0.04em] text-[var(--active-ink)] mb-2.5">
                        <span class="h-2 w-2 rounded-full bg-[var(--active)]" aria-hidden="true"></span>
                        <span class="tabular-nums">{{ $courtsFreeNow }} of {{ $totalCourts }} courts free now</span>
                    </span>
                    <h1 class="font-[family-name:var(--font-display)] text-3xl sm:text-4xl font-extrabold tracking-[-0.035em] leading-[1.05] text-[var(--ink)]">
                        Welcome back, {{ $firstName }}
                    </h1>
                    <p class="mt-1.5 text-sm text-[var(--ink-soft)] max-w-[44ch]">
                        Ready for another game? Your saved phone and preferences are pre-filled.
                    </p>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 shrink-0">
                    <a
                        href="{{ route('customer.book') }}"
                        class="min-h-12 inline-flex items-center justify-center gap-2 rounded-full bg-[var(--ball)] px-5 text-sm font-extrabold text-[var(--on-ball)] whitespace-nowrap shadow-xs sm:hover:opacity-90 active:scale-[0.97] transition-[transform,opacity] duration-150"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z"/></svg>
                        <span>Book a Court</span>
                    </a>
                    <a
                        href="{{ route('customer.open-play') }}"
                        class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line-strong)] bg-[var(--card)] px-5 text-sm font-bold text-[var(--ink)] whitespace-nowrap sm:hover:border-[var(--court)] active:scale-[0.97] transition-[transform,border-color] duration-150"
                    >
                        Open Play
                    </a>
                </div>
            </section>

            {{-- Priority #1 Perforated Ticket Card --}}
            @if ($priorityBooking !== null)
                @php
                    $isPending = $priorityBooking->status === \App\Enums\BookingStatus::PendingPayment;
                    $isVerifying = $priorityBooking->status === \App\Enums\BookingStatus::PendingVerification;
                    $startManila = $priorityBooking->start_at->toImmutable()->setTimezone('Asia/Manila');
                    $endManila = $priorityBooking->end_at->toImmutable()->setTimezone('Asia/Manila');
                    $rentalSummary = $priorityBooking->rentals->map(fn ($r) => $r->qty.'× '.($r->rentalItem?->name ?? 'Gear'))->implode(', ');
                    $expiresIso = $priorityBooking->hold_expires_at?->toImmutable()->utc()->toIso8601String();
                @endphp
                <section
                    aria-label="Next court reservation"
                    class="relative overflow-hidden rounded-3xl bg-[var(--court)] text-white shadow-[0_22px_48px_-22px_rgba(7,17,32,0.42)]"
                >
                    <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.08]" viewBox="0 0 800 300" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                        <rect x="30" y="20" width="740" height="260" stroke="white" stroke-width="2" />
                        <line x1="400" y1="20" x2="400" y2="280" stroke="white" stroke-width="2.5" stroke-dasharray="8 7" />
                    </svg>

                    <div class="relative z-10 px-6 pt-5 pb-4 space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full px-3 py-1 font-mono text-[11px] font-bold uppercase tracking-[0.05em] {{ $isPending ? 'bg-[var(--amber)] text-[var(--ink)]' : ($isVerifying ? 'bg-[var(--sky)] text-white' : 'bg-[var(--ball)] text-[var(--ink)]') }}">
                                {{ $isPending ? 'Payment Needed' : ($isVerifying ? 'Verifying Payment' : 'Confirmed Pass') }}
                            </span>

                            @if ($isPending && $expiresIso !== null)
                                <span
                                    class="font-mono text-xs font-bold text-[var(--ball)] tabular-nums"
                                    x-data="{
                                        label: '',
                                        target: Date.parse(@js($expiresIso)),
                                        tick() {
                                            const diff = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
                                            const m = String(Math.floor(diff / 60)).padStart(2, '0');
                                            const s = String(diff % 60).padStart(2, '0');
                                            this.label = diff > 0 ? 'Pay within ' + m + ':' + s : 'Hold expiring';
                                        }
                                    }"
                                    x-init="tick(); setInterval(() => tick(), 1000)"
                                    x-text="label"
                                ></span>
                            @else
                                <span class="font-mono text-xs font-semibold text-white/75">
                                    {{ $priorityBooking->court?->name ?? 'Assigned court' }}
                                </span>
                            @endif
                        </div>

                        <div>
                            <p class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-[-0.03em] leading-tight tabular-nums">
                                {{ $startManila->format('D, M j') }} &bull; {{ $startManila->format('g:i A') }} &ndash; {{ $endManila->format('g:i A') }}
                            </p>
                            <p class="mt-1 text-sm text-white/80">
                                {{ ucfirst($priorityBooking->court?->type?->value ?? 'Court') }}
                                &bull; {{ (int) $priorityBooking->start_at->diffInMinutes($priorityBooking->end_at) }} min
                                @if ($rentalSummary !== '') &bull; {{ $rentalSummary }} @endif
                            </p>
                        </div>
                    </div>

                    <div class="relative z-10 h-5 flex items-center px-5" aria-hidden="true">
                        <span class="flex-1 border-t border-dashed border-white/25"></span>
                        <span class="absolute -left-2.5 top-1/2 -translate-y-1/2 h-5 w-5 rounded-full bg-[var(--paper)]"></span>
                        <span class="absolute -right-2.5 top-1/2 -translate-y-1/2 h-5 w-5 rounded-full bg-[var(--paper)]"></span>
                    </div>

                    <div class="relative z-10 px-6 pt-3 pb-5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-mono text-[10px] font-bold uppercase tracking-[0.08em] text-white/70">
                                {{ $isPending ? 'Balance Due' : 'Total' }}
                            </p>
                            <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold text-[var(--ball)] tabular-nums leading-tight">
                                &#8369;{{ number_format((int) round(($isPending ? $priorityBooking->balanceDueCentavos() : $priorityBooking->total_centavos) / 100)) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if ($isPending)
                                <a href="{{ route('customer.pass', ['token' => $priorityBooking->public_token]) }}" class="min-h-12 inline-flex items-center rounded-full border border-white/25 bg-white/10 px-4 text-sm font-bold text-white sm:hover:bg-white/20">
                                    View Pass
                                </a>
                                <a href="{{ route('customer.pay', ['token' => $priorityBooking->public_token]) }}" class="min-h-12 inline-flex items-center rounded-full bg-[var(--ball)] px-5 text-sm font-extrabold text-[var(--on-ball)] sm:hover:opacity-90">
                                    Upload Proof &rarr;
                                </a>
                            @else
                                <a href="{{ route('customer.ics', ['token' => $priorityBooking->public_token]) }}" class="min-h-12 inline-flex items-center rounded-full border border-white/25 bg-white/10 px-4 text-sm font-bold text-white sm:hover:bg-white/20">
                                    Add to Calendar
                                </a>
                                <a href="{{ route('customer.pass', ['token' => $priorityBooking->public_token]) }}" class="min-h-12 inline-flex items-center rounded-full bg-[var(--ball)] px-5 text-sm font-extrabold text-[var(--on-ball)] sm:hover:opacity-90">
                                    Show QR Pass &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                </section>
            @else
                <section class="rounded-3xl border border-dashed border-[var(--line-strong)] bg-[var(--card)] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <p class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ink-soft)]">No upcoming reservation</p>
                        <h2 class="font-[family-name:var(--font-display)] text-xl font-extrabold text-[var(--ink)]">Ready to lock in your next game?</h2>
                        <p class="text-sm text-[var(--ink-soft)]">Pick an open slot below or jump straight into tonight&rsquo;s Open Play mixer.</p>
                    </div>
                    <a href="{{ route('customer.book') }}" class="min-h-12 shrink-0 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)]">
                        Reserve a slot
                    </a>
                </section>
            @endif

            {{-- Quick Book Next Openings --}}
            @if ($quickOpenings !== [])
                <section class="space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Quick book next openings</h2>
                        <a href="{{ route('customer.book') }}" class="text-xs font-bold text-[var(--court)] hover:underline whitespace-nowrap">See all times &rarr;</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        @foreach ($quickOpenings as $slot)
                            <a
                                href="{{ route('customer.book') }}"
                                class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 flex flex-col gap-1.5 sm:hover:border-[var(--court)] sm:hover:-translate-y-0.5 transition-[border-color,transform] duration-150"
                            >
                                <span class="font-mono text-[10.5px] font-bold uppercase tracking-[0.06em] text-[var(--ink-soft)]">{{ $slot['day_label'] }}</span>
                                <span class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)] tabular-nums">{{ $slot['label'] }}</span>
                                <div class="mt-1 flex items-center justify-between text-xs">
                                    <span class="text-[var(--ink-soft)]">{{ $slot['duration'] }} min</span>
                                    <strong class="font-mono text-[var(--ink)] tabular-nums">&#8369;{{ number_format($slot['price_pesos']) }}</strong>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Open Play Mixers --}}
            @if ($openPlaySessions->isNotEmpty())
                <section class="space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Open Play near your level</h2>
                        <a href="{{ route('customer.open-play') }}" class="text-xs font-bold text-[var(--court)] hover:underline whitespace-nowrap">All sessions &rarr;</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach ($openPlaySessions as $session)
                            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 flex items-center justify-between gap-4 min-w-0">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span class="rounded-full bg-[var(--mist)] px-2.5 py-0.5 font-mono text-[10.5px] font-bold text-[var(--ink)] tabular-nums">
                                            {{ $session['start_manila']->format('D g:i A') }}
                                        </span>
                                        <span class="rounded-full px-2.5 py-0.5 font-mono text-[10.5px] font-bold tabular-nums {{ $session['spots_left'] > 0 ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                                            {{ $session['spots_left'] }} left
                                        </span>
                                    </div>
                                    <h3 class="font-[family-name:var(--font-display)] text-base font-extrabold text-[var(--ink)] truncate">{{ $session['title'] }}</h3>
                                    <p class="font-mono text-[11px] text-[var(--ink-soft)] tabular-nums">
                                        {{ $session['court_type'] }} &bull; {{ $session['skill_label'] }} &bull; &#8369;{{ number_format($session['price_pesos']) }}
                                    </p>
                                </div>
                                <a href="{{ route('customer.open-play') }}" class="min-h-11 shrink-0 inline-flex items-center rounded-full bg-[var(--court)] px-4 text-xs font-bold text-white sm:hover:bg-[var(--court-dark)]">
                                    Join
                                </a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Secondary Column --}}
        <aside class="flex flex-col gap-6 min-w-0">
            {{-- Club Card Stats --}}
            <section class="rounded-3xl border border-[var(--line)] bg-[var(--card)] p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">Your Club Card</h2>
                    <a href="{{ route('customer.profile') }}" class="text-xs font-bold text-[var(--court)] hover:underline">Edit profile</a>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-[var(--mist)] p-3.5">
                        <p class="text-[11px] font-semibold text-[var(--ink-soft)]">Games Played</p>
                        <p class="mt-0.5 font-[family-name:var(--font-display)] text-2xl font-extrabold text-[var(--ink)] tabular-nums">{{ $gamesPlayed }}</p>
                    </div>
                    <div class="rounded-2xl bg-[var(--mist)] p-3.5">
                        <p class="text-[11px] font-semibold text-[var(--ink-soft)]">Active Holds</p>
                        <p class="mt-0.5 font-[family-name:var(--font-display)] text-2xl font-extrabold text-[var(--ink)] tabular-nums">
                            {{ $activeHolds }} <span class="text-sm font-medium text-[var(--ink-soft)]">/ {{ $maxActiveHolds }}</span>
                        </p>
                    </div>
                </div>
                <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                    <span class="text-[var(--ink-soft)] font-medium">Skill Level</span>
                    <strong class="font-mono text-[var(--ink)]">{{ $user->skill_level ?: 'Not set' }}</strong>
                </div>
            </section>

            {{-- Recent Bookings --}}
            <section class="rounded-3xl border border-[var(--line)] bg-[var(--card)] p-6 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">Recent Bookings</h2>
                    <a href="{{ route('customer.find') }}" class="text-xs font-bold text-[var(--court)] hover:underline">All passes</a>
                </div>

                @if ($recentBookings->isEmpty())
                    <p class="text-sm text-[var(--ink-soft)] py-2">No bookings yet — your completed and upcoming games will show up here.</p>
                @else
                    <div class="divide-y divide-[var(--line)]">
                        @foreach ($recentBookings as $b)
                            @php $bStart = $b->start_at->toImmutable()->setTimezone('Asia/Manila'); @endphp
                            <div class="py-3 first:pt-1 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[var(--ink)] truncate tabular-nums">{{ $bStart->format('D, M j') }} &bull; {{ $bStart->format('g:i A') }}</p>
                                    <p class="font-mono text-[11px] text-[var(--ink-soft)] tabular-nums truncate">
                                        {{ ucfirst($b->court?->type?->value ?? 'Court') }} &bull; {{ $b->status->label() }} &bull; &#8369;{{ number_format((int) round($b->total_centavos / 100)) }}
                                    </p>
                                </div>
                                <a href="{{ route('customer.book') }}" class="min-h-9 shrink-0 inline-flex items-center rounded-full border border-[var(--line-strong)] px-3 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] sm:hover:bg-[var(--mist)]">
                                    Rebook
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Quick Venue Info --}}
            <section class="rounded-3xl border border-[var(--line)] bg-[var(--mist)] p-6 space-y-2">
                <p class="font-mono text-[10.5px] font-bold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Club Info</p>
                <p class="text-sm font-extrabold text-[var(--ink)]">{{ $clubHoursLabel }}</p>
                <p class="text-xs leading-relaxed text-[var(--ink-soft)]">
                    Free cancel up to {{ $cancelCutoffHours }} {{ $cancelCutoffHours === 1 ? 'hr' : 'hrs' }} before start.
                    @if ($cheapestRentalPesos !== null)
                        Gear rentals from &#8369;{{ number_format($cheapestRentalPesos) }}/{{ $cheapestRentalBlock }}m.
                    @endif
                </p>
                <a href="{{ route('customer.venue') }}" class="inline-block pt-1 text-xs font-bold text-[var(--court)] hover:underline">
                    Map &amp; house rules &rarr;
                </a>
            </section>
        </aside>
    </div>
</div>
