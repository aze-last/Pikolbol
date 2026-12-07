<div class="space-y-6 min-w-0">
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-bold tracking-tight text-[var(--ink)]">Admin Workspace</h1>
            <p class="text-sm text-[var(--ink-soft)]">Configure courts, rates, gear inventory, staff access, and club branding.</p>
        </div>
    </header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
        <a href="{{ route('admin.courts') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Courts</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">{{ $courtsCount }} courts</p>
        </a>

        <a href="{{ route('admin.hours') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Hours &amp; Closures</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">{{ $closuresCount }} closures</p>
        </a>

        <a href="{{ route('admin.pricing') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Pricing</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">{{ $rulesCount }} rules</p>
        </a>

        <a href="{{ route('admin.rentals') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Rental Inventory</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">{{ $rentalsCount }} items</p>
        </a>

        <a href="{{ route('admin.settings') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Settings</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">General settings</p>
        </a>

        <a href="{{ route('admin.staff') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)] tabular-nums">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Staff</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">{{ $staffCount }} staff</p>
        </a>

        <a href="{{ route('admin.reports') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Reports</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">Revenue &amp; occupancy CSV</p>
        </a>

        <a href="{{ route('admin.audit-log') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Audit Log</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">System activity trail</p>
        </a>

        <a href="{{ route('admin.branding') }}" class="min-h-11 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-xs transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--paper)]">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-soft)]">Site &amp; Branding</p>
            <p class="mt-2 text-lg font-bold text-[var(--court)]">Logo, colors &amp; rules</p>
        </a>
    </div>
</div>
