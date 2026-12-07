@php
    $branding = [
        'venue_name' => 'Pikolbol',
        'announcement_banner' => '',
        'primary_color' => '',
        'accent_color' => '',
        'logo_path' => '',
    ];

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $branding = app(\App\Services\SiteSettingService::class)->all();
        }
    } catch (\Throwable) {
        // Fallback for unmigrated landing smoke checks
    }

    $venueTitle = ($branding['venue_name'] ?? '') !== '' ? $branding['venue_name'] : 'Pikolbol';
    $announcement = trim((string) ($branding['announcement_banner'] ?? ''));
    $customVars = [];
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['primary_color'] ?? '')) === 1) {
        $customVars[] = '--court: '.strtoupper((string) $branding['primary_color']);
    }
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['accent_color'] ?? '')) === 1) {
        $customVars[] = '--ball: '.strtoupper((string) $branding['accent_color']);
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($customVars !== []) style="{{ implode('; ', $customVars) }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0E5A44">
        <title>{{ $title ?? $venueTitle.' — Court Booking' }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip font-sans pb-[env(safe-area-inset-bottom)]">
        @if ($announcement !== '')
            <div class="bg-[var(--court-dark)] text-white text-xs sm:text-sm font-medium px-4 py-2 text-center">
                <p class="max-w-5xl mx-auto truncate">{{ $announcement }}</p>
            </div>
        @endif

        <header
            class="border-b border-[var(--line)] bg-[var(--card)]/95 backdrop-blur sticky top-0 z-40"
            style="padding-top: env(safe-area-inset-top);"
        >
            <div class="max-w-5xl mx-auto px-4 flex items-center justify-between min-h-16 gap-2">
                <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--court)] shrink-0">
                    @if (($branding['logo_path'] ?? '') !== '')
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($branding['logo_path']) }}" alt="{{ $venueTitle }} logo" class="h-8 w-8 rounded-full object-cover border border-[var(--line)]">
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--ball)] text-[var(--ink)] text-sm font-extrabold">P</span>
                    @endif
                    <span>{{ $venueTitle }}</span>
                </a>

                <nav aria-label="Customer navigation" class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar">
                    <a
                        href="{{ route('home') }}"
                        class="min-h-12 inline-flex items-center px-3 sm:px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('home') ? 'bg-[var(--ball)] text-[var(--ink)]' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                    >
                        Book
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="min-h-12 inline-flex items-center px-3 sm:px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('customer.open-play') ? 'bg-[var(--ball)] text-[var(--ink)]' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Open Play
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a
                            href="{{ route('customer.find') }}"
                            class="min-h-12 inline-flex items-center px-3 sm:px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('customer.find') ? 'bg-[var(--ball)] text-[var(--ink)]' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Find booking
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                        <a
                            href="{{ route('customer.venue') }}"
                            class="min-h-12 inline-flex items-center px-3 sm:px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('customer.venue') ? 'bg-[var(--ball)] text-[var(--ink)]' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Venue
                        </a>
                    @endif

                    @auth
                        @if (auth()->user()->isStaffOrAdmin())
                            <a href="{{ route('front-desk') }}" class="min-h-12 inline-flex items-center px-4 rounded-full bg-[var(--court)] text-white text-sm font-semibold whitespace-nowrap sm:hover:bg-[var(--court-dark)] transition-colors">
                                Open Front Desk
                            </a>
                        @elseif (\Illuminate\Support\Facades\Route::has('customer.profile'))
                            <a href="{{ route('customer.profile') }}" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] text-sm font-semibold whitespace-nowrap text-[var(--ink)] sm:hover:bg-black/5 transition-colors">
                                Profile
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center px-4 rounded-full border border-[var(--line)] text-sm font-semibold whitespace-nowrap text-[var(--ink)] sm:hover:bg-black/5 transition-colors">
                            Log in
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="max-w-5xl mx-auto px-4 pt-5 pb-28 sm:py-8 min-w-0">
            {{ $slot }}
        </main>

        <footer class="max-w-5xl mx-auto px-4 pt-2 pb-24 sm:pb-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-4 rounded-2xl bg-[var(--court-dark)] text-white p-6 flex flex-col justify-between gap-5 min-w-0">
                    <div class="space-y-2">
                        <p class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-tight text-white truncate">{{ $venueTitle }}</p>
                        <p class="text-sm text-white/85 leading-relaxed">
                            Live court holds, Open Play mixers, and instant QR passes built for Philippine pickleball clubs.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/15">
                        <span class="inline-flex items-center rounded-full bg-[var(--ball)] px-3 py-1 text-xs font-extrabold text-[var(--ink)]">
                            Laro tayo!
                        </span>
                        <span class="text-xs text-white/75 tabular-nums">&copy; {{ date('Y') }} {{ $venueTitle }}</span>
                    </div>
                </div>

                <div class="lg:col-span-8 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-6 flex flex-col justify-between gap-6 min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-sm">
                        <div class="space-y-1">
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Play</p>
                            <ul class="space-y-1">
                                <li><a href="{{ route('home') }}" class="inline-flex min-h-12 items-center font-semibold text-[var(--ink)] sm:hover:text-[var(--court)]">Book a court</a></li>
                                @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                                    <li><a href="{{ route('customer.open-play') }}" class="inline-flex min-h-12 items-center font-semibold text-[var(--ink)] sm:hover:text-[var(--court)]">Open Play board</a></li>
                                @endif
                            </ul>
                        </div>

                        <div class="space-y-1">
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Manage &amp; Info</p>
                            <ul class="space-y-1">
                                @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                                    <li><a href="{{ route('customer.find') }}" class="inline-flex min-h-12 items-center font-semibold text-[var(--ink)] sm:hover:text-[var(--court)]">Find my booking</a></li>
                                @endif
                                @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                                    <li><a href="{{ route('customer.venue') }}" class="inline-flex min-h-12 items-center font-semibold text-[var(--ink)] sm:hover:text-[var(--court)]">Venue &amp; Hours</a></li>
                                @endif
                            </ul>
                        </div>

                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-[var(--court)]">Quick Reserve</p>
                            <p class="text-xs text-[var(--ink-soft)] leading-relaxed">
                                Reserve a court slot in two taps or check active drop-in rotations anytime.
                            </p>
                            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white transition-[transform,background-color] duration-150 sm:hover:bg-[var(--court-dark)] active:scale-[0.97]">
                                Book a court
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
