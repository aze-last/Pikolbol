<div
    class="min-w-0"
    wire:poll.15s
>
    <div
        class="contents space-y-4 min-w-0"
        x-data
        @pikolbol:calendar-action.window="
            if ($event.detail.action === 'prev-day') $wire.previousDay();
            else if ($event.detail.action === 'next-day') $wire.nextDay();
            else if ($event.detail.action === 'today') $wire.goToToday();
            else if ($event.detail.action === 'new-booking') $wire.openWalkIn();
        "
        x-effect="document.body.style.overflow = @json($showWalkInModal || $selectedBooking !== null) ? 'hidden' : ''"
        @keydown.escape.window="if (@json($showWalkInModal)) $wire.closeWalkIn(); else if (@json($selectedBooking !== null)) $wire.closeDrawer();"
    >
    @if (session('status'))
        <div role="status" aria-live="polite" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    @php
        $selectedDayObj = \Carbon\CarbonImmutable::parse($date, 'Asia/Manila');
        $statusStyles = [
            'pending_payment' => 'bg-[var(--amber-tint)] text-[var(--amber-ink)] border-[var(--amber)]/45',
            'pending_verification' => 'bg-[var(--amber-tint)] text-[var(--amber-ink)] border-[var(--amber)]/55',
            'pending' => 'bg-[var(--amber-tint)] text-[var(--amber-ink)] border-[var(--amber)]/40',
            'confirmed' => 'bg-[var(--ball)] text-[var(--ink)] border-[var(--court)]',
            'checked_in' => 'bg-[var(--sky-tint)] text-[var(--sky-ink)] border-[var(--sky)]/35',
            'completed' => 'bg-[var(--ball-tint)] text-[var(--ink)] border-[var(--line-strong)]',
            'cancelled' => 'bg-[var(--clay-tint)] text-[var(--clay-ink)] border-[var(--clay)]/30',
            'no_show' => 'bg-[var(--clay-tint)] text-[var(--clay-ink)] border-[var(--clay)]/25',
            'expired' => 'bg-[var(--mist)] text-[var(--ink-soft)] border-[var(--line)]',
        ];
    @endphp

    {{-- Calendar Header & Filters --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)] sm:text-2xl">
                    Court Calendar
                </h1>
                <p class="text-xs sm:text-sm text-[var(--ink-soft)] tabular-nums">
                    {{ $selectedDayObj->format('l, M j, Y') }} &middot; {{ $bookings->count() }} booking(s)
                </p>
            </div>
            <button type="button" wire:click="openWalkIn" class="min-h-11 rounded-full bg-[var(--court)] px-4 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150 shrink-0">
                New Walk-In
            </button>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="grid grid-cols-3 gap-1.5 sm:flex sm:items-center">
                <button type="button" wire:click="previousDay" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-95 transition-[transform,border-color] duration-150">
                    Prev
                </button>
                <button type="button" wire:click="goToToday" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-95 transition-[transform,border-color] duration-150">
                    Today
                </button>
                <button type="button" wire:click="nextDay" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-95 transition-[transform,border-color] duration-150">
                    Next
                </button>
                <input
                    type="date"
                    wire:model.live="date"
                    class="col-span-3 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none sm:w-auto"
                    aria-label="Selected date"
                >
            </div>

            <div class="flex flex-col gap-2 sm:ml-auto sm:flex-row sm:items-center">
                <select
                    wire:model.live="statusFilter"
                    class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    aria-label="Filter by status"
                >
                    <option value="all">All statuses</option>
                    <option value="pending_payment">Pending Payment</option>
                    <option value="pending_verification">Pending Verification</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="checked_in">Checked In</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="no_show">No-Show</option>
                </select>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    class="min-h-11 w-full min-w-0 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none sm:w-56"
                    placeholder="Filter customer, phone, token..."
                    aria-label="Search bookings"
                >
            </div>
        </div>
    </div>

    {{-- Desktop court grid with multi-slot rowspan --}}
    @php
        $coveredSlots = [];
        $slotCount = count($timeSlots);
    @endphp
    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <div class="max-h-[72dvh] overflow-auto overscroll-contain">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="sticky top-0 z-10 bg-[var(--paper)]">
                    <tr>
                        <th class="sticky left-0 z-20 min-w-24 border-b border-r border-[var(--line)] bg-[var(--paper)] px-3 py-3 text-xs font-bold uppercase tracking-wide text-[var(--ink-soft)]">
                            Time
                        </th>
                        @foreach ($courts as $court)
                            <th class="min-w-44 border-b border-[var(--line)] px-3 py-3 text-xs font-bold uppercase tracking-wide text-[var(--ink-soft)]">
                                <span class="text-[var(--ink)]">{{ $court->name }}</span>
                                <span class="ml-1 font-medium text-[var(--ink-soft)]">({{ ucfirst($court->type->value) }})</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($timeSlots as $slotIndex => $slot)
                        @php
                            $slotStart = \Carbon\CarbonImmutable::parse($date.' '.$slot, 'Asia/Manila');
                        @endphp
                        <tr class="align-top">
                            <th class="sticky left-0 z-10 border-b border-r border-[var(--line)] bg-[var(--card)] px-3 py-3 text-xs font-semibold tabular-nums text-[var(--ink-soft)] whitespace-nowrap">
                                {{ $slotStart->format('g:i A') }}
                            </th>
                            @foreach ($courts as $court)
                                @if (! empty($coveredSlots[$court->id][$slot]))
                                    @continue
                                @endif
                                @php
                                    $slotStartUtc = $slotStart->utc();
                                    $slotEndUtc = $slotStart->addMinutes($slotMinutes)->utc();

                                    $cellBooking = $bookings->first(function ($b) use ($court, $slotStart, $slotStartUtc, $slotEndUtc) {
                                        if ($b->court_id !== $court->id) {
                                            return false;
                                        }
                                        if ($b->start_at->setTimezone('Asia/Manila')->format('H:i') === $slotStart->format('H:i')) {
                                            return true;
                                        }
                                        return $b->status->holdsSlots()
                                            && $b->start_at->lt($slotEndUtc)
                                            && $b->end_at->gt($slotStartUtc);
                                    });

                                    $rowSpan = 1;
                                    if ($cellBooking && $cellBooking->status->holdsSlots()) {
                                        $remainingSlots = max(1, $slotCount - $slotIndex);
                                        $durationSlots = max(1, (int) ceil($slotStartUtc->diffInMinutes($cellBooking->end_at) / max(1, $slotMinutes)));
                                        $rowSpan = min($remainingSlots, $durationSlots);
                                        for ($i = 1; $i < $rowSpan; $i++) {
                                            if (isset($timeSlots[$slotIndex + $i])) {
                                                $coveredSlots[$court->id][$timeSlots[$slotIndex + $i]] = true;
                                            }
                                        }
                                    }
                                @endphp
                                <td @if ($rowSpan > 1) rowspan="{{ $rowSpan }}" @endif class="border-b border-r last:border-r-0 border-[var(--line)] p-1.5 align-stretch">
                                    @if ($cellBooking)
                                        @php
                                            $style = $statusStyles[$cellBooking->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                                            $durationMins = max($slotMinutes, (int) $cellBooking->start_at->diffInMinutes($cellBooking->end_at));
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="selectBooking({{ $cellBooking->id }})"
                                            class="min-h-11 h-full w-full rounded-xl border {{ $style }} p-2.5 text-left flex flex-col justify-between gap-1 transition-[transform,filter] duration-150 sm:hover:brightness-95 active:scale-[0.99]"
                                        >
                                            <div class="min-w-0">
                                                <div class="truncate text-sm font-bold text-[var(--ink)]">{{ $cellBooking->customer_name }}</div>
                                                <div class="mt-0.5 text-xs tabular-nums text-[var(--ink-soft)]">
                                                    {{ $cellBooking->start_at->setTimezone('Asia/Manila')->format('g:i A') }}–{{ $cellBooking->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                                                </div>
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $style }}">
                                                    {{ $cellBooking->status->label() }}
                                                </span>
                                                <span class="rounded-full bg-white/70 px-2 py-0.5 text-[10px] font-semibold tabular-nums text-[var(--ink-soft)]">
                                                    {{ $durationMins }}m
                                                </span>
                                            </div>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="openWalkIn({{ $court->id }}, '{{ $slot }}')"
                                            class="min-h-11 w-full rounded-xl border border-transparent text-center text-sm font-semibold text-[var(--ink-soft)]/50 transition-colors duration-150 sm:hover:border-dashed sm:hover:border-[var(--court)] sm:hover:bg-[var(--paper)] sm:hover:text-[var(--court)]"
                                            aria-label="Book {{ $court->name }} at {{ $slotStart->format('g:i A') }}"
                                        >
                                            +
                                        </button>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $courts->count() + 1 }}" class="px-4 py-8 text-center text-sm text-[var(--ink-soft)]">
                                No operating hours configured for this day.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Court Selector + Agenda + Quick Book --}}
    <div class="space-y-3 md:hidden">
        <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
            @foreach ($courts as $court)
                <button
                    type="button"
                    wire:click="$set('mobileCourtId', {{ $court->id }})"
                    class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-semibold transition-colors duration-150 {{ (int) $mobileCourtId === $court->id ? 'border-[var(--court)] bg-[var(--court)] text-white shadow-xs' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)]' }}"
                >
                    {{ $court->name }}
                </button>
            @endforeach
        </div>

        @php
            $mobileCourt = $courts->firstWhere('id', (int) $mobileCourtId) ?? $courts->first();
            $mobileBookings = $mobileCourt
                ? $bookings->where('court_id', $mobileCourt->id)->sortBy('start_at')->values()
                : collect();
            $occupiedMobileSlots = [];
            foreach ($mobileBookings as $mb) {
                if (! $mb->status->holdsSlots()) {
                    continue;
                }
                $cursor = $mb->start_at->toImmutable()->setTimezone('Asia/Manila');
                $endManila = $mb->end_at->toImmutable()->setTimezone('Asia/Manila');
                while ($cursor->lt($endManila)) {
                    $occupiedMobileSlots[$cursor->format('H:i')] = true;
                    $cursor = $cursor->addMinutes(max(15, $slotMinutes));
                }
            }
        @endphp

        <div class="space-y-2">
            @forelse ($mobileBookings as $b)
                @php
                    $style = $statusStyles[$b->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                @endphp
                <button
                    type="button"
                    wire:click="selectBooking({{ $b->id }})"
                    class="min-h-11 w-full rounded-2xl border {{ $style }} p-3.5 text-left active:scale-[0.99] transition-transform duration-150"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate text-base font-bold text-[var(--ink)]">{{ $b->customer_name }}</div>
                            <div class="mt-0.5 text-sm tabular-nums text-[var(--ink-soft)]">
                                {{ $b->start_at->setTimezone('Asia/Manila')->format('g:i A') }}–{{ $b->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $style }}">
                            {{ $b->status->label() }}
                        </span>
                    </div>
                </button>
            @empty
                <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] px-4 py-6 text-center space-y-2">
                    <p class="text-sm font-semibold text-[var(--ink)]">No bookings for this court</p>
                    @if ($mobileCourt)
                        <button type="button" wire:click="openWalkIn({{ $mobileCourt->id }})" class="min-h-11 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-4 text-xs font-bold text-white">
                            Add walk-in booking
                        </button>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($mobileCourt)
            <div class="space-y-2 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3.5">
                <h2 class="text-xs font-bold uppercase tracking-wide text-[var(--ink-soft)]">Quick book open slots</h2>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($timeSlots as $slot)
                        @if (! isset($occupiedMobileSlots[$slot]))
                            <button
                                type="button"
                                wire:click="openWalkIn({{ $mobileCourt->id }}, '{{ $slot }}')"
                                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] text-xs font-semibold tabular-nums text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-95 transition-transform duration-150"
                            >
                                {{ \Carbon\CarbonImmutable::parse($date.' '.$slot, 'Asia/Manila')->format('g:i A') }}
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Walk-In Slide-Over Modal --}}
    @if ($showWalkInModal)
        <div
            class="fixed inset-0 z-50 flex justify-end motion-safe-fade"
            role="dialog"
            aria-modal="true"
            aria-label="New walk-in booking"
            x-data="{
                dragX: 0, dragging: false, startX: 0, startY: 0, locked: false, samples: [],
                rubberband(o, d = 120, c = 0.55) { return (o * d * c) / (d + c * Math.abs(o)); },
                onDown(e) {
                    if (e.target.closest('button, a, input, textarea, select')) return;
                    this.dragging = true; this.locked = false; this.startX = e.clientX; this.startY = e.clientY;
                    this.samples = [{ x: e.clientX, t: performance.now() }];
                },
                onMove(e) {
                    if (!this.dragging) return;
                    const dx = e.clientX - this.startX; const dy = e.clientY - this.startY;
                    if (!this.locked) {
                        if (Math.abs(dx) < 10 && Math.abs(dy) < 10) return;
                        if (Math.abs(dy) > Math.abs(dx)) { this.dragging = false; return; }
                        this.locked = true; e.currentTarget.setPointerCapture(e.pointerId);
                    }
                    this.dragX = dx >= 0 ? dx : -this.rubberband(-dx);
                    this.samples.push({ x: e.clientX, t: performance.now() });
                    if (this.samples.length > 5) this.samples.shift();
                },
                onUp() {
                    if (!this.dragging) return; this.dragging = false;
                    if (!this.locked) return;
                    let velX = 0;
                    if (this.samples.length >= 2) {
                        const a = this.samples[0], b = this.samples[this.samples.length - 1];
                        const dt = b.t - a.t; if (dt > 0) velX = ((b.x - a.x) / dt) * 1000;
                    }
                    if (this.dragX > 110 || velX > 550) $wire.closeWalkIn(); else this.dragX = 0;
                }
            }"
            x-init="$nextTick(() => $refs.walkInPanel?.focus())"
        >
            <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" wire:click="closeWalkIn" aria-hidden="true"></div>
            <div
                x-ref="walkInPanel"
                tabindex="-1"
                @pointerdown="onDown($event)"
                @pointermove="onMove($event)"
                @pointerup="onUp()"
                @pointercancel="onUp()"
                :style="dragging && locked ? `transform: translate3d(${dragX}px, 0, 0); transition: none;` : `transform: translate3d(${dragX}px, 0, 0); transition: transform 280ms var(--ease-drawer);`"
                class="relative flex h-[100dvh] w-full max-w-md flex-col overflow-y-auto overscroll-contain bg-[var(--card)] pb-[env(safe-area-inset-bottom)] shadow-xl focus:outline-none motion-safe-fade"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">New Walk-In</h2>
                    <button type="button" wire:click="closeWalkIn" class="min-h-11 min-w-11 rounded-xl text-lg text-[var(--ink)] active:scale-95 transition-transform duration-150 sm:hover:bg-[var(--paper)]" aria-label="Close">
                        &times;
                    </button>
                </div>

                <form wire:submit="createWalkIn" class="flex flex-1 flex-col gap-3 p-4">
                    @if ($walkInError)
                        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-3 py-2 text-sm font-medium text-[var(--clay-ink)]">
                            {{ $walkInError }}
                        </div>
                    @endif

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Court
                        <select wire:model="walkInCourtId" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            @foreach ($courts as $court)
                                <option value="{{ $court->id }}">{{ $court->name }}</option>
                            @endforeach
                        </select>
                        @error('walkInCourtId') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Start time
                        <input type="time" wire:model="walkInStartTime" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('walkInStartTime') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Duration
                        <select wire:model="walkInDuration" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            <option value="60">60 minutes</option>
                            <option value="90">90 minutes</option>
                            <option value="120">120 minutes</option>
                        </select>
                        @error('walkInDuration') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Customer name
                        <input type="text" wire:model="walkInName" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('walkInName') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Phone
                        <input type="tel" wire:model="walkInPhone" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('walkInPhone') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Notes
                        <textarea wire:model="walkInNotes" rows="3" class="rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"></textarea>
                        @error('walkInNotes') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <div class="mt-auto flex gap-2 pt-2">
                        <button type="button" wire:click="closeWalkIn" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)] active:scale-[0.97] transition-[transform,background-color] duration-150">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="createWalkIn" class="min-h-11 flex-1 rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] disabled:opacity-60 transition-[transform,background-color,opacity] duration-150">
                            <span wire:loading.remove wire:target="createWalkIn">Create Booking</span>
                            <span wire:loading wire:target="createWalkIn">Saving…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Booking Detail Modal (Centered on Desktop, Draggable Bottom Sheet on Mobile) --}}
    @if ($selectedBooking)
        @php
            $selectedStyle = $statusStyles[$selectedBooking->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
            $balanceCentavos = max(0, $selectedBooking->total_centavos - $selectedBooking->paid_centavos);
        @endphp
        <div
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 motion-safe-fade"
            role="dialog"
            aria-modal="true"
            aria-label="Booking details"
            x-data="{
                tab: 'overview',
                dragY: 0, dragging: false, startY: 0, samples: [],
                rubberband(o, d = 120, c = 0.55) { return (o * d * c) / (d + c * Math.abs(o)); },
                onDown(e) {
                    if (e.target.closest('button, a, input, textarea, select')) return;
                    this.dragging = true; this.startY = e.clientY - this.dragY;
                    this.samples = [{ y: e.clientY, t: performance.now() }];
                    e.currentTarget.setPointerCapture(e.pointerId);
                },
                onMove(e) {
                    if (!this.dragging) return;
                    const raw = e.clientY - this.startY;
                    this.dragY = raw >= 0 ? raw : -this.rubberband(-raw);
                    this.samples.push({ y: e.clientY, t: performance.now() });
                    if (this.samples.length > 5) this.samples.shift();
                },
                onUp() {
                    if (!this.dragging) return; this.dragging = false;
                    let velY = 0;
                    if (this.samples.length >= 2) {
                        const a = this.samples[0], b = this.samples[this.samples.length - 1];
                        const dt = b.t - a.t; if (dt > 0) velY = ((b.y - a.y) / dt) * 1000;
                    }
                    if (this.dragY > 110 || velY > 550) $wire.closeDrawer(); else this.dragY = 0;
                }
            }"
            x-init="$nextTick(() => $refs.detailPanel?.focus())"
        >
            <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" wire:click="closeDrawer" aria-hidden="true"></div>

            <div
                x-ref="detailPanel"
                tabindex="-1"
                :style="dragging
                    ? `transform: translate3d(0, ${dragY}px, 0); transition: none;`
                    : `transform: translate3d(0, ${dragY}px, 0); transition: transform 320ms var(--ease-drawer);`"
                class="relative flex w-full sm:max-w-2xl max-h-[100dvh] sm:max-h-[88dvh] flex-col overflow-hidden rounded-t-3xl sm:rounded-3xl border border-[var(--line)] bg-[var(--card)] shadow-2xl focus:outline-none motion-safe-fade"
                style="padding-bottom: env(safe-area-inset-bottom);"
            >
                {{-- Drag Handle & Header --}}
                <div
                    class="touch-none select-none border-b border-[var(--line)] px-5 pt-3 pb-3.5 cursor-grab active:cursor-grabbing sm:cursor-default"
                    @pointerdown="onDown($event)"
                    @pointermove="onMove($event)"
                    @pointerup="onUp()"
                    @pointercancel="onUp()"
                >
                    <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-[var(--line-strong)] sm:hidden" aria-hidden="true"></div>

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)] truncate">
                                    {{ $selectedBooking->customer_name }}
                                </h2>
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $selectedStyle }}">
                                    {{ str_replace('_', ' ', $selectedBooking->status->value) }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs sm:text-sm text-[var(--ink-soft)] tabular-nums">
                                {{ $selectedBooking->customer_phone }} &bull; Token <span class="font-mono font-semibold text-[var(--court)]">{{ $selectedBooking->public_token }}</span>
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeDrawer"
                            class="min-h-11 min-w-11 rounded-full border border-[var(--line)] bg-[var(--paper)] text-lg font-bold text-[var(--ink)] flex items-center justify-center shrink-0 active:scale-95 transition-[transform,border-color] duration-150 sm:hover:border-[var(--court)]"
                            aria-label="Close"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                {{-- Scrollable Body --}}
                <div class="flex-1 overflow-y-auto overscroll-contain p-5 space-y-4">
                    @if ($drawerError)
                        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-3.5 py-2.5 text-sm font-medium text-[var(--clay-ink)]">
                            {{ $drawerError }}
                        </div>
                    @endif

                    {{-- At-a-Glance Summary Card --}}
                    <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[var(--ink)]">{{ $selectedBooking->court?->name }}</p>
                            <p class="text-xs sm:text-sm text-[var(--ink-soft)] tabular-nums">
                                {{ $selectedBooking->start_at->setTimezone('Asia/Manila')->format('D, M j, g:i A') }} &ndash; {{ $selectedBooking->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                            </p>
                        </div>
                        <div class="grid grid-cols-3 gap-3 text-left sm:text-right shrink-0 border-t sm:border-t-0 pt-2 sm:pt-0 border-[var(--line)]">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink-soft)]">Total</p>
                                <p class="text-sm font-bold text-[var(--ink)] tabular-nums">&#8369;{{ number_format($selectedBooking->total_centavos / 100, 0) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink-soft)]">Paid</p>
                                <p class="text-sm font-bold text-[var(--court)] tabular-nums">&#8369;{{ number_format($selectedBooking->paid_centavos / 100, 0) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ink-soft)]">Balance</p>
                                <p class="text-sm font-extrabold tabular-nums {{ $balanceCentavos > 0 ? 'text-[var(--clay-ink)]' : 'text-[var(--court)]' }}">
                                    &#8369;{{ number_format($balanceCentavos / 100, 0) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Primary Quick Actions --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <button type="button" wire:click="checkInSelected" wire:loading.attr="disabled" wire:target="checkInSelected"
                            class="min-h-11 rounded-xl bg-[var(--court)] px-4 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] disabled:opacity-60 transition-[transform,background-color,opacity] duration-150">
                            <span wire:loading.remove wire:target="checkInSelected">Check In</span>
                            <span wire:loading wire:target="checkInSelected">Checking in…</span>
                        </button>
                        <button type="button" wire:click="extendSelected(30)"
                            class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--card)] px-4 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-[0.97] transition-[transform,border-color] duration-150">
                            Extend +30m
                        </button>
                        <button type="button" wire:click="markNoShowSelected"
                            class="min-h-11 rounded-xl border border-[var(--clay)]/40 bg-[var(--card)] px-4 text-sm font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10 active:scale-[0.97] transition-[transform,background-color] duration-150">
                            Mark No-Show
                        </button>
                    </div>

                    {{-- Segmented Control Tabs --}}
                    <div class="flex gap-1.5 overflow-x-auto no-scrollbar rounded-2xl bg-[var(--mist)] p-1 border border-[var(--line)]" role="tablist" aria-label="Booking sections">
                        <button type="button" role="tab" @click="tab = 'overview'" :aria-selected="(tab === 'overview').toString()"
                            :class="tab === 'overview' ? 'bg-[var(--card)] text-[var(--ink)] shadow-xs' : 'text-[var(--ink-soft)]'"
                            class="min-h-11 shrink-0 flex-1 rounded-xl px-3 text-xs font-bold transition-colors duration-150">
                            Overview
                        </button>
                        <button type="button" role="tab" @click="tab = 'payment'" :aria-selected="(tab === 'payment').toString()"
                            :class="tab === 'payment' ? 'bg-[var(--card)] text-[var(--ink)] shadow-xs' : 'text-[var(--ink-soft)]'"
                            class="min-h-11 shrink-0 flex-1 rounded-xl px-3 text-xs font-bold transition-colors duration-150">
                            Payment ({{ $selectedBooking->payments->count() }})
                        </button>
                        <button type="button" role="tab" @click="tab = 'rentals'" :aria-selected="(tab === 'rentals').toString()"
                            :class="tab === 'rentals' ? 'bg-[var(--card)] text-[var(--ink)] shadow-xs' : 'text-[var(--ink-soft)]'"
                            class="min-h-11 shrink-0 flex-1 rounded-xl px-3 text-xs font-bold transition-colors duration-150">
                            Rentals ({{ $selectedBooking->rentals->count() }})
                        </button>
                        <button type="button" role="tab" @click="tab = 'manage'" :aria-selected="(tab === 'manage').toString()"
                            :class="tab === 'manage' ? 'bg-[var(--card)] text-[var(--ink)] shadow-xs' : 'text-[var(--ink-soft)]'"
                            class="min-h-11 shrink-0 flex-1 rounded-xl px-3 text-xs font-bold transition-colors duration-150">
                            Move / Cancel
                        </button>
                        <button type="button" role="tab" @click="tab = 'history'" :aria-selected="(tab === 'history').toString()"
                            :class="tab === 'history' ? 'bg-[var(--card)] text-[var(--ink)] shadow-xs' : 'text-[var(--ink-soft)]'"
                            class="min-h-11 shrink-0 flex-1 rounded-xl px-3 text-xs font-bold transition-colors duration-150">
                            History
                        </button>
                    </div>

                    {{-- TAB 1: Overview --}}
                    <div x-show="tab === 'overview'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--ink-soft)]">Payments</h3>
                                    <button type="button" @click="tab = 'payment'" class="text-xs font-bold text-[var(--court)]">+ Record</button>
                                </div>
                                @forelse ($selectedBooking->payments as $paymentItem)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-[var(--ink)] tabular-nums">{{ $paymentItem->method->label() }} &bull; &#8369;{{ number_format($paymentItem->amount_centavos / 100, 2) }}</p>
                                            <p class="truncate text-[var(--ink-soft)]">{{ $paymentItem->status->label() }}@if ($paymentItem->reference_no) &bull; {{ $paymentItem->reference_no }}@endif</p>
                                        </div>
                                        @if ($paymentItem->proof_path)
                                            <a href="{{ route('payments.proof', $paymentItem) }}" target="_blank" rel="noopener" class="min-h-11 inline-flex shrink-0 items-center rounded-lg px-2 font-semibold text-[var(--court)]">Proof</a>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-[var(--ink-soft)]">No payments recorded yet.</p>
                                @endforelse
                            </div>

                            <div class="rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--ink-soft)]">Rentals</h3>
                                    <button type="button" @click="tab = 'rentals'" class="text-xs font-bold text-[var(--court)]">+ Add</button>
                                </div>
                                @forelse ($selectedBooking->rentals as $rentalItem)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-[var(--ink)]">
                                                {{ $rentalItem->rentalItem?->name }} &times; {{ $rentalItem->qty }}
                                                @if ($rentalItem->added_at !== null && $rentalItem->status->value === 'reserved')
                                                    <span class="ml-1 rounded-full bg-[var(--amber-tint)] px-1.5 py-0.5 text-[10px] font-bold text-[var(--amber-ink)]">Add-on</span>
                                                @endif
                                                <span class="ml-1 rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ ($rentalItem->payment_id !== null || $selectedBooking->balanceDueCentavos() <= 0) ? 'bg-[var(--ball-tint)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                                                    {{ ($rentalItem->payment_id !== null || $selectedBooking->balanceDueCentavos() <= 0) ? 'Paid' : 'Unpaid' }}
                                                </span>
                                            </p>
                                            <p class="text-[var(--ink-soft)] tabular-nums">{{ $rentalItem->status->label() }} &bull; &#8369;{{ number_format($rentalItem->price_centavos / 100, 2) }}</p>
                                        </div>
                                        <div class="flex shrink-0 gap-1">
                                            @if ($rentalItem->status->value === 'reserved')
                                                <button type="button" wire:click="issueBookingRental({{ $rentalItem->id }})" class="min-h-11 rounded-lg bg-[var(--court)] px-3 font-semibold text-white active:scale-95">Hand over</button>
                                            @elseif (in_array($rentalItem->status->value, ['out', 'late'], true))
                                                <button type="button" wire:click="returnBookingRental({{ $rentalItem->id }})" class="min-h-11 rounded-lg border border-[var(--line)] bg-[var(--card)] px-3 font-semibold text-[var(--ink)] active:scale-95">Return</button>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-[var(--ink-soft)]">No gear attached.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: Record Payment --}}
                    <div x-show="tab === 'payment'" x-cloak>
                        <form wire:submit="recordPayment" class="space-y-3 rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-[var(--ink)]">Record Payment</h3>
                                <a href="{{ route('front-desk.payments') }}" class="min-h-11 inline-flex items-center px-2 text-xs font-semibold text-[var(--court)] sm:hover:underline">Open Queue &nearr;</a>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <select wire:model="paymentMethod" aria-label="Payment method" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                    <option value="cash">Cash</option>
                                    <option value="gcash">GCash</option>
                                    <option value="maya">Maya</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                                <input type="number" step="0.01" min="0.01" wire:model="paymentAmountPesos" aria-label="Payment amount in PHP" placeholder="Amount (PHP)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                            </div>
                            @error('paymentAmountPesos') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <input type="text" wire:model="paymentReferenceNo" aria-label="Reference or OR number" placeholder="Reference / OR number (optional)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                <input type="text" wire:model="paymentNote" aria-label="Payment note" placeholder="Note (optional)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            </div>
                            <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150">
                                Record Payment
                            </button>
                        </form>
                    </div>

                    {{-- TAB 3: Add Rental --}}
                    <div x-show="tab === 'rentals'" x-cloak>
                        <form wire:submit="attachRental" class="space-y-3 rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-bold text-[var(--ink)]">Add Rental Gear</h3>
                                <a href="{{ route('front-desk.rentals') }}" class="min-h-11 inline-flex items-center px-2 text-xs font-semibold text-[var(--court)] sm:hover:underline">Open Board &nearr;</a>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <select wire:model="rentalItemId" aria-label="Rental item" class="sm:col-span-2 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                    @foreach ($availableRentalItems as $entry)
                                        <option value="{{ $entry['item']->id }}">{{ $entry['item']->name }} ({{ $entry['available'] }} left)</option>
                                    @endforeach
                                </select>
                                <input type="number" min="1" wire:model="rentalQty" aria-label="Rental quantity" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                            </div>
                            @error('rentalQty') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150">
                                Add Rental
                            </button>
                        </form>
                    </div>

                    {{-- TAB 4: Move / Cancel --}}
                    <div x-show="tab === 'manage'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <form wire:submit="moveSelected" class="space-y-2.5 rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-4">
                            <h3 class="text-sm font-bold text-[var(--ink)]">Move Booking</h3>
                            <select wire:model="moveCourtId" aria-label="Move to court" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                @foreach ($courts as $court)
                                    <option value="{{ $court->id }}">{{ $court->name }}</option>
                                @endforeach
                            </select>
                            <input type="time" wire:model="moveStartTime" aria-label="New start time" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150">
                                Move Booking
                            </button>
                        </form>

                        <form wire:submit="cancelSelected" class="space-y-2.5 rounded-2xl border border-[var(--clay)]/30 bg-[var(--clay-tint)]/40 p-4 flex flex-col justify-between">
                            <div class="space-y-2.5">
                                <h3 class="text-sm font-bold text-[var(--clay-ink)]">Cancel Booking</h3>
                                <input type="text" wire:model="cancelReason" aria-label="Reason for cancellation" placeholder="Reason for cancellation" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                @error('cancelReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </div>
                            <button type="submit" class="min-h-11 w-full rounded-xl border border-[var(--clay)] bg-[var(--card)] text-sm font-bold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10 active:scale-[0.98] transition-[transform,background-color] duration-150">
                                Cancel Booking
                            </button>
                        </form>
                    </div>

                    {{-- TAB 5: Audit History --}}
                    <div x-show="tab === 'history'" x-cloak class="space-y-2">
                        @forelse ($selectedAuditLogs as $log)
                            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 py-2.5 text-xs">
                                <p class="font-semibold text-[var(--ink)]">{{ $log->action ?? $log->event ?? 'Change' }}</p>
                                <p class="text-[var(--ink-soft)] tabular-nums">
                                    {{ optional($log->created_at)->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}
                                    @if ($log->user)
                                        &bull; {{ $log->user->name }}
                                    @endif
                                </p>
                            </div>
                        @empty
                            <p class="text-xs text-[var(--ink-soft)]">No history recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
    </div>
</div>
