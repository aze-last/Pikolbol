<div class="space-y-6 min-w-0">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold text-[var(--ink)] sm:text-2xl">Front Desk</h1>
            <p class="mt-1 text-sm text-[var(--ink-soft)]">
                {{ now('Asia/Manila')->format('l, F j, Y') }} &middot; all times in Manila
            </p>
        </div>
        <a href="{{ route('front-desk.calendar') }}" class="min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--court)] px-4 text-sm font-semibold text-white">
            Open Calendar
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Active courts</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-[var(--ink)]">{{ $activeCourtsCount }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Today&rsquo;s bookings</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-[var(--ink)]">{{ $todayBookingsCount }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Checked in</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-[var(--ink)]">{{ $checkedInCount }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-[var(--ink-soft)]">Pending holds</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-[var(--ink)]">{{ $pendingHoldsCount }}</p>
        </div>
    </div>

    <section class="space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-[var(--ink)]">Today&rsquo;s schedule</h2>
            <span class="text-xs text-[var(--ink-soft)] tabular-nums">{{ $upcomingBookings->count() }} booking(s)</span>
        </div>

        @forelse ($upcomingBookings as $booking)
            <div class="flex flex-col gap-2 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="text-sm font-semibold tabular-nums text-[var(--ink)]">
                        {{ $booking->start_at->timezone('Asia/Manila')->format('g:i A') }}
                    </p>
                    <p class="truncate text-sm text-[var(--ink)]">{{ $booking->customer_name }}</p>
                    <p class="truncate text-xs text-[var(--ink-soft)]">{{ $booking->court?->name ?? 'Unassigned court' }}</p>
                </div>
                <span class="inline-flex w-fit items-center rounded-full bg-[var(--paper)] px-3 py-1 text-xs font-medium text-[var(--ink-soft)]">
                    {{ $booking->status->value }}
                </span>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
                <p class="text-sm font-medium text-[var(--ink)]">No bookings for today</p>
                <p class="mt-1 text-xs text-[var(--ink-soft)]">New reservations will appear here as they come in.</p>
            </div>
        @endforelse
    </section>
</div>
