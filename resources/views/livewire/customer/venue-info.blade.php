<div class="max-w-3xl mx-auto space-y-5 min-w-0">
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--court-dark)] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-tight">
                {{ $venueName }}
            </h1>
            <p class="text-sm text-white/90 break-words">{{ $venueAddress }}</p>
            @if ($venueContact !== '')
                <p class="text-xs font-semibold text-[var(--ball)] tabular-nums">Contact: {{ $venueContact }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a
                href="{{ $directionsUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-5 text-sm font-extrabold text-[var(--ink)]"
            >
                Get directions
            </a>
            <a
                href="{{ route('customer.book') }}"
                class="min-h-12 inline-flex items-center justify-center rounded-full border border-white/30 px-5 text-sm font-bold text-white"
            >
                Book now
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-3">
            <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Operating hours</h2>
            <dl class="divide-y divide-[var(--line)] text-sm">
                @foreach ($hours as $hour)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <dt class="font-medium text-[var(--ink)]">{{ $dayNames[$hour->day_of_week] ?? 'Day' }}</dt>
                        <dd class="tabular-nums font-medium text-[var(--ink-soft)]">
                            @if ($hour->is_closed)
                                Closed
                            @else
                                {{ \Carbon\CarbonImmutable::parse($hour->open_time)->format('g:i A') }} &ndash; {{ \Carbon\CarbonImmutable::parse($hour->close_time)->format('g:i A') }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-3">
            <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Gear rentals</h2>
            @if ($rentals->isEmpty())
                <p class="text-sm text-[var(--ink-soft)]">No gear rentals listed.</p>
            @else
                <ul class="divide-y divide-[var(--line)] text-sm">
                    @foreach ($rentals as $item)
                        <li class="py-2 flex items-center justify-between gap-2">
                            <span class="font-medium text-[var(--ink)] truncate">{{ $item->name }}</span>
                            <span class="tabular-nums font-semibold text-[var(--court-dark)] shrink-0">
                                &#8369;{{ number_format((int) round($item->price_per_block_centavos / 100)) }} / {{ $item->block_minutes }}m
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($closures->isNotEmpty())
        <section class="rounded-2xl border border-[var(--amber)] bg-[var(--amber)]/10 p-5 space-y-2">
            <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Upcoming holiday &amp; maintenance closures</h2>
            <ul class="space-y-1 text-sm text-[var(--ink)]">
                @foreach ($closures as $closure)
                    <li class="tabular-nums">{{ $closure->date->format('D, M j, Y') }} &mdash; {{ $closure->reason ?: 'Closed' }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-4">
        @if (trim($houseRules) !== '')
            <div class="space-y-1">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">House rules</h2>
                <p class="text-sm text-[var(--ink-soft)] whitespace-pre-line break-words">{{ $houseRules }}</p>
            </div>
        @endif

        @if (trim($faqText) !== '')
            <div class="space-y-1 border-t border-[var(--line)] pt-3">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Booking FAQ</h2>
                <p class="text-sm text-[var(--ink-soft)] whitespace-pre-line break-words">{{ $faqText }}</p>
            </div>
        @endif

        <div class="space-y-1 border-t border-[var(--line)] pt-3">
            <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Cancellation &amp; payments</h2>
            <p class="text-sm text-[var(--ink-soft)]">{{ $cancellationPolicy }}</p>
            <p class="text-sm text-[var(--ink-soft)]">{{ $paymentInstructions }}</p>
        </div>
    </section>
</div>
