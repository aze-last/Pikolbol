<div class="space-y-6 min-w-0">

    <header class="flex items-center justify-between mb-6 space-y-0 sm:space-y-0">
        <h1 class="text-2xl font-bold font-[family-name:var(--font-display)]">Admin Workspace</h1>
    </header>

    <!-- Quick-nav cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

        <!-- Courts -->
        <a href="{{ route('admin.courts') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Courts</p>
            <p class="mt-2 font-medium text-[var(--court)]"> {{ $courtsCount }} courts</p>
        </a>

        <!-- Hours & Closures -->
        <a href="{{ route('admin.hours') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Hours &amp; Closures</p>
            <p class="mt-2 font-medium text-[var(--court)]"> {{ $closuresCount }} closures</p>
        </a>

        <!-- Pricing -->
        <a href="{{ route('admin.pricing') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Pricing</p>
            <p class="mt-2 font-medium text-[var(--court)]"> {{ $rulesCount }} rules</p>
        </a>

        <!-- Rental Inventory -->
        <a href="{{ route('admin.rentals') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Rental Inventory</p>
            <p class="mt-2 font-medium text-[var(--court)]"> {{ $rentalsCount }} items</p>
        </a>

        <!-- Settings -->
        <a href="{{ route('admin.settings') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Settings</p>
            <p class="mt-2 font-medium text-[var(--court)]"> General settings</p>
        </a>

        <!-- Staff -->
        <a href="{{ route('admin.staff') }}" class="rounded-lg p-4 shadow-sm border border-[var(--line)] hover:bg-[var(--paper)] min-h-11 transition-colors tabular-nums">
            <p class="text-xs text-[var(--ink-soft)] uppercase tracking-wider">Staff</p>
            <p class="mt-2 font-medium text-[var(--court)]"> {{ $staffCount }} staff</p>
        </a>

    </div>
</div>