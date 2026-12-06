<div>
    <header class="flex items-center justify-between mb-6 space-y-0 sm:space-y-0">
        <h1 class="text-2xl font-bold">Front Desk — Today</h1>
    </header>

    <div class="space-y-6 min-w-0">

        <!-- KPI Cards Grid -->
        <div class="grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Court KPI -->
            <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
                <p class="text-xs text-gray-500 uppercase tracking-wider tabular-nums">Courts</p>
                <p class="mt-2 text-3xl font-bold tabular-nums">12</p>
            </div>

            <!-- Booking KPI -->
            <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
                <p class="text-xs text-gray-500 uppercase tracking-wider tabular-nums">Bookings</p>
                <p class="mt-2 text-3xl font-bold tabular-nums">24</p>
            </div>

            <!-- Revenue KPI -->
            <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
                <p class="text-xs text-gray-500 uppercase tracking-wider tabular-nums">Revenue</p>
                <p class="mt-2 text-3xl font-bold tabular-nums">$4,800</p>
            </div>

            <!-- Utilization KPI -->
            <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
                <p class="text-xs text-gray-500 uppercase tracking-wider tabular-nums">Utilization</p>
                <p class="mt-2 text-3xl font-bold tabular-nums">85%</p>
            </div>
        </div>

        <!-- Empty State -->
        <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
            <p class="text-gray-500 text-sm">No data available</p>
            <button class="mt-3 min-h-11 px-4 py-2 rounded-lg bg-[var(--court)] text-white font-medium hover:bg-gray-900 transition-colors">
                Add First Booking
            </button>
        </div>
    </div>
</div>