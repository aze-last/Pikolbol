<div class="space-y-6 min-w-0" wire:poll.15s>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)] sm:text-2xl">Front Desk — Today</h1>
            <p class="mt-1 text-sm text-[var(--ink-soft)]">
                {{ now('Asia/Manila')->format('l, F j, Y') }} &middot; all times in Manila
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('front-desk.calendar') }}" class="min-h-11 inline-flex items-center justify-center gap-2 rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150">
                Open Calendar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Courts in use</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold tabular-nums text-[var(--ink)]">{{ $courtsInUseCount }}</p>
                <span class="rounded-full bg-[var(--ball)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--ink)]">Live</span>
            </div>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Today&rsquo;s bookings</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold tabular-nums text-[var(--ink)]">{{ $todayBookingsCount }}</p>
                <span class="rounded-full bg-[var(--sky-tint)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--sky-ink)]">Today</span>
            </div>
        </div>
        <a href="{{ route('front-desk.payments') }}" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 transition-[transform,border-color] duration-150 sm:hover:border-[var(--court)] active:scale-[0.98]">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Pending payments</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold tabular-nums text-[var(--amber-ink)]">{{ $pendingPaymentsCount }}</p>
                <span class="rounded-full bg-[var(--amber-tint)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--amber-ink)]">Verify</span>
            </div>
        </a>
        <a href="{{ route('front-desk.rentals') }}" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 transition-[transform,border-color] duration-150 sm:hover:border-[var(--court)] active:scale-[0.98]">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Overdue rentals</p>
            <div class="mt-2 flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold tabular-nums text-[var(--clay-ink)]">{{ $overdueRentalsCount }}</p>
                <span class="rounded-full bg-[var(--clay-tint)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--clay-ink)]">Collect</span>
            </div>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="space-y-3 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-[var(--ink)]">Today&rsquo;s schedule</h2>
                <span class="text-xs text-[var(--ink-soft)] tabular-nums">{{ $upcomingBookings->count() }} booking(s)</span>
            </div>

            @forelse ($upcomingBookings as $booking)
                @php
                    $rowBadge = match ($booking->status) {
                        \App\Enums\BookingStatus::Confirmed => 'bg-[var(--ball)] text-[var(--ink)]',
                        \App\Enums\BookingStatus::CheckedIn => 'bg-[var(--sky-tint)] text-[var(--sky-ink)]',
                        \App\Enums\BookingStatus::PendingPayment, \App\Enums\BookingStatus::PendingVerification => 'bg-[var(--amber-tint)] text-[var(--amber-ink)]',
                        default => 'bg-[var(--mist)] text-[var(--ink-soft)]',
                    };
                @endphp
                <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
                    <a href="{{ route('front-desk.calendar', ['booking' => $booking->id]) }}" class="flex min-h-11 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="rounded-xl bg-[var(--mist)] px-3 py-2 text-center shrink-0">
                                <p class="text-xs font-bold tabular-nums text-[var(--ink)]">
                                    {{ $booking->start_at->timezone('Asia/Manila')->format('g:i A') }}
                                </p>
                                <p class="text-[11px] text-[var(--ink-soft)] tabular-nums">
                                    {{ $booking->end_at->timezone('Asia/Manila')->format('g:i A') }}
                                </p>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--ink)]">{{ $booking->customer_name }}</p>
                                <p class="truncate text-xs text-[var(--ink-soft)]">{{ $booking->court?->name ?? 'Unassigned court' }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-bold {{ $rowBadge }}">
                            {{ $booking->status->label() }}
                        </span>
                    </a>

                    @if ($booking->rentals->isNotEmpty())
                        @php $bookingPaid = $booking->balanceDueCentavos() <= 0; @endphp
                        <div class="flex flex-wrap items-center gap-2 border-t border-[var(--line)] pt-2.5">
                            @foreach ($booking->rentals as $rental)
                                @php
                                    $isPaid = $rental->payment_id !== null || $bookingPaid;
                                    $isAddonPending = $rental->added_at !== null && $rental->status === \App\Enums\BookingRentalStatus::Reserved;
                                @endphp
                                <div class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-2.5 py-1.5 text-xs">
                                    <span class="font-semibold text-[var(--ink)]">{{ $rental->rentalItem?->name ?? 'Gear' }} &times;{{ $rental->qty }}</span>
                                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $isPaid ? 'bg-[var(--ball-tint)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                                        {{ $isPaid ? 'Paid' : 'Unpaid' }}
                                    </span>
                                    @if ($isAddonPending)
                                        <span class="rounded-full bg-[var(--amber-tint)] px-1.5 py-0.5 text-[10px] font-bold text-[var(--amber-ink)]">Add-on</span>
                                    @endif
                                    @if ($rental->status === \App\Enums\BookingRentalStatus::Reserved)
                                        <button type="button" wire:click="handOverRental({{ $rental->id }})" class="min-h-11 rounded-lg bg-[var(--court)] px-2.5 text-[11px] font-bold text-white">
                                            Hand over
                                        </button>
                                    @elseif (in_array($rental->status, [\App\Enums\BookingRentalStatus::Out, \App\Enums\BookingRentalStatus::Late], true))
                                        <button type="button" wire:click="returnRental({{ $rental->id }})" class="min-h-11 rounded-lg border border-[var(--court)] px-2.5 text-[11px] font-bold text-[var(--court)]">
                                            Return
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
                    <p class="text-sm font-medium text-[var(--ink)]">No bookings for today</p>
                    <p class="mt-1 text-xs text-[var(--ink-soft)]">New reservations will appear here as they come in.</p>
                </div>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-semibold text-[var(--ink)]">Recent activity</h2>
            <div class="space-y-2 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
                @forelse ($recentActivity as $log)
                    <div class="border-b border-[var(--line)] pb-2 last:border-b-0 last:pb-0">
                        <p class="truncate text-xs font-semibold text-[var(--ink)]">{{ $log->action }}</p>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ optional($log->created_at)->setTimezone('Asia/Manila')->format('g:i A') }}
                            @if ($log->user)
                                &middot; {{ $log->user->name }}
                            @endif
                        </p>
                    </div>
                @empty
                    <p class="text-xs text-[var(--ink-soft)]">No activity recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
