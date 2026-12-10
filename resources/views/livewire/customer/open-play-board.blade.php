<div class="max-w-3xl mx-auto space-y-5 min-w-0">
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--court-dark)] text-white p-5 sm:p-6 space-y-1">
        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-1 text-xs font-extrabold text-[var(--ink)]">
            Open Play &bull; Drop-in Mixers
        </span>
        <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-tight pt-1">
            Join an open play session
        </h1>
        <p class="text-sm text-white/85">Pick a mixer matching your skill level, reserve your spot, and settle at the desk.</p>
    </section>

    @if ($boardMessage !== '')
        <div role="status" class="rounded-2xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-bold text-[var(--court-dark)]">
            {{ $boardMessage }}
        </div>
    @endif

    @if ($boardError !== '')
        <div role="alert" class="rounded-2xl border border-[var(--clay)] bg-[var(--clay)]/10 px-4 py-3 text-sm font-bold text-[var(--ink)]">
            {{ $boardError }}
        </div>
    @endif

    @if ($cards->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center space-y-2">
            <p class="text-base font-bold text-[var(--ink)]">No upcoming Open Play sessions yet</p>
            <p class="text-sm text-[var(--ink-soft)]">Book a private court anytime on the home screen.</p>
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-5 text-sm font-bold text-[var(--ink)]">
                Book a court
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($cards as $card)
                @php
                    /** @var \App\Models\OpenPlaySession $session */
                    $session = $card['session'];
                    $startManila = $session->start_at->toImmutable()->setTimezone('Asia/Manila');
                    $endManila = $session->end_at->toImmutable()->setTimezone('Asia/Manila');
                    $capacity = max(1, (int) $session->capacity);
                    $spotsLeft = max(0, (int) $card['spotsLeft']);
                    $joinedCount = max(0, $capacity - $spotsLeft);
                    $fillPercent = min(100, (int) round(($joinedCount / $capacity) * 100));
                @endphp
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 flex flex-col gap-3.5 min-w-0">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 min-w-0">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-[var(--mist)] border border-[var(--line)] px-2.5 py-0.5 text-xs font-bold text-[var(--ink)] tabular-nums">
                                    {{ $session->skillRangeLabel() }}
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $spotsLeft > 0 ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                                    {{ $spotsLeft }} spots left
                                </span>
                            </div>
                            <h2 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)] break-words">
                                {{ $session->title }}
                            </h2>
                            <p class="text-sm text-[var(--ink-soft)] tabular-nums">
                                {{ $startManila->format('D, M j \a\t g:i A') }} &ndash; {{ $endManila->format('g:i A') }} &bull;
                                {{ ucfirst($session->court?->type?->value ?? 'court') }} &bull;
                                &#8369;{{ number_format((int) round($session->price_per_player_centavos / 100)) }}/player
                            </p>
                        </div>

                        <div class="shrink-0">
                            @if ($card['hasJoined'])
                                <button
                                    type="button"
                                    wire:click="leaveSession({{ $session->id }})"
                                    class="min-h-12 w-full sm:w-auto rounded-full border border-[var(--clay)]/40 bg-[var(--clay-tint)] px-6 text-sm font-bold text-[var(--clay-ink)]"
                                >
                                    Leave
                                </button>
                            @elseif ($spotsLeft <= 0)
                                <span class="min-h-12 inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-6 text-sm font-bold text-[var(--ink-soft)]">
                                    Full
                                </span>
                            @elseif (auth()->check())
                                <button
                                    type="button"
                                    wire:click="joinSession({{ $session->id }})"
                                    class="min-h-12 w-full sm:w-auto rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] transition-colors duration-150"
                                >
                                    Join session
                                </button>
                            @else
                                <a
                                    href="{{ route('login') }}"
                                    class="min-h-12 inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] transition-colors duration-150"
                                >
                                    Log in to join
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs font-semibold text-[var(--ink-soft)] tabular-nums">
                            <span>{{ $joinedCount }} / {{ $capacity }} players joined</span>
                            <span class="{{ $spotsLeft > 0 ? 'text-[var(--ink)]' : 'text-[var(--clay-ink)]' }}">{{ $spotsLeft > 0 ? $spotsLeft.' open' : 'Waitlist full' }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-[var(--mist)] overflow-hidden">
                            <div class="h-full rounded-full bg-[var(--court)] transition-[width] duration-300" style="width: {{ $fillPercent }}%"></div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
