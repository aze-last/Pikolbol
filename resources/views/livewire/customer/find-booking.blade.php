<div class="max-w-2xl mx-auto space-y-6 min-w-0">
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-tight text-[var(--ink)]">
                Find my booking
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">
                Enter the mobile number and pass reference shown on your booking confirmation.
            </p>
        </div>

        @if ($lookupError !== '')
            <div role="alert" class="rounded-xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3 text-sm font-medium text-[var(--ink)]">
                {{ $lookupError }}
            </div>
        @endif

        <form wire:submit="lookup" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="lookupPhone" class="block text-sm font-semibold text-[var(--ink)]">Mobile number</label>
                <input
                    id="lookupPhone"
                    type="tel"
                    inputmode="tel"
                    wire:model="phone"
                    placeholder="09171234567"
                    class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                >
                @error('phone')
                    <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="lookupRef" class="block text-sm font-semibold text-[var(--ink)]">Pass reference (last 8 chars)</label>
                <input
                    id="lookupRef"
                    type="text"
                    wire:model="reference"
                    autocapitalize="characters"
                    placeholder="e.g., A1B2C3D4"
                    class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 font-mono text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                >
                @error('reference')
                    <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <button
                    type="submit"
                    class="min-h-12 w-full sm:w-auto rounded-full bg-[var(--court)] px-6 text-base font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150 ease-[var(--ease-out)]"
                >
                    Look up booking
                </button>
            </div>
        </form>
    </section>

    @if ($searched && $upcoming->isEmpty() && $past->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-6 text-center space-y-2">
            <p class="text-base font-bold text-[var(--ink)]">No bookings matched that number and pass code</p>
            <p class="text-sm text-[var(--ink-soft)]">Double check your 8-character pass reference or book a new slot.</p>
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-5 text-sm font-bold text-[var(--ink)]">
                Book a court
            </a>
        </div>
    @endif

    @foreach (['Upcoming' => $upcoming, 'Past & Closed' => $past] as $heading => $items)
        @if ($items->isNotEmpty())
            <section class="space-y-3">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">{{ $heading }}</h2>
                <div class="space-y-3">
                    @foreach ($items as $booking)
                        @php
                            $startManila = $booking->start_at->toImmutable()->setTimezone('Asia/Manila');
                            $endManila = $booking->end_at->toImmutable()->setTimezone('Asia/Manila');
                            $duration = max(30, (int) $booking->start_at->diffInMinutes($booking->end_at));
                        @endphp
                        <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 min-w-0">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-[var(--mist)] border border-[var(--line)] px-2.5 py-0.5 text-xs font-bold text-[var(--ink)]">
                                        {{ $booking->status->label() }}
                                    </span>
                                    <span class="text-xs font-mono text-[var(--ink-soft)]">
                                        #{{ strtoupper(substr($booking->public_token, -8)) }}
                                    </span>
                                </div>
                                <p class="text-base font-bold text-[var(--ink)] tabular-nums">
                                    {{ $startManila->format('D, M j \a\t g:i A') }} &ndash; {{ $endManila->format('g:i A') }}
                                </p>
                                <p class="text-sm text-[var(--ink-soft)] break-words">
                                    {{ $booking->customer_name }} &bull; {{ $booking->court?->name ?? 'Assigned court' }} &bull; <span class="tabular-nums">&#8369;{{ number_format((int) round($booking->total_centavos / 100)) }}</span>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2 shrink-0">
                                <a
                                    href="{{ route('customer.pass', ['token' => $booking->public_token]) }}"
                                    class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-4 text-sm font-bold text-white"
                                >
                                    Open pass
                                </a>
                                <a
                                    href="{{ route('customer.book', ['duration' => $duration, 'preference' => $booking->court?->type?->value ?? 'any']) }}"
                                    class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-4 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)]"
                                >
                                    Rebook
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
