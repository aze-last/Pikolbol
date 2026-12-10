<div class="space-y-6 min-w-0">
    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Reports</h1>
            <p class="text-sm text-[var(--ink-soft)]">Revenue, court occupancy, and cancellation metrics (Asia/Manila).</p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
            <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                From
                <input type="date" wire:model.live="fromDate" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
            </label>
            <label class="flex flex-col gap-1 text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                To
                <input type="date" wire:model.live="toDate" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
            </label>
            <button type="button" wire:click="exportCsv" class="min-h-11 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="col-span-2 lg:col-span-1 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Collected Revenue</p>
            <p class="mt-2 text-2xl font-bold text-[var(--court)] tabular-nums">₱{{ number_format($summary['collected_revenue_centavos'] / 100, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Rental Revenue</p>
            <p class="mt-2 text-2xl font-bold text-[var(--ink)] tabular-nums">₱{{ number_format($summary['rental_revenue_centavos'] / 100, 2) }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Total Bookings</p>
            <p class="mt-2 text-2xl font-bold text-[var(--ink)] tabular-nums">{{ $summary['total_bookings'] }}</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">No-Show Rate</p>
            <p class="mt-2 text-2xl font-bold text-[var(--clay-ink)] tabular-nums">{{ number_format($summary['no_show_rate'], 1) }}%</p>
        </div>
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Cancel Rate</p>
            <p class="mt-2 text-2xl font-bold text-[var(--amber-ink)] tabular-nums">{{ number_format($summary['cancellation_rate'], 1) }}%</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Revenue by Court</h2>
            <div class="space-y-2">
                @foreach ($summary['revenue_by_court'] as $row)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--mist)] px-3 py-2 text-sm">
                        <span class="truncate font-medium text-[var(--ink)]">{{ $row['court_name'] }}</span>
                        <span class="shrink-0 font-semibold text-[var(--court)] tabular-nums">
                            {{ $row['bookings_count'] }} bookings &middot; ₱{{ number_format($row['amount_centavos'] / 100, 2) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Revenue by Payment Method</h2>
            <div class="space-y-2">
                @foreach ($summary['revenue_by_method'] as $row)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--mist)] px-3 py-2 text-sm">
                        <span class="font-medium text-[var(--ink)]">{{ $row['label'] }}</span>
                        <span class="font-semibold text-[var(--court)] tabular-nums">
                            {{ $row['count'] }} &middot; ₱{{ number_format($row['amount_centavos'] / 100, 2) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Revenue by Day</h2>
            <div class="space-y-2">
                @foreach ($summary['revenue_by_day'] as $row)
                    <div class="flex items-center justify-between rounded-xl border border-[var(--line)] bg-[var(--mist)] px-3 py-2 text-sm tabular-nums">
                        <span class="text-[var(--ink)]">{{ $row['date'] }}</span>
                        <span class="font-semibold text-[var(--court)]">₱{{ number_format($row['amount_centavos'] / 100, 2) }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Occupancy by Hour</h2>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach ($summary['occupancy_by_hour'] as $row)
                    @php
                        $pct = (float) $row['percent'];
                        $heatClass = $pct >= 80
                            ? 'bg-[var(--ball)] text-[var(--ink)] border-[var(--court)]'
                            : ($pct >= 50
                                ? 'bg-[var(--sky-tint)] text-[var(--sky-ink)] border-[var(--sky)]/35'
                                : 'bg-[var(--mist)] text-[var(--ink)] border-[var(--line)]');
                    @endphp
                    <div class="rounded-xl border p-2.5 text-xs tabular-nums {{ $heatClass }}">
                        <p class="font-semibold">{{ $row['label'] }}</p>
                        <p class="mt-0.5 font-bold">{{ number_format($pct, 1) }}%</p>
                        <p class="opacity-80">{{ $row['occupied_slots'] }}/{{ $row['capacity_slots'] }} slots</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
