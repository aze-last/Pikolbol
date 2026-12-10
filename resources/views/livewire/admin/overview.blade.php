<div class="space-y-6 min-w-0">
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-bold tracking-tight text-[var(--ink)]">Admin Workspace</h1>
            <p class="text-sm text-[var(--ink-soft)]">Configure courts, rates, gear inventory, staff access, and club branding.</p>
        </div>
    </header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
        <a href="{{ route('admin.courts') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Courts</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">{{ $courtsCount }} courts</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Types, surfaces &amp; sort order</p>
        </a>

        <a href="{{ route('admin.hours') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Hours &amp; Closures</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">{{ $closuresCount }} closures</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Weekly schedule &amp; blockouts</p>
        </a>

        <a href="{{ route('admin.pricing') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Pricing</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">{{ $rulesCount }} rules</p>
            <p class="mt-1 text-xs text-[var(--sky-ink)] font-semibold">Live price simulator ready</p>
        </a>

        <a href="{{ route('admin.rentals') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Rental Inventory</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">{{ $rentalsCount }} items</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Paddles, balls &amp; late fees</p>
        </a>

        <a href="{{ route('admin.settings') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Settings</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">General settings</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Hold timer, cutoff &amp; QR pay</p>
        </a>

        <a href="{{ route('admin.staff') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Staff</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">{{ $staffCount }} staff</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Counter &amp; admin roles</p>
        </a>

        <a href="{{ route('admin.reports') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Reports</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">Revenue &amp; occupancy CSV</p>
            <p class="mt-1 text-xs text-[var(--sky-ink)] font-semibold">By court, method &amp; day</p>
        </a>

        <a href="{{ route('admin.audit-log') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Audit Log</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">System activity trail</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Immutable staff &amp; booking log</p>
        </a>

        <a href="{{ route('admin.branding') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,border-color] duration-150 active:scale-[0.98] sm:hover:border-[var(--court)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Site &amp; Branding</p>
            <p class="mt-2 text-lg font-bold text-[var(--ink)]">Logo, colors &amp; rules</p>
            <p class="mt-1 text-xs text-[var(--ink-soft)]">Announcement, FAQ &amp; hero photo</p>
        </a>
    </div>
</div>
