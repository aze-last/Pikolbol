@php
    $branding = [
        'venue_name' => 'Pickleball Club',
        'product_name' => 'Pikolbol',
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

    $heroSection = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('page_sections')) {
            $heroSection = app(\App\Services\PageSectionService::class)->published('hero');
        }
    } catch (\Throwable) {
        // Fallback for unmigrated smoke checks
    }

    $venueTitle = ($branding['venue_name'] ?? '') !== '' ? $branding['venue_name'] : 'Pickleball Club';
    $productName = ($branding['product_name'] ?? '') !== '' ? $branding['product_name'] : 'Pikolbol';
    $announcement = array_key_exists('announcement', $heroSection)
        ? trim((string) $heroSection['announcement'])
        : trim((string) ($branding['announcement_banner'] ?? ''));
    $footerAddress = 'Metro Manila';
    $footerContact = '+63 917 000 0001';
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $settingSvc = app(\App\Services\SettingService::class);
            $addr = trim((string) $settingSvc->get('venue_address', 'Metro Manila'));
            $contact = trim((string) $settingSvc->get('venue_contact', '+63 917 000 0001'));
            if ($addr !== '') {
                $footerAddress = $addr;
            }
            if ($contact !== '') {
                $footerContact = $contact;
            }
        }
    } catch (\Throwable) {
        // Fallback when running view-only smoke tests
    }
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
        @if (! empty($robotsMeta))
            <meta name="robots" content="{{ $robotsMeta }}">
        @endif
        <meta name="theme-color" content="#0B192C">
        <meta name="description" content="{{ $metaDescription ?? 'Book pickleball courts in 2 taps, join Open Play mixers, and check in with your instant QR pass.' }}">
        <meta property="og:image" content="{{ url('/images/landing/hero-courts.webp') }}">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <title>{{ $title ?? 'Court Booking | '.$venueTitle }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body
        class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip font-sans pb-[env(safe-area-inset-bottom)]"
        x-data="{ mobileMenuOpen: false }"
        @keydown.escape.window="mobileMenuOpen = false"
        x-effect="document.body.style.overflow = mobileMenuOpen ? 'hidden' : ''"
    >
        @if ($announcement !== '')
            <div role="region" aria-label="Club announcement" class="bg-[var(--court)] text-white text-xs sm:text-sm font-medium px-4 py-2 text-center">
                <p class="max-w-5xl mx-auto truncate">{{ $announcement }}</p>
            </div>
        @endif

        <header
            class="border-b border-[var(--line)] bg-[var(--paper)]/92 backdrop-blur-md sticky top-0 z-40"
            style="padding-top: env(safe-area-inset-top);"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between min-h-14 md:min-h-16 gap-2.5">
                <div class="flex items-center gap-2 min-w-0">
                    {{-- Mobile Left Hamburger (< md) --}}
                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        aria-controls="customer-mobile-drawer"
                        :aria-expanded="mobileMenuOpen.toString()"
                        aria-label="Open navigation menu"
                        class="md:hidden min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--card)] text-[var(--ink)] active:scale-95 transition-transform duration-150"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6" />
                            <line x1="4" y1="12" x2="20" y2="12" />
                            <line x1="4" y1="18" x2="20" y2="18" />
                        </svg>
                    </button>

                    <a href="{{ route('home') }}" class="min-h-11 md:min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-lg md:text-2xl font-extrabold tracking-tight text-[var(--ink)] min-w-0">
                        @if (($branding['logo_path'] ?? '') !== '')
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($branding['logo_path']) }}" alt="{{ $venueTitle }} logo" class="h-8 w-8 md:h-9 md:w-9 rounded-full object-cover border border-[var(--line)] shrink-0">
                        @else
                            <span class="inline-flex h-8 w-8 md:h-9 md:w-9 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs md:text-sm font-extrabold shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                        @endif
                        <span class="truncate max-w-[10.5rem] sm:max-w-none">{{ $venueTitle }}</span>
                    </a>
                </div>

                {{-- Desktop Navigation (md+) — unchanged --}}
                <nav aria-label="Customer navigation" class="hidden md:flex items-center gap-1.5">
                    @auth
                        <a
                            href="{{ route('customer.dashboard') }}"
                            class="min-h-12 inline-flex items-center px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('customer.dashboard') ? 'bg-[var(--ball)] text-[var(--ink)] font-bold' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Home
                        </a>
                    @endauth
                    <a
                        href="{{ route('customer.book') }}"
                        class="min-h-12 inline-flex items-center px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('customer.book') ? 'bg-[var(--ball)] text-[var(--ink)] font-bold' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                    >
                        Book
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                        <a
                            href="{{ route('customer.open-play') }}"
                            class="min-h-12 inline-flex items-center px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('customer.open-play') ? 'bg-[var(--ball)] text-[var(--ink)] font-bold' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Open Play
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a
                            href="{{ route('customer.find') }}"
                            class="min-h-12 inline-flex items-center px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('customer.find') ? 'bg-[var(--ball)] text-[var(--ink)] font-bold' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Find booking
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                        <a
                            href="{{ route('customer.venue') }}"
                            class="min-h-12 inline-flex items-center px-4 rounded-full text-sm font-semibold whitespace-nowrap transition-colors duration-150 {{ request()->routeIs('customer.venue') ? 'bg-[var(--ball)] text-[var(--ink)] font-bold' : 'text-[var(--ink)] sm:hover:bg-black/5' }}"
                        >
                            Venue
                        </a>
                    @endif

                    @auth
                        @if (auth()->user()->isStaffOrAdmin())
                            <a href="{{ route('front-desk') }}" class="min-h-12 inline-flex items-center px-5 rounded-full bg-[var(--court-dark)] text-white text-sm font-bold whitespace-nowrap sm:hover:bg-[var(--court)] transition-colors duration-150">
                                Front Desk
                            </a>
                        @elseif (\Illuminate\Support\Facades\Route::has('customer.profile'))
                            <a href="{{ route('customer.profile') }}" class="min-h-12 inline-flex items-center px-5 rounded-full bg-[var(--court-dark)] text-white text-sm font-bold whitespace-nowrap sm:hover:bg-[var(--court)] transition-colors duration-150">
                                Profile
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center px-5 rounded-full bg-[var(--court-dark)] text-white text-sm font-bold whitespace-nowrap sm:hover:bg-[var(--court)] transition-colors duration-150">
                            Log in
                        </a>
                    @endauth
                </nav>

                {{-- Mobile Right Quick Action (< md) --}}
                <div class="flex md:hidden items-center shrink-0">
                    @if (! request()->routeIs('customer.book'))
                        <a href="{{ route('customer.book') }}" class="min-h-11 inline-flex items-center rounded-full bg-[var(--ball)] px-4 text-xs font-extrabold text-[var(--ink)] whitespace-nowrap">
                            Book
                        </a>
                    @elseif (\Illuminate\Support\Facades\Route::has('customer.find'))
                        <a href="{{ route('customer.find') }}" class="min-h-11 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--card)] px-3.5 text-xs font-bold text-[var(--ink)] whitespace-nowrap">
                            My pass
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Mobile Slide-Over Left Drawer (< md) — outside <header> so fixed positioning never clips --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition-opacity duration-200 ease-[var(--ease-out)] motion-reduce:transition-none"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileMenuOpen = false"
            class="fixed inset-0 bg-black/40 z-40 md:hidden"
            aria-hidden="true"
        ></div>

        <aside
            id="customer-mobile-drawer"
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition-transform duration-200 ease-[var(--ease-out)] motion-reduce:transition-none"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition-transform duration-150 ease-[var(--ease-out)] motion-reduce:transition-none"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            role="dialog"
            aria-modal="true"
            aria-label="Mobile navigation"
            class="fixed inset-y-0 left-0 w-72 max-w-[85vw] h-[100dvh] z-50 md:hidden flex flex-col bg-[var(--card)] border-r border-[var(--line)] shadow-2xl"
            style="padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom);"
        >
            <div class="flex items-center justify-between gap-2 px-4 min-h-14 border-b border-[var(--line)]">
                <a href="{{ route('home') }}" @click="mobileMenuOpen = false" class="min-h-11 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-lg font-extrabold tracking-tight text-[var(--ink)] min-w-0">
                    @if (($branding['logo_path'] ?? '') !== '')
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($branding['logo_path']) }}" alt="{{ $venueTitle }} logo" class="h-8 w-8 rounded-full object-cover border border-[var(--line)] shrink-0">
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                    @endif
                    <span class="truncate">{{ $venueTitle }}</span>
                </a>
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    aria-label="Close navigation menu"
                    class="min-h-11 min-w-11 shrink-0 inline-flex items-center justify-center rounded-xl border border-[var(--line)] text-[var(--ink)] active:scale-95"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile menu links" class="flex-1 overflow-y-auto overscroll-contain p-3 space-y-1.5">
                @auth
                    <a href="{{ route('customer.dashboard') }}" @click="mobileMenuOpen = false" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-sm font-bold {{ request()->routeIs('customer.dashboard') ? 'bg-[var(--mist)] text-[var(--court)]' : 'text-[var(--ink)]' }}">
                        <span>Home</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endauth
                <a href="{{ route('customer.book') }}" @click="mobileMenuOpen = false" class="min-h-12 flex items-center justify-between rounded-xl bg-[var(--ball)] px-4 text-sm font-extrabold text-[var(--ink)]">
                    <span>Book a court</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                    <a href="{{ route('customer.open-play') }}" @click="mobileMenuOpen = false" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-sm font-semibold {{ request()->routeIs('customer.open-play') ? 'bg-[var(--mist)] font-bold text-[var(--court)]' : 'text-[var(--ink)]' }}">
                        <span>Open Play</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                    <a href="{{ route('customer.find') }}" @click="mobileMenuOpen = false" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-sm font-semibold {{ request()->routeIs('customer.find') ? 'bg-[var(--mist)] font-bold text-[var(--court)]' : 'text-[var(--ink)]' }}">
                        <span>Find my booking</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
                @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                    <a href="{{ route('customer.venue') }}" @click="mobileMenuOpen = false" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-sm font-semibold {{ request()->routeIs('customer.venue') ? 'bg-[var(--mist)] font-bold text-[var(--court)]' : 'text-[var(--ink)]' }}">
                        <span>Venue &amp; hours</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
            </nav>

            <div class="mt-auto border-t border-[var(--line)] p-3">
                @auth
                    @if (auth()->user()->isStaffOrAdmin())
                        <a href="{{ route('front-desk') }}" @click="mobileMenuOpen = false" class="min-h-11 flex items-center justify-between rounded-xl px-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)]">
                            <span>Open Front Desk</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @elseif (\Illuminate\Support\Facades\Route::has('customer.profile'))
                        <a href="{{ route('customer.profile') }}" @click="mobileMenuOpen = false" class="min-h-11 flex items-center justify-between rounded-xl px-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)]">
                            <span>My Profile</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" @click="mobileMenuOpen = false" class="min-h-11 flex items-center justify-between rounded-xl px-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--ink)]">
                        <span>Log in</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endauth
            </div>
        </aside>

        <main class="max-w-7xl mx-auto px-5 sm:px-8 lg:px-10 pt-6 pb-28 sm:pt-8 sm:pb-14 min-w-0">
            {{ $slot }}
        </main>

        <footer class="bg-[var(--court)] text-white pt-14 pb-24 sm:pb-10 mt-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-8 md:gap-10 pb-12 border-b border-white/15">
                <div class="sm:col-span-2 md:col-span-4 space-y-4 min-w-0">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-white min-h-12">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--ball)] text-[var(--ink)] text-xs font-extrabold shrink-0">P</span>
                        <span class="truncate">{{ $venueTitle }}</span>
                    </a>
                    <p class="text-xs sm:text-sm text-white/80 max-w-xs leading-relaxed">
                        Live court holds, Open Play mixers, gear rentals, and instant QR passes built for Philippine pickleball clubs.
                    </p>
                    <div class="flex items-center gap-2.5 pt-1">
                        @foreach (['Facebook', 'X', 'Instagram', 'YouTube'] as $social)
                            <a
                                href="{{ \Illuminate\Support\Facades\Route::has('customer.venue') ? route('customer.venue') : route('home') }}"
                                aria-label="{{ $social }}"
                                class="min-h-12 min-w-12 inline-flex items-center justify-center rounded-full border border-white/20 bg-white/5 text-white/90 sm:hover:bg-white/15 transition-colors duration-150"
                            >
                                @if ($social === 'Facebook')
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.4l.6-3H13v-1.5c0-.28.22-.5.5-.5Z"/></svg>
                                @elseif ($social === 'X')
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                @elseif ($social === 'Instagram')
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                                @else
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.58 7.19a2.5 2.5 0 0 0-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42a2.5 2.5 0 0 0-1.76 1.77C2 8.77 2 12 2 12s0 3.23.42 4.81a2.5 2.5 0 0 0 1.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 0 0 1.76-1.77C22 15.23 22 12 22 12s0-3.23-.42-4.81ZM10 15V9l5.2 3L10 15Z"/></svg>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="md:col-span-2 space-y-1 text-xs sm:text-sm">
                    <p class="text-white/70 font-bold uppercase tracking-[0.08em] text-[11px] mb-2">Menu</p>
                    <ul class="space-y-0.5">
                        <li><a href="{{ route('home') }}" class="min-h-12 min-w-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Home</a></li>
                        <li><a href="{{ route('home') }}#amenities" class="min-h-12 min-w-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Facilities</a></li>
                        <li><a href="{{ route('home') }}#faq" class="min-h-12 min-w-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">FAQ</a></li>
                    </ul>
                </div>

                <div class="md:col-span-2 space-y-1 text-xs sm:text-sm">
                    <p class="text-white/70 font-bold uppercase tracking-[0.08em] text-[11px] mb-2">Services</p>
                    <ul class="space-y-0.5">
                        <li><a href="{{ route('customer.book') }}#book-slots" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Court Booking</a></li>
                        @if (\Illuminate\Support\Facades\Route::has('customer.open-play'))
                            <li><a href="{{ route('customer.open-play') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Open Play</a></li>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('customer.find'))
                            <li><a href="{{ route('customer.find') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Find my booking</a></li>
                        @endif
                    </ul>
                </div>

                <div class="md:col-span-2 space-y-1 text-xs sm:text-sm">
                    <p class="text-white/70 font-bold uppercase tracking-[0.08em] text-[11px] mb-2">Additional</p>
                    <ul class="space-y-0.5">
                        @if (\Illuminate\Support\Facades\Route::has('customer.venue'))
                            <li><a href="{{ route('customer.venue') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Venue &amp; Hours</a></li>
                        @endif
                        <li><a href="{{ route('legal.privacy') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Privacy Policy</a></li>
                        <li><a href="{{ route('legal.terms') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Terms &amp; Rules</a></li>
                        <li><a href="{{ route('login') }}" class="min-h-12 inline-flex items-center text-white/90 sm:hover:text-[var(--ball)]">Member Login</a></li>
                    </ul>
                </div>

                <div class="md:col-span-2 space-y-2.5 text-xs sm:text-sm text-white/85 min-w-0">
                    <p class="text-white/70 font-bold uppercase tracking-[0.08em] text-[11px] mb-2">More</p>
                    <p class="break-words">{{ $footerAddress }}</p>
                    <p class="tabular-nums">Mon&ndash;Sun: 6:00 AM &ndash; 10:00 PM</p>
                    <p class="tabular-nums break-all">{{ $footerContact }}</p>
                </div>
            </div>

            {{-- Copyright Bar --}}
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/75">
                <p class="tabular-nums">&copy; {{ date('Y') }} {{ $venueTitle }}. All rights reserved.</p>
                <p>Powered by {{ $productName }}</p>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
