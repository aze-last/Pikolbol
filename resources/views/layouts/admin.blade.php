<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Pikolbol — Admin &amp; Front Desk</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body
        class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip font-sans"
        x-data="{
            drawerOpen: false,
            railCollapsed: false,
            toastOpen: false,
            toastMessage: '',
            showToast(msg) {
                this.toastMessage = msg;
                this.toastOpen = true;
            },
            focusSearch() {
                this.$refs.searchInput?.focus();
            },
            prevDay() {
                this.showToast('Previous day selected');
            },
            today() {
                this.showToast('Jumped to today');
            },
            nextDay() {
                this.showToast('Next day selected');
            }
        }"
        @keydown.window="
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) return;
            if ($event.key === 'n' || $event.key === 'N') { $event.preventDefault(); showToast('New booking'); }
            if ($event.key === '/') { $event.preventDefault(); focusSearch(); }
            if ($event.key === 't' || $event.key === 'T') { $event.preventDefault(); today(); }
            if ($event.key === 'ArrowLeft') { $event.preventDefault(); prevDay(); }
            if ($event.key === 'ArrowRight') { $event.preventDefault(); nextDay(); }
        "
    >
        <div class="flex min-h-[100dvh] min-w-0">
            <!-- Mobile drawer backdrop -->
            <div
                x-show="drawerOpen"
                x-cloak
                @click="drawerOpen = false"
                class="fixed inset-0 z-40 bg-black/50 md:hidden"
                aria-hidden="true"
            ></div>

            <!-- Sidebar / Mobile Drawer -->
            <aside
                id="admin-drawer"
                style="padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom);"
                :class="[
                    drawerOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0',
                    railCollapsed ? 'md:w-20' : 'md:w-64'
                ]"
                class="fixed inset-y-0 left-0 z-50 flex h-[100dvh] w-64 shrink-0 flex-col flex-col border-r border-[var(--line)] bg-[var(--card)] transition-transform duration-200 md:sticky md:top-0"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 min-h-16">
                    <span class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--court)]" x-show="!railCollapsed">Pikolbol</span>
                    <button
                        type="button"
                        @click="drawerOpen = false"
                        class="md:hidden min-h-11 min-w-11 inline-flex items-center justify-center rounded-lg text-[var(--ink)]"
                        aria-label="Close navigation"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <button
                        type="button"
                        @click="railCollapsed = !railCollapsed"
                        class="hidden md:inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[var(--ink-soft)] sm:hover:bg-black/5"
                        aria-label="Toggle sidebar width"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6" />
                            <line x1="4" y1="12" x2="20" y2="12" />
                            <line x1="4" y1="18" x2="20" y2="18" />
                        </svg>
                    </button>
                </div>

                <!-- Workspace Toggle -->
                <div class="p-3 border-b border-[var(--line)] flex flex-col gap-2" :class="railCollapsed ? 'md:items-center' : 'sm:flex-row'">
                    <a
                        href="{{ route('front-desk') }}"
                        class="flex-1 min-h-11 inline-flex items-center justify-center rounded-full px-3 text-sm font-semibold {{ request()->routeIs('front-desk') ? 'bg-[var(--court)] text-white' : 'bg-[var(--paper)] text-[var(--ink)]' }}"
                    >
                        Front Desk
                    </a>
                    @if (auth()->user()?->isAdmin())
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="flex-1 min-h-11 inline-flex items-center justify-center rounded-full px-3 text-sm font-semibold {{ request()->routeIs('admin.*') ? 'bg-[var(--court)] text-white' : 'bg-[var(--paper)] text-[var(--ink)]' }}"
                        >
                            Admin
                        </a>
                    @endif
                </div>

                <nav class="flex-1 overflow-y-auto p-3 space-y-1">
                    <a href="{{ route('front-desk') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                        Today
                    </a>
                    <a href="{{ route('front-desk.calendar') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('front-desk.calendar') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                        Calendar
                    </a>
                    <a href="{{ route('front-desk.payments') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('front-desk.payments') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                        Payments
                    </a>
                    <a href="{{ route('front-desk.rentals') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('front-desk.rentals') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                        Rentals
                    </a>
                    <a href="{{ route('front-desk.customers') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('front-desk.customers') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                        Customers
                    </a>
                    <a href="{{ route('front-desk.open-play') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('front-desk.open-play') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                        Open Play
                    </a>
                    @if (auth()->user()?->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Overview
                        </a>
                        <a href="{{ route('admin.courts') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.courts') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Courts
                        </a>
                        <a href="{{ route('admin.hours') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.hours') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Hours &amp; Closures
                        </a>
                        <a href="{{ route('admin.pricing') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.pricing') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Pricing
                        </a>
                        <a href="{{ route('admin.rentals') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.rentals') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Rental Inventory
                        </a>
                        <a href="{{ route('admin.settings') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.settings') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Settings
                        </a>
                        <a href="{{ route('admin.staff') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.staff') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Staff
                        </a>
                        <a href="{{ route('admin.reports') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.reports') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Reports
                        </a>
                        <a href="{{ route('admin.audit-log') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.audit-log') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Audit Log
                        </a>
                        <a href="{{ route('admin.branding') }}" class="min-h-11 flex items-center rounded-xl px-3 text-sm font-medium {{ request()->routeIs('admin.branding') ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)] sm:hover:bg-[var(--paper)]' }}">
                            Site &amp; Branding
                        </a>
                    @endif
                </nav>
            </aside>

            <!-- Main Column -->
            <div class="flex flex-1 flex-col min-w-0">
                <header class="sticky top-0 z-30 border-b border-[var(--line)] bg-[var(--card)]/95 backdrop-blur px-3 py-2 sm:px-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 min-w-0">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="drawerOpen = !drawerOpen"
                                aria-controls="admin-drawer"
                                :aria-expanded="drawerOpen.toString()"
                                class="md:hidden min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl border border-[var(--line)] text-[var(--ink)]"
                                aria-label="Open navigation"
                            >
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="4" y1="6" x2="20" y2="6" />
                                    <line x1="4" y1="12" x2="20" y2="12" />
                                    <line x1="4" y1="18" x2="20" y2="18" />
                                </svg>
                            </button>

                            <div class="flex items-center gap-1">
                                <button type="button" @click="prevDay()" class="min-h-11 px-3 rounded-xl border border-[var(--line)] text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                    <span class="sr-only sm:not-sr-only">Previous day</span>
                                    Previous day
                                </button>
                                <button type="button" @click="today()" class="min-h-11 px-3 rounded-xl border border-[var(--line)] text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                    <span class="sr-only sm:not-sr-only">Today</span>
                                    Today
                                </button>
                                <button type="button" @click="nextDay()" class="min-h-11 px-3 rounded-xl border border-[var(--line)] text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                    <span class="sr-only sm:not-sr-only">Next day</span>
                                    Next day
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-1 items-center gap-2 min-w-0 max-w-md">
                            <input
                                type="search"
                                x-ref="searchInput"
                                class="min-h-11 w-full min-w-0 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                                placeholder="Search customer, phone, ref..."
                                aria-label="Global search"
                            >
                            <button type="button" @click="focusSearch()" class="min-h-11 px-4 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                <span class="sr-only sm:not-sr-only">Search</span>
                                Search
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="showToast('New booking ready')" class="min-h-11 px-4 rounded-full bg-[var(--court)] text-white text-sm font-semibold sm:hover:bg-[var(--court-dark)]">
                                <span class="sr-only sm:not-sr-only">New booking</span>
                                New booking
                            </button>
                            <button type="button" @click="showToast('No new notifications')" class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl border border-[var(--line)] text-[var(--ink)]" aria-label="Notifications">
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                </svg>
                            </button>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="min-h-11 px-3 rounded-xl border border-[var(--line)] text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                    Log out
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="flex-1 min-w-0 p-4 sm:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Toast with Undo -->
        <div
            role="status"
            aria-live="polite"
            x-show="toastOpen"
            x-cloak
            class="fixed bottom-4 right-4 left-4 sm:left-auto sm:w-96 z-50 flex items-center justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-lg"
        >
            <span class="text-sm font-medium text-[var(--ink)]" x-text="toastMessage"></span>
            <button
                type="button"
                @click="toastOpen = false"
                class="min-h-11 px-3 rounded-full bg-[var(--paper)] text-sm font-semibold text-[var(--court)]"
            >
                Undo
            </button>
        </div>

        @livewireScripts
    </body>
</html>