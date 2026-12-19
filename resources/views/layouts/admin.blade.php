@php
    $isFrontDeskArea = request()->routeIs('front-desk*');
    $isAdminArea = request()->routeIs('admin.*');
    $isCalendar = request()->routeIs('front-desk.calendar');

    $frontDeskLinks = [
        ['route' => 'front-desk', 'match' => 'front-desk', 'label' => 'Today', 'icon' => 'sun'],
        ['route' => 'front-desk.calendar', 'match' => 'front-desk.calendar', 'label' => 'Calendar', 'icon' => 'calendar'],
        ['route' => 'front-desk.payments', 'match' => 'front-desk.payments', 'label' => 'Payments', 'icon' => 'wallet'],
        ['route' => 'front-desk.rentals', 'match' => 'front-desk.rentals', 'label' => 'Rentals', 'icon' => 'package'],
        ['route' => 'front-desk.customers', 'match' => 'front-desk.customers', 'label' => 'Customers', 'icon' => 'users'],
        ['route' => 'front-desk.open-play', 'match' => 'front-desk.open-play', 'label' => 'Open Play', 'icon' => 'sparkles'],
    ];

    $adminLinks = [
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'Overview', 'icon' => 'grid'],
        ['route' => 'admin.courts', 'match' => 'admin.courts', 'label' => 'Courts', 'icon' => 'court'],
        ['route' => 'admin.hours', 'match' => 'admin.hours', 'label' => 'Hours & Closures', 'icon' => 'clock'],
        ['route' => 'admin.pricing', 'match' => 'admin.pricing', 'label' => 'Pricing', 'icon' => 'tag'],
        ['route' => 'admin.rentals', 'match' => 'admin.rentals', 'label' => 'Rental Inventory', 'icon' => 'box'],
        ['route' => 'admin.settings', 'match' => 'admin.settings', 'label' => 'Settings', 'icon' => 'sliders'],
        ['route' => 'admin.staff', 'match' => 'admin.staff', 'label' => 'Staff', 'icon' => 'shield'],
        ['route' => 'admin.reports', 'match' => 'admin.reports', 'label' => 'Reports', 'icon' => 'chart'],
        ['route' => 'admin.audit-log', 'match' => 'admin.audit-log', 'label' => 'Audit Log', 'icon' => 'list'],
        ['route' => 'admin.branding', 'match' => 'admin.branding', 'label' => 'Site & Branding', 'icon' => 'palette'],
        ['route' => 'admin.pages', 'match' => 'admin.pages', 'label' => 'Pages', 'icon' => 'list'],
    ];

    $brandVars = [];
    $brandThemeColor = '#0B192C';
    $brandTitle = 'Club';
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $branding = app(\App\Services\SiteSettingService::class)->all();
            if (trim((string) ($branding['venue_name'] ?? '')) !== '') {
                $brandTitle = trim((string) $branding['venue_name']);
            }
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['primary_color'] ?? '')) === 1) {
                $brandThemeColor = strtoupper((string) $branding['primary_color']);
                $brandVars[] = '--court: '.$brandThemeColor;
            }
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['accent_color'] ?? '')) === 1) {
                $brandVars[] = '--ball: '.strtoupper((string) $branding['accent_color']);
            }
        } elseif (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $venueSetting = trim((string) app(\App\Services\SettingService::class)->get('venue_name', ''));
            if ($venueSetting !== '') {
                $brandTitle = $venueSetting;
            }
        }
    } catch (\Throwable) {
        // Fallback when running view-only checks
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($brandVars !== []) style="{{ implode('; ', $brandVars) }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="{{ $brandThemeColor }}">
        <title>{{ $title ?? $brandTitle.' — Admin & Front Desk' }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body
        class="min-h-[100dvh] bg-[var(--mist)] text-[var(--ink)] antialiased overflow-x-clip font-sans"
        x-data="{
            drawerOpen: false,
            railCollapsed: false,
            toastOpen: false,
            toastMessage: '',
            toastHasUndo: false,
            toastTimer: null,
            globalSearch: '',
            showToast(msg, hasUndo = false) {
                this.toastMessage = msg;
                this.toastHasUndo = hasUndo;
                this.toastOpen = true;
                clearTimeout(this.toastTimer);
                if (!hasUndo) {
                    this.toastTimer = setTimeout(() => { this.toastOpen = false; }, 3500);
                }
            },
            focusSearch() {
                this.$refs.searchInput?.focus();
            },
            submitSearch() {
                const q = (this.globalSearch || '').trim();
                if (!q) {
                    this.focusSearch();
                    return;
                }
                window.location.href = @js(route('front-desk.calendar')) + '?search=' + encodeURIComponent(q);
            },
            triggerCalendarNav(action) {
                @if ($isCalendar)
                    window.dispatchEvent(new CustomEvent('pikolbol:calendar-action', { detail: { action } }));
                @else
                    if (action === 'new-booking') {
                        window.location.href = @js(route('front-desk.calendar', ['walkin' => 1]));
                    } else if (action === 'today') {
                        window.location.href = @js(route('front-desk.calendar'));
                    } else if (action === 'prev-day') {
                        window.location.href = @js(route('front-desk.calendar', ['day' => 'prev']));
                    } else if (action === 'next-day') {
                        window.location.href = @js(route('front-desk.calendar', ['day' => 'next']));
                    }
                @endif
            }
        }"
        @keydown.window="
            if ($event.key === 'Escape' && drawerOpen) { drawerOpen = false; return; }
            @if (! $isAdminArea)
                if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) return;
                if ($event.key === 'n' || $event.key === 'N') { $event.preventDefault(); triggerCalendarNav('new-booking'); }
                if ($event.key === '/') { $event.preventDefault(); focusSearch(); }
                if ($event.key === 't' || $event.key === 'T') { $event.preventDefault(); triggerCalendarNav('today'); }
                if ($event.key === 'ArrowLeft') { $event.preventDefault(); triggerCalendarNav('prev-day'); }
                if ($event.key === 'ArrowRight') { $event.preventDefault(); triggerCalendarNav('next-day'); }
            @endif
        "
    >
        <div class="flex min-h-[100dvh] min-w-0">
            <!-- Mobile drawer backdrop -->
            <div
                x-show="drawerOpen"
                x-cloak
                x-transition:enter="transition-opacity duration-200 ease-[var(--ease-out)]"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-150 ease-[var(--ease-out)]"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="drawerOpen = false"
                class="fixed inset-0 z-40 bg-black/50 backdrop-blur-[2px] md:hidden"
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
                class="fixed inset-y-0 left-0 z-50 flex h-[100dvh] w-72 max-w-[85vw] shrink-0 flex-col border-r border-[var(--line)] bg-[var(--card)] transition-transform duration-200 ease-[var(--ease-drawer)] md:sticky md:top-0"
            >
                <div
                    class="flex items-center justify-between border-b border-[var(--line)] min-h-16"
                    :class="railCollapsed ? 'px-4 md:px-2 md:justify-center' : 'px-4'"
                >
                    <a
                        href="{{ route('front-desk') }}"
                        class="min-h-11 flex items-center gap-2.5 min-w-0"
                        :class="railCollapsed ? 'md:justify-center md:w-11 md:gap-0' : ''"
                    >
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] font-[family-name:var(--font-display)] text-sm font-extrabold">{{ mb_strtoupper(mb_substr($brandTitle, 0, 1)) }}</span>
                        <span class="font-[family-name:var(--font-display)] text-lg font-extrabold tracking-tight text-[var(--ink)] truncate" :class="railCollapsed ? 'md:hidden' : ''">{{ $brandTitle }}</span>
                    </a>
                    <button
                        type="button"
                        @click="drawerOpen = false"
                        class="md:hidden h-11 w-11 shrink-0 inline-flex items-center justify-center rounded-xl text-[var(--ink)] sm:hover:bg-[var(--paper)]"
                        aria-label="Close navigation"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                    <button
                        type="button"
                        @click="railCollapsed = true"
                        x-show="!railCollapsed"
                        class="hidden md:inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-[var(--ink-soft)] sm:hover:bg-[var(--paper)]"
                        aria-label="Collapse sidebar"
                        title="Collapse sidebar"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <line x1="9" y1="4" x2="9" y2="20" />
                        </svg>
                    </button>
                </div>

                <!-- Collapsed Expand Toggle (desktop only, available to both Admin and Staff) -->
                <div x-show="railCollapsed" x-cloak class="hidden md:flex justify-center pt-2.5 pb-1">
                    <button
                        type="button"
                        @click="railCollapsed = false"
                        class="h-11 w-11 shrink-0 inline-flex items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--paper)] text-[var(--ink-soft)] sm:hover:border-[var(--court)] sm:hover:text-[var(--ink)]"
                        aria-label="Expand sidebar"
                        title="Expand sidebar"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6" />
                            <line x1="4" y1="12" x2="20" y2="12" />
                            <line x1="4" y1="18" x2="20" y2="18" />
                        </svg>
                    </button>
                </div>

                <!-- Workspace Toggle -->
                <div class="border-b border-[var(--line)]" :class="railCollapsed ? 'p-3 md:px-2.5 md:py-2.5' : 'p-3'">
                    <div
                        class="flex gap-1.5 rounded-full bg-[var(--mist)] p-1 border border-[var(--line)]"
                        :class="railCollapsed ? 'md:flex-col md:items-stretch md:rounded-2xl md:gap-1' : ''"
                    >
                        <a
                            href="{{ route('front-desk') }}"
                            title="Front Desk workspace"
                            :class="railCollapsed ? 'md:flex-none md:h-11 md:w-full md:px-0 md:rounded-xl' : 'flex-1 px-2.5 rounded-full'"
                            class="min-h-11 inline-flex items-center justify-center text-xs font-bold transition-colors duration-150 {{ $isFrontDeskArea ? 'bg-[var(--court)] text-white shadow-xs' : 'text-[var(--ink-soft)] sm:hover:text-[var(--ink)]' }}"
                        >
                            <span :class="railCollapsed ? 'md:hidden' : ''">Front Desk</span>
                            <span class="hidden" :class="railCollapsed ? 'md:inline' : ''">FD</span>
                        </a>
                        @if (auth()->user()?->isAdmin())
                            <a
                                href="{{ route('admin.dashboard') }}"
                                title="Admin workspace"
                                :class="railCollapsed ? 'md:flex-none md:h-11 md:w-full md:px-0 md:rounded-xl' : 'flex-1 px-2.5 rounded-full'"
                                class="min-h-11 inline-flex items-center justify-center text-xs font-bold transition-colors duration-150 {{ $isAdminArea ? 'bg-[var(--court)] text-white shadow-xs' : 'text-[var(--ink-soft)] sm:hover:text-[var(--ink)]' }}"
                            >
                                <span :class="railCollapsed ? 'md:hidden' : ''">Admin</span>
                                <span class="hidden" :class="railCollapsed ? 'md:inline' : ''">AD</span>
                            </a>
                        @endif
                    </div>
                </div>

                <nav aria-label="Workspace navigation" class="flex-1 overflow-y-auto overscroll-contain p-3 space-y-5">
                    <div class="space-y-1">
                        <p class="px-3 text-[11px] font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]" :class="railCollapsed ? 'md:sr-only' : ''">
                            Front Desk
                        </p>
                        @foreach ($frontDeskLinks as $item)
                            @php $active = request()->routeIs($item['match']); @endphp
                            <a
                                href="{{ route($item['route']) }}"
                                @click="drawerOpen = false"
                                title="{{ $item['label'] }}"
                                :class="railCollapsed ? 'md:justify-center md:px-0' : 'gap-2.5 px-3'"
                                class="min-h-11 flex items-center rounded-xl text-sm font-semibold transition-colors duration-150 {{ $active ? 'bg-[var(--court)] text-white shadow-xs' : 'text-[var(--ink)] sm:hover:bg-[var(--mist)]' }}"
                            >
                                @include('layouts.partials.admin-icon', ['icon' => $item['icon']])
                                <span class="truncate" :class="railCollapsed ? 'md:hidden' : ''">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>

                    @if (auth()->user()?->isAdmin())
                        <div class="space-y-1 border-t border-[var(--line)] pt-4">
                            <p class="px-3 text-[11px] font-bold uppercase tracking-[0.09em] text-[var(--ink-soft)]" :class="railCollapsed ? 'md:sr-only' : ''">
                                Club Admin
                            </p>
                            @foreach ($adminLinks as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a
                                    href="{{ route($item['route']) }}"
                                    @click="drawerOpen = false"
                                    title="{{ $item['label'] }}"
                                    :class="railCollapsed ? 'md:justify-center md:px-0' : 'gap-2.5 px-3'"
                                    class="min-h-11 flex items-center rounded-xl text-sm font-semibold transition-colors duration-150 {{ $active ? 'bg-[var(--court)] text-white shadow-xs' : 'text-[var(--ink)] sm:hover:bg-[var(--mist)]' }}"
                                >
                                    @include('layouts.partials.admin-icon', ['icon' => $item['icon']])
                                    <span class="truncate" :class="railCollapsed ? 'md:hidden' : ''">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </nav>

                <div class="border-t border-[var(--line)] p-3 space-y-2">
                    <div class="flex items-center gap-2.5 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-2.5 py-2" :class="railCollapsed ? 'md:justify-center md:px-0 md:border-0 md:bg-transparent md:py-0' : ''">
                        <a
                            href="{{ route('admin.profile') }}"
                            title="My Profile"
                            aria-label="My Profile"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-bold overflow-hidden ring-1 ring-black/5"
                        >
                            @if (auth()->user()?->avatarUrl())
                                <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" class="h-9 w-9 rounded-full object-cover">
                            @else
                                {{ mb_strtoupper(mb_substr((string) auth()->user()?->name, 0, 1)) }}
                            @endif
                        </a>
                        <div class="min-w-0 flex-1" :class="railCollapsed ? 'md:hidden' : ''">
                            <p class="text-xs font-bold text-[var(--ink)] truncate">{{ auth()->user()?->name }}</p>
                            <p class="text-[11px] font-medium text-[var(--ink-soft)] truncate">
                                {{ auth()->user()?->isAdmin() ? 'Admin' : 'Staff' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5" :class="railCollapsed ? 'md:hidden' : ''">
                        <a href="{{ route('admin.profile') }}" class="min-h-11 flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] {{ request()->routeIs('admin.profile') ? 'border-[var(--court)] bg-[var(--mist)]' : '' }}">
                            <span>My Profile</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('home') }}" class="min-h-11 flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)]">
                            <span>View player site</span>
                            <span aria-hidden="true">&nearr;</span>
                        </a>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            aria-label="Log out"
                            title="Log out"
                            :class="railCollapsed ? 'md:justify-center md:px-0' : 'justify-between px-3'"
                            class="min-h-11 w-full flex items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--card)] text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--clay)] sm:hover:text-[var(--clay-ink)] active:scale-[0.98] transition-[transform,border-color,color] duration-150"
                        >
                            <span :class="railCollapsed ? 'md:hidden' : ''">Log out</span>
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Main Column -->
            <div class="flex flex-1 flex-col min-w-0">
                <header
                    class="sticky top-0 z-30 border-b border-[var(--line)] chrome-translucent px-3 py-2 sm:px-5"
                    style="padding-top: max(0.5rem, env(safe-area-inset-top));"
                >
                    <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between lg:gap-4 min-w-0 w-full">
                        <div class="flex flex-1 items-center justify-between gap-2 sm:gap-4 min-w-0">
                            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                                <button
                                    type="button"
                                    @click="drawerOpen = !drawerOpen"
                                    aria-controls="admin-drawer"
                                    :aria-expanded="drawerOpen.toString()"
                                    class="md:hidden min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-xl border border-[var(--line)] text-[var(--ink)]"
                                    aria-label="Open navigation"
                                >
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="4" y1="6" x2="20" y2="6" />
                                        <line x1="4" y1="12" x2="20" y2="12" />
                                        <line x1="4" y1="18" x2="20" y2="18" />
                                    </svg>
                                </button>

                                <span class="md:hidden font-[family-name:var(--font-display)] text-sm font-extrabold tracking-tight text-[var(--ink)] truncate min-w-0">
                                    {{ $brandTitle }}
                                </span>

                                @if (! $isAdminArea)
                                    <div class="hidden sm:inline-flex items-center rounded-xl border border-[var(--line)] bg-[var(--paper)] p-0.5 shrink-0">
                                        <button
                                            type="button"
                                            @click="triggerCalendarNav('prev-day')"
                                            aria-label="Previous day"
                                            class="min-h-11 min-w-11 px-2.5 rounded-lg text-xs sm:text-sm font-semibold text-[var(--ink)] inline-flex items-center justify-center gap-1 sm:hover:bg-[var(--card)]"
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                                            <span class="sr-only xl:not-sr-only">Previous day</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="triggerCalendarNav('today')"
                                            class="min-h-11 px-3 rounded-lg text-xs sm:text-sm font-bold text-[var(--ink)] inline-flex items-center justify-center sm:hover:bg-[var(--card)]"
                                        >
                                            Today
                                        </button>
                                        <button
                                            type="button"
                                            @click="triggerCalendarNav('next-day')"
                                            aria-label="Next day"
                                            class="min-h-11 min-w-11 px-2.5 rounded-lg text-xs sm:text-sm font-semibold text-[var(--ink)] inline-flex items-center justify-center gap-1 sm:hover:bg-[var(--card)]"
                                        >
                                            <span class="sr-only xl:not-sr-only">Next day</span>
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 shrink-0 lg:order-3">
                                <button
                                    type="button"
                                    @click="triggerCalendarNav('new-booking')"
                                    class="min-h-11 px-3 sm:px-4 rounded-full bg-[var(--court)] text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 whitespace-nowrap sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150 shrink-0"
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                                    <span class="hidden sm:inline">New booking</span>
                                    <span class="sm:hidden">New</span>
                                </button>
                                <a
                                    href="{{ route('front-desk.payments') }}"
                                    class="min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-xl border border-[var(--line)] text-[var(--ink)] sm:hover:bg-[var(--paper)] active:scale-95 transition-[transform,background-color] duration-150"
                                    aria-label="Payments queue"
                                    title="Payments queue"
                                >
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                                        <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                    </svg>
                                </a>
                            </div>
                        </div>

                        @if (! $isAdminArea)
                            <div class="flex flex-1 flex-wrap sm:flex-nowrap items-center gap-1.5 min-w-0 lg:max-w-sm lg:mx-2 lg:order-2">
                                <div class="inline-flex sm:hidden items-center rounded-xl border border-[var(--line)] bg-[var(--paper)] p-0.5 shrink-0">
                                    <button type="button" @click="triggerCalendarNav('prev-day')" aria-label="Previous day mobile" class="min-h-11 min-w-11 rounded-lg text-sm font-semibold text-[var(--ink)] inline-flex items-center justify-center">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                                    </button>
                                    <button type="button" @click="triggerCalendarNav('today')" class="min-h-11 px-2.5 rounded-lg text-xs font-bold text-[var(--ink)] inline-flex items-center justify-center">
                                        Today
                                    </button>
                                    <button type="button" @click="triggerCalendarNav('next-day')" aria-label="Next day mobile" class="min-h-11 min-w-11 rounded-lg text-sm font-semibold text-[var(--ink)] inline-flex items-center justify-center">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                                    </button>
                                </div>

                                <form @submit.prevent="submitSearch()" class="flex flex-1 items-center gap-1.5 min-w-0">
                                    <input
                                        type="search"
                                        x-ref="searchInput"
                                        x-model="globalSearch"
                                        class="min-h-11 w-full min-w-0 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                                        placeholder="Search customer, phone, ref..."
                                        aria-label="Global search"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-11 shrink-0 px-3.5 rounded-xl border border-[var(--line)] bg-[var(--card)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]"
                                    >
                                        Search
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </header>

                <main class="flex-1 min-w-0 p-3 sm:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Toast with Undo / Dismiss -->
        <div
            role="status"
            aria-live="polite"
            x-show="toastOpen"
            x-cloak
            x-transition:enter="transition-[transform,opacity] duration-200 ease-[var(--ease-out)]"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition-[transform,opacity] duration-150 ease-[var(--ease-out)]"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="fixed bottom-4 right-4 left-4 sm:left-auto sm:w-96 z-50 flex items-center justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 shadow-lg"
            style="margin-bottom: env(safe-area-inset-bottom);"
        >
            <span class="text-sm font-medium text-[var(--ink)] min-w-0 truncate" x-text="toastMessage"></span>
            <button
                type="button"
                @click="toastOpen = false"
                class="min-h-11 shrink-0 px-3.5 rounded-full bg-[var(--paper)] border border-[var(--line)] text-sm font-semibold text-[var(--court)]"
            >
                <span x-show="toastHasUndo">Undo</span>
                <span x-show="!toastHasUndo">Dismiss</span>
            </button>
        </div>

        @livewireScripts
    </body>
</html>
