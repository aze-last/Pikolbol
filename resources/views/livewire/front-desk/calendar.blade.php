<div class="space-y-4 min-w-0" wire:poll.15s>
    @if (session('status'))
        <div role="status" aria-live="polite" class="rounded-xl border border-[var(--line)] bg-[var(--card)] px-4 py-3 text-sm font-medium text-[var(--court)]">
            {{ session('status') }}
        </div>
    @endif

    {{-- Top bar --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3 sm:p-4">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="previousDay" class="min-h-11 rounded-xl border border-[var(--line)] px-3 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                Previous
            </button>
            <input
                type="date"
                wire:model.live="date"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                aria-label="Selected date"
            >
            <button type="button" wire:click="goToToday" class="min-h-11 rounded-xl border border-[var(--line)] px-3 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                Today
            </button>
            <button type="button" wire:click="nextDay" class="min-h-11 rounded-xl border border-[var(--line)] px-3 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                Next
            </button>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <select
                    wire:model.live="statusFilter"
                    class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    aria-label="Filter by status"
                >
                    <option value="all">All statuses</option>
                    <option value="pending">Pending</option>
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
                    placeholder="Search customer, phone, token..."
                    aria-label="Search bookings"
                >
                <button type="button" wire:click="openWalkIn" class="min-h-11 rounded-full bg-[var(--court)] px-4 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                    New Walk-In
                </button>
            </div>
        </div>
    </div>

    @php
        $statusStyles = [
            'pending' => 'bg-[var(--amber)]/20 text-[var(--amber-ink)] border-[var(--amber)]/40',
            'confirmed' => 'bg-[var(--sky)]/15 text-[var(--sky-ink)] border-[var(--sky)]/30',
            'checked_in' => 'bg-[var(--court)]/15 text-[var(--court-dark)] border-[var(--court)]/30',
            'completed' => 'bg-[var(--ball)]/30 text-[var(--court-dark)] border-[var(--ball)]/60',
            'cancelled' => 'bg-[var(--clay)]/15 text-[var(--clay-ink)] border-[var(--clay)]/30',
            'no_show' => 'bg-[var(--clay)]/10 text-[var(--clay-ink)] border-[var(--clay)]/20',
        ];
    @endphp

    {{-- Desktop court grid --}}
    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <div class="max-h-[70vh] overflow-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="sticky top-0 z-10 bg-[var(--card)]">
                    <tr>
                        <th class="sticky left-0 z-20 min-w-20 border-b border-r border-[var(--line)] bg-[var(--card)] px-3 py-3 text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                            Time
                        </th>
                        @foreach ($courts as $court)
                            <th class="min-w-40 border-b border-[var(--line)] px-3 py-3 text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                                {{ $court->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($timeSlots as $slot)
                        @php
                            $slotStart = \Carbon\CarbonImmutable::parse($date.' '.$slot, 'Asia/Manila');
                        @endphp
                        <tr class="align-top">
                            <th class="sticky left-0 z-10 border-b border-r border-[var(--line)] bg-[var(--card)] px-3 py-2 text-xs font-semibold text-[var(--ink-soft)]">
                                {{ $slotStart->format('g:i A') }}
                            </th>
                            @foreach ($courts as $court)
                                @php
                                    $cellBooking = $bookings->first(function ($b) use ($court, $slotStart) {
                                        return $b->court_id === $court->id
                                            && $b->start_at->setTimezone('Asia/Manila')->format('H:i') === $slotStart->format('H:i');
                                    });
                                @endphp
                                <td class="border-b border-[var(--line)] p-1.5">
                                    @if ($cellBooking)
                                        @php
                                            $style = $statusStyles[$cellBooking->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                                        @endphp
                                        <button
                                            type="button"
                                            wire:click="selectBooking({{ $cellBooking->id }})"
                                            class="min-h-11 w-full rounded-xl border {{ $style }} p-2 text-left"
                                        >
                                            <div class="truncate text-sm font-semibold">{{ $cellBooking->customer_name }}</div>
                                            <div class="mt-0.5 text-xs text-[var(--ink-soft)]">
                                                {{ $cellBooking->start_at->setTimezone('Asia/Manila')->format('g:i A') }}–{{ $cellBooking->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $style }}">
                                                    {{ str_replace('_', ' ', $cellBooking->status->value) }}
                                                </span>
                                                <span class="text-[10px] text-[var(--ink-soft)]">{{ $court->name }}</span>
                                            </div>
                                        </button>
                                    @else
                                        @if (in_array($slot, $timeSlots, true))
                                            <button
                                                type="button"
                                                wire:click="openWalkIn({{ $court->id }}, '{{ $slot }}')"
                                                class="min-h-11 w-full rounded-xl border border-dashed border-[var(--line)] text-center text-lg font-semibold text-[var(--ink-soft)] sm:hover:border-[var(--court)] sm:hover:text-[var(--court)]"
                                                aria-label="Book {{ $court->name }} at {{ $slotStart->format('g:i A') }}"
                                            >
                                                +
                                            </button>
                                        @endif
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

    {{-- Mobile view --}}
    <div class="space-y-3 md:hidden">
        <div class="flex gap-2 overflow-x-auto pb-1">
            @foreach ($courts as $court)
                <button
                    type="button"
                    wire:click="$set('mobileCourtId', {{ $court->id }})"
                    class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-semibold {{ (int) $mobileCourtId === $court->id ? 'border-[var(--court)] bg-[var(--court)] text-white' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)]' }}"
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
            $bookedStarts = $mobileBookings
                ->map(fn ($b) => $b->start_at->setTimezone('Asia/Manila')->format('H:i'))
                ->all();
        @endphp

        <div class="space-y-2">
            @forelse ($mobileBookings as $b)
                @php
                    $style = $statusStyles[$b->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                @endphp
                <button
                    type="button"
                    wire:click="selectBooking({{ $b->id }})"
                    class="min-h-11 w-full rounded-2xl border {{ $style }} p-3 text-left"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate text-base font-semibold">{{ $b->customer_name }}</div>
                            <div class="mt-0.5 text-sm text-[var(--ink-soft)]">
                                {{ $b->start_at->setTimezone('Asia/Manila')->format('g:i A') }}–{{ $b->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $style }}">
                            {{ str_replace('_', ' ', $b->status->value) }}
                        </span>
                    </div>
                </button>
            @empty
                <p class="rounded-2xl border border-[var(--line)] bg-[var(--card)] px-4 py-6 text-center text-sm text-[var(--ink-soft)]">
                    No bookings for this court.
                </p>
            @endforelse
        </div>

        @if ($mobileCourt)
            <div class="space-y-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Quick book</h3>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($timeSlots as $slot)
                        @if (! in_array($slot, $bookedStarts, true))
                            <button
                                type="button"
                                wire:click="openWalkIn({{ $mobileCourt->id }}, '{{ $slot }}')"
                                class="min-h-11 rounded-xl border border-dashed border-[var(--line)] bg-[var(--card)] text-sm font-medium text-[var(--ink-soft)] sm:hover:border-[var(--court)] sm:hover:text-[var(--court)]"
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
        <div class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="New walk-in booking">
            <div class="absolute inset-0 bg-black/50" wire:click="closeWalkIn" aria-hidden="true"></div>
            <div class="relative flex h-[100dvh] w-full max-w-md flex-col overflow-y-auto bg-[var(--card)] pb-[env(safe-area-inset-bottom)] shadow-xl">
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">New Walk-In</h2>
                    <button type="button" wire:click="closeWalkIn" class="min-h-11 min-w-11 rounded-lg text-[var(--ink)]" aria-label="Close">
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
                        <button type="button" wire:click="closeWalkIn" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                            Cancel
                        </button>
                        <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Create Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Booking Detail Drawer --}}
    @if ($selectedBooking)
        <div class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Booking details">
            <div class="absolute inset-0 bg-black/50" wire:click="closeDrawer" aria-hidden="true"></div>
            <div class="relative flex h-[100dvh] w-full max-w-md flex-col overflow-y-auto bg-[var(--card)] pb-[env(safe-area-inset-bottom)] shadow-xl">
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Booking Details</h2>
                    <button type="button" wire:click="closeDrawer" class="min-h-11 min-w-11 rounded-lg text-[var(--ink)]" aria-label="Close">
                        &times;
                    </button>
                </div>

                <div class="flex flex-1 flex-col gap-4 p-4">
                    @if ($drawerError)
                        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-3 py-2 text-sm font-medium text-[var(--clay-ink)]">
                            {{ $drawerError }}
                        </div>
                    @endif

                    <div class="space-y-1">
                        <p class="text-lg font-semibold text-[var(--ink)]">{{ $selectedBooking->customer_name }}</p>
                        <p class="text-sm text-[var(--ink-soft)]">{{ $selectedBooking->customer_phone }}</p>
                        <p class="text-xs text-[var(--ink-soft)]">Token: <span class="font-mono text-[var(--court)]">{{ $selectedBooking->public_token }}</span></p>
                    </div>

                    @php
                        $selectedStyle = $statusStyles[$selectedBooking->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                    @endphp
                    <div>
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wide {{ $selectedStyle }}">
                            {{ str_replace('_', ' ', $selectedBooking->status->value) }}
                        </span>
                    </div>

                    <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-sm">
                        <p class="font-semibold text-[var(--ink)]">{{ $selectedBooking->court?->name }}</p>
                        <p class="text-[var(--ink-soft)]">
                            {{ $selectedBooking->start_at->setTimezone('Asia/Manila')->format('D, M j, g:i A') }}–{{ $selectedBooking->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                        </p>
                        <p class="mt-1 font-semibold text-[var(--court)] tabular-nums">
                            Total ₱{{ number_format($selectedBooking->total_centavos / 100, 2) }}
                            · Paid ₱{{ number_format($selectedBooking->paid_centavos / 100, 2) }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-2">
                        <button type="button" wire:click="checkInSelected" class="min-h-11 rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Check In
                        </button>
                        <button type="button" wire:click="extendSelected(30)" class="min-h-11 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                            Extend +30m
                        </button>
                        <button type="button" wire:click="markNoShowSelected" class="min-h-11 rounded-xl border border-[var(--clay)]/40 text-sm font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10">
                            Mark No-Show
                        </button>
                    </div>

                    <form wire:submit="moveSelected" class="space-y-2 rounded-xl border border-[var(--line)] p-3">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Move Booking</h3>
                        <select wire:model="moveCourtId" aria-label="Move to court" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            @foreach ($courts as $court)
                                <option value="{{ $court->id }}">{{ $court->name }}</option>
                            @endforeach
                        </select>
                        <input type="time" wire:model="moveStartTime" aria-label="New start time" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Move Booking
                        </button>
                    </form>

                    <form wire:submit="cancelSelected" class="space-y-2 rounded-xl border border-[var(--clay)]/30 p-3">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Cancel Booking</h3>
                        <input type="text" wire:model="cancelReason" aria-label="Reason for cancellation" placeholder="Reason for cancellation" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('cancelReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                        <button type="submit" class="min-h-11 w-full rounded-xl border border-[var(--clay)] text-sm font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10">
                            Cancel Booking
                        </button>
                    </form>

                    <form wire:submit="recordPayment" class="space-y-2 rounded-xl border border-[var(--line)] p-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Record Payment</h3>
                            <a href="{{ route('front-desk.payments') }}" class="min-h-11 inline-flex items-center px-2 text-xs font-medium text-[var(--court)] sm:hover:underline">
                                Queue
                            </a>
                        </div>
                        <select wire:model="paymentMethod" aria-label="Payment method" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                            <option value="maya">Maya</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                        <input type="number" step="0.01" min="0.01" wire:model="paymentAmountPesos" aria-label="Payment amount in PHP" placeholder="Amount (PHP)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                        @error('paymentAmountPesos') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                        <input type="text" wire:model="paymentReferenceNo" aria-label="Reference or OR number" placeholder="Reference / OR number (optional)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        <input type="text" wire:model="paymentNote" aria-label="Payment note" placeholder="Note (optional)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Record Payment
                        </button>
                    </form>

                    @if ($selectedBooking->payments->isNotEmpty())
                        <div class="space-y-2">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Payments</h3>
                            @foreach ($selectedBooking->payments as $paymentItem)
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[var(--ink)] tabular-nums">
                                            {{ $paymentItem->method->label() }} · ₱{{ number_format($paymentItem->amount_centavos / 100, 2) }}
                                        </p>
                                        <p class="truncate text-[var(--ink-soft)]">
                                            {{ $paymentItem->status->label() }}
                                            @if ($paymentItem->reference_no)
                                                · {{ $paymentItem->reference_no }}
                                            @endif
                                        </p>
                                    </div>
                                    @if ($paymentItem->proof_path)
                                        <a href="{{ route('payments.proof', $paymentItem) }}" target="_blank" rel="noopener" class="min-h-11 inline-flex shrink-0 items-center rounded-lg px-2 font-semibold text-[var(--court)]">
                                            Proof
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form wire:submit="attachRental" class="space-y-2 rounded-xl border border-[var(--line)] p-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Add Rental</h3>
                            <a href="{{ route('front-desk.rentals') }}" class="min-h-11 inline-flex items-center px-2 text-xs font-medium text-[var(--court)] sm:hover:underline">
                                Board
                            </a>
                        </div>
                        <select wire:model="rentalItemId" aria-label="Rental item" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            @foreach ($availableRentalItems as $entry)
                                <option value="{{ $entry['item']->id }}">
                                    {{ $entry['item']->name }} ({{ $entry['available'] }} left)
                                </option>
                            @endforeach
                        </select>
                        <input type="number" min="1" wire:model="rentalQty" aria-label="Rental quantity" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                        @error('rentalQty') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Add Rental
                        </button>
                    </form>

                    @if ($selectedBooking->rentals->isNotEmpty())
                        <div class="space-y-2">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Rentals</h3>
                            @foreach ($selectedBooking->rentals as $rentalItem)
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-[var(--ink)]">
                                            {{ $rentalItem->rentalItem?->name }} &times; {{ $rentalItem->qty }}
                                        </p>
                                        <p class="text-[var(--ink-soft)] tabular-nums">
                                            {{ $rentalItem->status->label() }} · ₱{{ number_format($rentalItem->price_centavos / 100, 2) }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        @if ($rentalItem->status->value === 'reserved')
                                            <button type="button" wire:click="issueBookingRental({{ $rentalItem->id }})" class="min-h-11 rounded-lg bg-[var(--court)] px-3 font-semibold text-white">
                                                Issue
                                            </button>
                                        @elseif (in_array($rentalItem->status->value, ['out', 'late'], true))
                                            <button type="button" wire:click="returnBookingRental({{ $rentalItem->id }})" class="min-h-11 rounded-lg border border-[var(--line)] bg-[var(--card)] px-3 font-semibold text-[var(--ink)]">
                                                Return
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="space-y-2">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Audit History</h3>
                        @forelse ($selectedAuditLogs as $log)
                            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-xs">
                                <p class="font-semibold text-[var(--ink)]">{{ $log->action ?? $log->event ?? 'Change' }}</p>
                                <p class="text-[var(--ink-soft)]">
                                    {{ optional($log->created_at)->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}
                                    @if ($log->user)
                                        · {{ $log->user->name }}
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
