<div
    class="max-w-xl mx-auto space-y-5 min-w-0"
    wire:poll.15s
    x-data="{
        copiedShare: false,
        celebrateVisible: {{ $showCelebration ? 'true' : 'false' }},
        init() {
            if (this.celebrateVisible) {
                setTimeout(() => { this.celebrateVisible = false; }, 1200);
            }
        },
        async sharePass(text, url) {
            if (navigator.share) {
                try {
                    await navigator.share({ title: @js($venueName.' Booking Pass'), text: text, url: url });
                    return;
                } catch (e) {}
            }
            try {
                await navigator.clipboard.writeText(text + ' ' + url);
                this.copiedShare = true;
                setTimeout(() => this.copiedShare = false, 2000);
            } catch (e) {}
        }
    }"
>
    @if ($showCelebration)
        <div
            x-show="celebrateVisible"
            x-cloak
            class="rounded-2xl border border-[var(--court)] bg-[var(--ball)] px-4 py-3 flex items-center justify-between gap-3 animate-pikolbol-bounce"
        >
            <p class="text-sm font-extrabold text-[var(--ink)]">
                You're on the schedule! Keep this pass handy at check-in.
            </p>
            <button
                type="button"
                @click="celebrateVisible = false"
                wire:click="dismissCelebration"
                class="min-h-11 rounded-full bg-[var(--ink)] px-3.5 text-xs font-bold text-white shrink-0"
            >
                Skip
            </button>
        </div>
    @endif

    @if ($actionMessage !== '')
        <div role="status" class="rounded-2xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-bold text-[var(--court-dark)]">
            {{ $actionMessage }}
        </div>
    @endif

    @if ($actionError !== '')
        <div role="alert" class="rounded-2xl border border-[var(--clay)] bg-[var(--clay)]/10 px-4 py-3 text-sm font-bold text-[var(--ink)]">
            {{ $actionError }}
        </div>
    @endif

    {{-- Ticket Card --}}
    @php
        $badgeClasses = match ($booking->status) {
            \App\Enums\BookingStatus::Confirmed => 'bg-[var(--court)] text-white',
            \App\Enums\BookingStatus::CheckedIn => 'bg-[var(--sky)] text-[var(--ink)]',
            \App\Enums\BookingStatus::PendingPayment, \App\Enums\BookingStatus::PendingVerification => 'bg-[var(--amber)] text-[var(--ink)]',
            \App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::NoShow, \App\Enums\BookingStatus::Expired => 'bg-[var(--clay-ink)] text-white',
        };
    @endphp
    <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] overflow-hidden shadow-xs">
        <div class="bg-[var(--court)] text-white p-5 sm:p-6 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-white/80">{{ $venueName }}</span>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold {{ $badgeClasses }}">
                    {{ $booking->status->label() }}
                </span>
            </div>

            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-tight tabular-nums">
                {{ $startManila->format('D, M j') }} &bull; {{ $startManila->format('g:i A') }} &ndash; {{ $endManila->format('g:i A') }}
            </h1>

            <div class="inline-flex items-center gap-2 rounded-xl bg-[var(--court-dark)] border border-[var(--line-strong)]/30 px-3.5 py-2 text-sm text-white/90 break-words">
                <span class="inline-block h-2 w-2 rounded-full bg-[var(--ball)] shrink-0" aria-hidden="true"></span>
                <span>
                    <strong class="text-[var(--ball)] font-bold">{{ $booking->court?->name ?? 'Court assigned' }}</strong>
                    @if ($booking->court?->type)
                        ({{ ucfirst($booking->court->type->value) }})
                    @endif
                    &bull; {{ $booking->customer_name }}
                </span>
            </div>
        </div>

        {{-- Perforated Ticket Divider --}}
        <div class="relative flex items-center justify-between bg-[var(--card)]" aria-hidden="true">
            <span class="w-3.5 h-7 rounded-r-full bg-[var(--mist)] border-y border-r border-[var(--line)] -ml-px"></span>
            <div class="flex-1 border-t-2 border-dashed border-[var(--line)] mx-2"></div>
            <span class="w-3.5 h-7 rounded-l-full bg-[var(--mist)] border-y border-l border-[var(--line)] -mr-px"></span>
        </div>

        {{-- QR & Reference --}}
        <div class="p-5 sm:p-6 flex flex-col items-center text-center gap-3 border-b border-[var(--line)]">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-3">
                {!! $qrSvg !!}
            </div>
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)] tabular-nums">
                Pass Ref: <span class="font-mono font-bold text-[var(--ink)]">{{ strtoupper(substr($booking->public_token, -8)) }}</span>
            </p>
            @if ($canPayNow)
                <a
                    href="{{ route('customer.pay', ['token' => $booking->public_token]) }}"
                    class="min-h-12 w-full sm:w-auto inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-6 text-base font-extrabold text-[var(--ink)] shadow-xs"
                >
                    Complete payment now
                </a>
            @endif
        </div>

        {{-- Breakdown & Policy --}}
        <div class="p-5 sm:p-6 space-y-3 text-sm">
            <div class="flex justify-between">
                <span class="text-[var(--ink-soft)]">Court ({{ $durationMinutes }} min)</span>
                <span class="font-semibold tabular-nums">&#8369;{{ number_format((int) round($courtTotal / 100)) }}</span>
            </div>
            @foreach ($booking->rentals as $rental)
                <div class="flex justify-between gap-2">
                    <span class="text-[var(--ink-soft)]">
                        {{ $rental->rentalItem?->name ?? 'Gear' }} &times; {{ $rental->qty }}
                        @if ($rental->added_at !== null)
                            <span class="ml-1 rounded-full bg-[var(--amber-tint)] px-2 py-0.5 text-[10px] font-bold text-[var(--amber-ink)]">Add-on</span>
                        @endif
                    </span>
                    <span class="font-semibold tabular-nums">&#8369;{{ number_format((int) round($rental->price_centavos / 100)) }}</span>
                </div>
            @endforeach
            <div class="flex justify-between border-t border-[var(--line)] pt-2.5 text-base font-extrabold text-[var(--ink)]">
                <span>Total ({{ $balanceDueCentavos <= 0 && $booking->total_centavos > 0 ? 'Paid' : 'Balance '.number_format((int) round($balanceDueCentavos / 100)).' PHP' }})</span>
                <span class="tabular-nums">&#8369;{{ number_format((int) round($booking->total_centavos / 100)) }}</span>
            </div>
            <p class="text-xs text-[var(--ink-soft)] pt-1">{{ $cancelPolicyText }}</p>
        </div>

        {{-- Primary Utility Actions --}}
        <div class="px-5 pb-5 sm:px-6 sm:pb-6 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <a
                href="{{ route('customer.ics', ['token' => $booking->public_token]) }}"
                class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)]"
            >
                Add to calendar
            </a>
            <a
                href="{{ $directionsUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)]"
            >
                Get directions
            </a>
            <button
                type="button"
                @click="sharePass(@js($shareText), @js($passUrl))"
                class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)]"
            >
                <span x-show="!copiedShare">Share</span>
                <span x-show="copiedShare" x-cloak class="text-[var(--court)]">Link copied!</span>
            </button>
        </div>
    </article>

    {{-- Add Gear, Move & Cancel Controls --}}
    @if ($canAddGear && $availableGearItems !== [])
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[var(--ink)]">Need paddles or balls?</h2>
                    <p class="text-xs text-[var(--ink-soft)]">Add gear until your court ends; priced for remaining time.</p>
                </div>
                <button
                    type="button"
                    wire:click="toggleAddGearPanel"
                    class="min-h-11 rounded-full border border-[var(--court)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--court)] hover:bg-[var(--mist)]"
                >
                    {{ $showAddGearPanel ? 'Close' : 'Add gear' }}
                </button>
            </div>

            @if ($showAddGearPanel)
                <form wire:submit="addLateGear" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-[var(--line)]">
                    <select wire:model="addGearItemId" aria-label="Select gear item" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                        @foreach ($availableGearItems as $gItem)
                            <option value="{{ $gItem['id'] }}">
                                {{ $gItem['name'] }} (₱{{ number_format((int) round($gItem['unit_price_centavos'] / 100)) }} &bull; {{ $gItem['available'] }} left)
                            </option>
                        @endforeach
                    </select>
                    <input type="number" min="1" max="20" wire:model="addGearQty" aria-label="Quantity" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    <button type="submit" class="min-h-11 rounded-full bg-[var(--ball)] px-5 text-sm font-extrabold text-[var(--on-ball)]">
                        Confirm add-on
                    </button>
                </form>
            @endif
        </section>
    @endif

    @if ($booking->status->holdsSlots())
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-4">
            <div class="flex flex-col sm:flex-row gap-2.5">
                <button
                    type="button"
                    wire:click="openMovePanel"
                    @disabled(! $canModify)
                    class="min-h-12 flex-1 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-bold text-[var(--ink)] disabled:opacity-45 sm:hover:border-[var(--court)]"
                >
                    Move booking
                </button>
                <button
                    type="button"
                    wire:click="openCancelPanel"
                    @disabled(! $canModify)
                    class="min-h-12 flex-1 rounded-full border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-4 text-sm font-bold text-[var(--clay-ink)] disabled:opacity-45"
                >
                    Cancel booking
                </button>
            </div>

            @if (! $canModify)
                <p class="text-xs text-[var(--ink-soft)]">
                    Self-service move/cancel closed at {{ $cutoffManila->format('M j, g:i A') }} ({{ $cancelCutoffHours }}h before start). Contact the venue desk for help.
                </p>
            @endif

            @if ($showMovePanel && $canModify)
                <div class="border-t border-[var(--line)] pt-4 space-y-3">
                    <label for="moveDateInput" class="block text-sm font-semibold text-[var(--ink)]">Choose a new date &amp; time</label>
                    <input
                        id="moveDateInput"
                        type="date"
                        wire:model.live="moveDate"
                        class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]"
                    >
                    @if ($moveOptions === [])
                        <p class="text-sm text-[var(--ink-soft)]">No openings left on {{ $moveDate }}.</p>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach ($moveOptions as $opt)
                                <button
                                    type="button"
                                    wire:click="$set('moveStartAt', '{{ $opt['start_at'] }}')"
                                    class="min-h-12 rounded-full px-3 text-sm font-semibold border tabular-nums {{ $moveStartAt === $opt['start_at'] ? 'border-[var(--court)] bg-[var(--ball)] text-[var(--ink)]' : 'border-[var(--line)] bg-[var(--paper)] text-[var(--ink)]' }}"
                                >
                                    {{ $opt['label'] }}
                                </button>
                            @endforeach
                        </div>
                        <button
                            type="button"
                            wire:click="confirmMove"
                            class="min-h-12 w-full rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white"
                        >
                            Confirm new time
                        </button>
                    @endif
                </div>
            @endif

            @if ($showCancelPanel && $canModify)
                <div class="border-t border-[var(--line)] pt-4 space-y-3">
                    <label for="cancelReason" class="block text-sm font-semibold text-[var(--ink)]">Reason for cancelling (optional)</label>
                    <input
                        id="cancelReason"
                        type="text"
                        wire:model="cancelReason"
                        placeholder="Plans changed"
                        class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]"
                    >
                    <button
                        type="button"
                        wire:click="confirmCancel"
                        class="min-h-12 w-full rounded-full bg-[var(--clay-ink)] px-5 text-sm font-bold text-white"
                    >
                        Yes, cancel booking
                    </button>
                </div>
            @endif
        </section>
    @endif
</div>
