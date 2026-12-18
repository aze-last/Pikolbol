<div class="space-y-6 min-w-0">
    {{-- Header + Period Filter + Quick Links --}}
    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                    Club Overview
                </h1>
                <p class="text-sm text-[var(--ink-soft)]">Live operations, revenue trends, court utilization, and setup health (cached 60s).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl border border-[var(--line)] bg-[var(--paper)] p-1" role="group" aria-label="KPI period">
                    @foreach (['today' => 'Today', '7d' => '7d', '30d' => '30d'] as $pKey => $pLabel)
                        <button
                            type="button"
                            wire:click="setPeriod('{{ $pKey }}')"
                            class="min-h-11 px-3.5 rounded-lg text-xs sm:text-sm font-bold transition-colors {{ $period === $pKey ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] hover:bg-[var(--mist)]' }}"
                        >
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>
                <button
                    type="button"
                    wire:click="refreshWidgets"
                    class="min-h-11 px-3.5 rounded-xl border border-[var(--line)] bg-[var(--paper)] text-xs sm:text-sm font-semibold text-[var(--ink)] hover:border-[var(--court)]"
                >
                    Refresh
                </button>
            </div>
        </div>

        {{-- Compact Quick-Links Row --}}
        <nav aria-label="Admin quick links" class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[var(--line)]">
            @foreach ([
                ['route' => 'admin.courts', 'label' => 'Courts'],
                ['route' => 'admin.hours', 'label' => 'Hours'],
                ['route' => 'admin.pricing', 'label' => 'Pricing'],
                ['route' => 'admin.rentals', 'label' => 'Rentals'],
                ['route' => 'admin.settings', 'label' => 'Settings'],
                ['route' => 'admin.staff', 'label' => 'Staff'],
                ['route' => 'admin.reports', 'label' => 'Reports'],
                ['route' => 'admin.audit-log', 'label' => 'Audit Log'],
                ['route' => 'admin.branding', 'label' => 'Branding'],
                ['route' => 'admin.profile', 'label' => 'My Profile'],
            ] as $ql)
                <a href="{{ route($ql['route']) }}" class="min-h-11 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-3.5 text-xs font-semibold text-[var(--ink)] hover:border-[var(--court)]">
                    {{ $ql['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- (a) Needs Attention --}}
    <section aria-labelledby="needs-attention-heading" class="space-y-3">
        <h2 id="needs-attention-heading" class="text-xs font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">Needs attention</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($needsAttention as $item)
                <a href="{{ $item['route'] }}" class="min-h-11 rounded-2xl border p-3.5 flex flex-col justify-between gap-1.5 transition-colors {{ $item['count'] > 0 ? 'border-[var(--clay)]/50 bg-[var(--clay-tint)]' : 'border-[var(--line)] bg-[var(--card)]' }}">
                    <span class="text-xs font-semibold text-[var(--ink-soft)]">{{ $item['label'] }}</span>
                    <span class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums {{ $item['count'] > 0 ? 'text-[var(--clay-ink)]' : 'text-[var(--ink)]' }}">
                        {{ $item['count'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- (b) KPI Cards with Delta vs Previous Period --}}
    <section aria-labelledby="kpi-heading" class="space-y-3">
        <h2 id="kpi-heading" class="text-xs font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]">Key Metrics ({{ strtoupper($period) }})</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Total Revenue</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    &#8369;{{ number_format((int) round($kpis['revenue_total'] / 100)) }}
                </p>
                <p class="text-xs font-semibold tabular-nums {{ ($kpis['revenue_delta_pct'] ?? 0) >= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ ($kpis['revenue_delta_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $kpis['revenue_delta_pct'] }}% vs prev
                </p>
                <p class="text-[11px] text-[var(--ink-soft)] tabular-nums pt-1 border-t border-[var(--line)]">
                    Court &#8369;{{ number_format((int) round($kpis['revenue_court'] / 100)) }} &bull; Rental &#8369;{{ number_format((int) round($kpis['revenue_rental'] / 100)) }} &bull; Open Play &#8369;{{ number_format((int) round($kpis['revenue_open_play'] / 100)) }}
                </p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Occupancy</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    {{ $kpis['occupancy_pct'] }}%
                </p>
                <p class="text-xs font-semibold tabular-nums {{ $kpis['occupancy_delta_pts'] >= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ $kpis['occupancy_delta_pts'] >= 0 ? '+' : '' }}{{ $kpis['occupancy_delta_pts'] }} pts vs prev
                </p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Bookings</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    {{ $kpis['bookings_count'] }}
                </p>
                <p class="text-xs font-semibold tabular-nums {{ ($kpis['bookings_delta_pct'] ?? 0) >= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ ($kpis['bookings_delta_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $kpis['bookings_delta_pct'] }}% vs prev
                </p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">No-show + Cancel Rate</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    {{ $kpis['no_show_cancel_rate'] }}%
                </p>
                <p class="text-xs font-semibold tabular-nums {{ $kpis['no_show_cancel_delta_pts'] <= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ $kpis['no_show_cancel_delta_pts'] >= 0 ? '+' : '' }}{{ $kpis['no_show_cancel_delta_pts'] }} pts vs prev
                </p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-1.5">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Avg Booking Value</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    &#8369;{{ number_format((int) round($kpis['avg_booking_value'] / 100)) }}
                </p>
                <p class="text-xs font-semibold tabular-nums {{ ($kpis['avg_booking_delta_pct'] ?? 0) >= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ ($kpis['avg_booking_delta_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $kpis['avg_booking_delta_pct'] }}% vs prev
                </p>
            </div>
        </div>
    </section>

    {{-- (c) 30-day Revenue Line Chart + Hour x Weekday Occupancy Heatmap --}}
    <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[var(--ink)]">30-Day Verified Revenue</h2>
                <span class="text-xs font-semibold text-[var(--ink-soft)] tabular-nums">
                    Total: &#8369;{{ number_format((int) round(collect($revenue30d)->sum('amount_centavos') / 100)) }}
                </span>
            </div>
            @php
                $maxRev = max(1, (int) collect($revenue30d)->max('amount_centavos'));
                $pts = [];
                $count30 = max(1, count($revenue30d) - 1);
                foreach ($revenue30d as $idx => $pt) {
                    $x = round(($idx / $count30) * 580 + 10, 1);
                    $y = round(160 - (($pt['amount_centavos'] / $maxRev) * 140), 1);
                    $pts[] = "{$x},{$y}";
                }
                $polyline = implode(' ', $pts);
            @endphp
            <svg viewBox="0 0 600 180" class="w-full h-44" role="img" aria-label="30-day revenue line chart">
                <line x1="10" y1="160" x2="590" y2="160" stroke="var(--line)" stroke-width="1" />
                <line x1="10" y1="90" x2="590" y2="90" stroke="var(--line)" stroke-dasharray="4 4" stroke-width="1" />
                <line x1="10" y1="20" x2="590" y2="20" stroke="var(--line)" stroke-dasharray="4 4" stroke-width="1" />
                <polyline fill="none" stroke="var(--court)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="{{ $polyline }}" />
            </svg>
            <div class="flex items-center justify-between text-[11px] text-[var(--ink-soft)] tabular-nums">
                <span>{{ $revenue30d[0]['date'] ?? '' }}</span>
                <span>Peak: &#8369;{{ number_format((int) round($maxRev / 100)) }}</span>
                <span>{{ $revenue30d[count($revenue30d) - 1]['date'] ?? '' }}</span>
            </div>
        </div>

        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[var(--ink)]">Occupancy Heatmap (30d)</h2>
                <span class="text-xs text-[var(--ink-soft)]">Hour &times; Weekday</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-[10px] tabular-nums">
                    <thead>
                        <tr>
                            <th class="p-1 text-left text-[var(--ink-soft)]">Day</th>
                            @foreach ($heatmapHours as $hr)
                                <th class="p-1 text-center font-medium text-[var(--ink-soft)]">{{ $hr }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $iso => $dayName)
                            <tr>
                                <td class="p-1 font-semibold text-[var(--ink)]">{{ $dayName }}</td>
                                @foreach ($heatmapHours as $hr)
                                    @php
                                        $cnt = $heatmap[$iso][$hr] ?? 0;
                                        $ratio = $heatmapMax > 0 ? ($cnt / $heatmapMax) : 0;
                                        $cellClass = $cnt === 0
                                            ? 'bg-[var(--mist)] text-[var(--ink-soft)]'
                                            : ($ratio >= 0.66
                                                ? 'bg-[var(--court)] text-white font-bold'
                                                : ($ratio >= 0.33
                                                    ? 'bg-[var(--ball)] text-[var(--ink)] font-semibold'
                                                    : 'bg-[var(--ball-tint)] text-[var(--ink)]'));
                                    @endphp
                                    <td class="p-0.5">
                                        <div class="h-6 min-w-5 rounded flex items-center justify-center {{ $cellClass }}" title="{{ $dayName }} {{ $hr }}:00 — {{ $cnt }} slots">
                                            {{ $cnt > 0 ? $cnt : '' }}
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- (d) Court Utilization, Payment Split, Open Play Fill, New vs Returning --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-sm font-bold text-[var(--ink)]">Per-Court Utilization</h2>
            <div class="space-y-2.5">
                @forelse ($courtUtil as $cu)
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-semibold text-[var(--ink)]">{{ $cu['name'] }}</span>
                            <span class="tabular-nums text-[var(--ink-soft)]">{{ $cu['pct'] }}%</span>
                        </div>
                        <div class="h-2 rounded-full bg-[var(--mist)] overflow-hidden">
                            <div class="h-full rounded-full bg-[var(--court)]" style="width: {{ min(100, $cu['pct']) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--ink-soft)]">No active courts.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-sm font-bold text-[var(--ink)]">Payment Methods</h2>
            <div class="space-y-2">
                @foreach ($paymentSplit as $pm)
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-[var(--ink)]">{{ $pm['label'] }} ({{ $pm['count'] }})</span>
                        <span class="tabular-nums font-bold text-[var(--ink)]">&#8369;{{ number_format((int) round($pm['amount_centavos'] / 100)) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2">
            <h2 class="text-sm font-bold text-[var(--ink)]">Open-Play Fill Rate</h2>
            <p class="font-[family-name:var(--font-display)] text-3xl font-extrabold tabular-nums text-[var(--ink)]">{{ $openPlayFillRate }}%</p>
            <p class="text-xs text-[var(--ink-soft)] tabular-nums">{{ $openPlayFilled }} of {{ $openPlayCapacity }} spots filled in period</p>
        </div>

        <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-sm font-bold text-[var(--ink)]">New vs Returning Customers</h2>
            <div class="grid grid-cols-2 gap-2">
                <div class="rounded-xl bg-[var(--mist)] p-3">
                    <p class="text-[11px] font-semibold text-[var(--ink-soft)]">New</p>
                    <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">{{ $newCustomers }}</p>
                </div>
                <div class="rounded-xl bg-[var(--mist)] p-3">
                    <p class="text-[11px] font-semibold text-[var(--ink-soft)]">Returning</p>
                    <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">{{ $returningCustomers }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- (g) Site Visitation --}}
    <section aria-labelledby="visitation-heading" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="visitation-heading" class="text-base font-bold text-[var(--ink)]">Site Visitation ({{ strtoupper($period) }})</h2>
                <p class="text-xs text-[var(--ink-soft)]">Privacy-friendly public page traffic (no cookies or personal data stored).</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-start">
            <div class="lg:col-span-3 rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-1">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Unique Visitors</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    {{ number_format($visitorStats['unique_visitors']) }}
                </p>
                <p class="text-xs font-semibold tabular-nums {{ ($visitorStats['visitors_delta_pct'] ?? 0) >= 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                    {{ ($visitorStats['visitors_delta_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $visitorStats['visitors_delta_pct'] }}% vs prev
                </p>
            </div>

            <div class="lg:col-span-3 rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-1">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Total Page Views</p>
                <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tabular-nums text-[var(--ink)]">
                    {{ number_format($visitorStats['total_views']) }}
                </p>
                <p class="text-xs text-[var(--ink-soft)]">Public customer pages</p>
            </div>

            <div class="lg:col-span-6 rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3.5 space-y-2">
                <p class="text-xs font-semibold text-[var(--ink-soft)]">Top Pages</p>
                <div class="divide-y divide-[var(--line)]">
                    @forelse ($visitorStats['top_pages'] as $tp)
                        <div class="py-1.5 flex items-center justify-between gap-3 text-xs">
                            <span class="font-mono font-semibold text-[var(--ink)] truncate">{{ $tp['path'] }}</span>
                            <span class="shrink-0 text-[var(--ink-soft)] tabular-nums">
                                {{ number_format($tp['views']) }} {{ $tp['views'] === 1 ? 'view' : 'views' }} &bull; {{ number_format($tp['visitors']) }} {{ $tp['visitors'] === 1 ? 'visitor' : 'visitors' }}
                            </span>
                        </div>
                    @empty
                        <p class="py-2 text-xs text-[var(--ink-soft)]">No public visits recorded in this period yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    {{-- (e) Setup Health Checklist & (f) Last 10 Audit Entries --}}
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="xl:col-span-5 min-w-0 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Setup Health</h2>
            <ul class="divide-y divide-[var(--line)]">
                @foreach ($setupHealth as $check)
                    <li class="py-2.5 flex items-center justify-between gap-3">
                        <a href="{{ $check['route'] }}" class="min-w-0 text-sm font-medium text-[var(--ink)] hover:underline">{{ $check['label'] }}</a>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold {{ $check['ok'] ? 'bg-[var(--ball-tint)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                            {{ $check['ok'] ? 'OK' : 'Action needed' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="xl:col-span-7 min-w-0 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[var(--ink)]">Recent Audit Log</h2>
                <a href="{{ route('admin.audit-log') }}" class="shrink-0 text-xs font-bold text-[var(--sky-ink)] hover:underline">View all</a>
            </div>
            <div class="divide-y divide-[var(--line)]">
                @forelse ($recentAudits as $audit)
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3 text-xs">
                        <div class="min-w-0">
                            <p class="font-semibold text-[var(--ink)] truncate">{{ $audit->action }}</p>
                            <p class="text-[var(--ink-soft)] truncate">
                                {{ $audit->user?->name ?? 'System' }} &bull; {{ class_basename((string) $audit->subject_type) }} #{{ $audit->subject_id }}
                            </p>
                        </div>
                        <span class="shrink-0 text-[var(--ink-soft)] tabular-nums">
                            {{ $audit->created_at?->setTimezone('Asia/Manila')->format('M j, g:i A') }}
                        </span>
                    </div>
                @empty
                    <p class="py-4 text-xs text-[var(--ink-soft)]">No audit entries yet.</p>
                @endforelse
            </div>
        </div>
    </section>
</div>
