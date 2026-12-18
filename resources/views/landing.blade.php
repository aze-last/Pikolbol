@php
    $branding = [
        'venue_name' => 'Pickleball Club',
        'product_name' => 'Pikolbol',
        'hero_headline' => '',
        'hero_subtitle' => 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.',
        'announcement_banner' => '',
        'primary_color' => '',
        'accent_color' => '',
        'logo_path' => '',
        'hero_image_path' => '',
    ];
    $venueAddress = 'Metro Manila';
    $holdMinutes = 30;
    $cancelCutoffHours = 2;
    $paddlePricePesos = 50;
    $paddleBlockMinutes = 60;
    $totalCourts = 4;
    $indoorCourts = 2;
    $outdoorCourts = 2;
    $courtsFreeNow = 4;
    $courtPriceFromPesos = 300;
    $nextOpenSlotLabel = 'Open daily';

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $branding = array_merge($branding, app(\App\Services\SiteSettingService::class)->all());
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $settingSvc = app(\App\Services\SettingService::class);
            $addr = trim((string) $settingSvc->get('venue_address', $venueAddress));
            if ($addr !== '') {
                $venueAddress = $addr;
            }
            $holdMinutes = max(5, $settingSvc->getInt('payment_hold_minutes', 30));
            $cancelCutoffHours = max(0, $settingSvc->getInt('cancel_cutoff_hours', 2));
            $courtPriceFromPesos = max(1, (int) round($settingSvc->getInt('default_price_per_hour_centavos', 30000) / 100));
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('courts')) {
            $activeCourts = \App\Models\Court::query()->where('is_active', true)->get(['id', 'type']);
            if ($activeCourts->isNotEmpty()) {
                $totalCourts = $activeCourts->count();
                $indoorCourts = $activeCourts->filter(fn ($c): bool => $c->type === \App\Enums\CourtType::Indoor)->count();
                $outdoorCourts = $activeCourts->filter(fn ($c): bool => $c->type === \App\Enums\CourtType::Outdoor)->count();
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
                $nowUtc = \Carbon\CarbonImmutable::now('UTC');
                $courtsInUse = \App\Models\Booking::query()
                    ->whereIn('status', [\App\Enums\BookingStatus::Confirmed, \App\Enums\BookingStatus::CheckedIn])
                    ->where('start_at', '<=', $nowUtc)
                    ->where('end_at', '>', $nowUtc)
                    ->distinct('court_id')
                    ->count('court_id');
                $courtsFreeNow = max(0, $totalCourts - $courtsInUse);
            } else {
                $courtsFreeNow = $totalCourts;
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('operating_hours') && \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $todayManila = \Carbon\CarbonImmutable::now('Asia/Manila')->startOfDay();
            $minDuration = max(30, app(\App\Services\SettingService::class)->getInt('min_booking_minutes', 60));
            $availabilitySvc = app(\App\Services\CustomerAvailabilityService::class);
            $todayAvail = $availabilitySvc->dayAvailability($todayManila->format('Y-m-d'), $minDuration);
            if (($todayAvail['first_available']['label'] ?? null) !== null) {
                $nextOpenSlotLabel = 'Today, '.$todayAvail['first_available']['label'];
            } else {
                $tomorrowAvail = $availabilitySvc->dayAvailability($todayManila->addDay()->format('Y-m-d'), $minDuration);
                if (($tomorrowAvail['first_available']['label'] ?? null) !== null) {
                    $nextOpenSlotLabel = 'Tomorrow, '.$tomorrowAvail['first_available']['label'];
                }
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('rental_items')) {
            $paddle = \App\Models\RentalItem::query()
                ->where('is_active', true)
                ->orderBy('price_per_block_centavos')
                ->first();
            if ($paddle !== null) {
                $paddlePricePesos = (int) round($paddle->price_per_block_centavos / 100);
                $paddleBlockMinutes = max(15, (int) $paddle->block_minutes);
            }
        }
    } catch (\Throwable) {
        // Fallback when running view-only smoke checks
    }

    $addressParts = array_values(array_filter(array_map('trim', explode(',', $venueAddress))));
    $venueCity = $addressParts !== [] ? end($addressParts) : $venueAddress;
    $venueTitle = trim((string) ($branding['venue_name'] ?? '')) !== '' ? $branding['venue_name'] : 'Pickleball Club';
    $productName = trim((string) ($branding['product_name'] ?? '')) !== '' ? $branding['product_name'] : 'Pikolbol';

    $pageSvc = app(\App\Services\PageSectionService::class);
    $heroSection = $pageSvc->published('hero');
    $ctaSection = $pageSvc->published('cta');
    $gallerySection = $pageSvc->published('gallery');

    $defaultHeroHeadline = "Laro tayo! {$venueCity}'s modern social pickleball club.";
    $heroHeadline = trim((string) ($heroSection['headline'] ?? '')) !== ''
        ? $heroSection['headline']
        : (trim((string) ($branding['hero_headline'] ?? '')) !== '' ? $branding['hero_headline'] : $defaultHeroHeadline);
    $heroSubtitle = trim((string) ($heroSection['subtitle'] ?? '')) !== ''
        ? $heroSection['subtitle']
        : (trim((string) ($branding['hero_subtitle'] ?? '')) !== '' ? $branding['hero_subtitle'] : 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.');
    $announcement = array_key_exists('announcement', $heroSection)
        ? trim((string) $heroSection['announcement'])
        : trim((string) ($branding['announcement_banner'] ?? ''));
    $logoUrl = ($branding['logo_path'] ?? '') !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($branding['logo_path']) : null;

    $desktopVariants = $heroSection['image_variants'] ?? [];
    $heroSrcset = '';
    if (is_array($desktopVariants) && ! empty($desktopVariants[800])) {
        $parts = [];
        foreach ([800, 1600, 2400] as $w) {
            if (! empty($desktopVariants[$w])) {
                $parts[] = \Illuminate\Support\Facades\Storage::disk('public')->url($desktopVariants[$w])." {$w}w";
            }
        }
        $heroSrcset = implode(', ', $parts);
        $heroImageUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($desktopVariants[1600] ?? $desktopVariants[800]);
    } else {
        $heroImageUrl = ($branding['hero_image_path'] ?? '') !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($branding['hero_image_path']) : '/images/landing/hero-courts.webp';
    }
    $heroAlt = trim((string) ($heroSection['image_alt'] ?? '')) ?: "{$venueTitle} players rallying on pickleball courts in {$venueCity}";
    $heroFocal = trim((string) ($heroSection['focal_point'] ?? '')) ?: '50% 50%';

    $mobileVariants = $heroSection['mobile_image_variants'] ?? [];
    $mobileHeroSrcset = '';
    if (is_array($mobileVariants) && ! empty($mobileVariants[800])) {
        $mParts = [];
        foreach ([800, 1600, 2400] as $w) {
            if (! empty($mobileVariants[$w])) {
                $mParts[] = \Illuminate\Support\Facades\Storage::disk('public')->url($mobileVariants[$w])." {$w}w";
            }
        }
        $mobileHeroSrcset = implode(', ', $mParts);
    }

    $customVars = [];
    $themeColor = '#0B192C';
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['primary_color'] ?? '')) === 1) {
        $themeColor = strtoupper((string) $branding['primary_color']);
        $customVars[] = '--court: '.$themeColor;
    }
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['accent_color'] ?? '')) === 1) {
        $customVars[] = '--ball: '.strtoupper((string) $branding['accent_color']);
    }
@endphp
<!DOCTYPE html>
<html lang="en" @if ($customVars !== []) style="{{ implode('; ', $customVars) }}" @endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $venueTitle }} &mdash; Modern Social Pickleball Club</title>
    <meta name="description"
        content="{{ $heroHeadline }} {{ $heroSubtitle }}">
    <meta property="og:title" content="{{ $venueTitle }} &mdash; Modern Social Pickleball Club">
    <meta property="og:description"
        content="Book covered or open-air pickleball courts in 2 taps, join Open Play mixers, and check in with your instant QR pass.">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ url('/images/landing/hero-courts.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="{{ $themeColor }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/css/landing.css?v={{ @filemtime(public_path('css/landing.css')) ?: 1 }}">
    <script>document.documentElement.classList.add('js');</script>
</head>

<body id="top" class="bg-paper text-ink font-body antialiased overflow-x-clip">
    <a href="#main-content"
        class="sr-only rounded-full bg-court px-5 py-3 text-label-md text-on-court focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">
        Skip to content
    </a>

    <div class="min-h-[100dvh] flex flex-col">

        @if ($announcement !== '')
            <div id="landing-announcement" role="region" aria-label="Club announcement" class="bg-court text-on-court text-center py-2 px-page-margin">
                <p id="landing-announcement-text" class="font-label text-label-sm">
                    {{ $announcement }}
                </p>
            </div>
        @endif

        <!-- Sticky Site Navigation -->
        <header class="sticky top-0 z-30 site-chrome border-b border-line/70">
            <div
                class="max-w-7xl mx-auto px-gutter-lg lg:px-gutter-xl h-16 flex items-center justify-between gap-gutter-md">
                <a href="#top" class="inline-flex items-center gap-gutter-sm min-h-12 shrink-0 active:scale-[0.98] transition-transform duration-150 ease-state-change">
                    @if ($logoUrl !== null)
                        <img src="{{ $logoUrl }}" alt="{{ $venueTitle }} logo" class="w-9 h-9 rounded-full object-cover border border-line shrink-0">
                    @else
                        <span
                            class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-court text-ball font-headline text-label-lg shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                    @endif
                    <span class="font-headline text-headline-sm text-ink">{{ $venueTitle }}</span>
                </a>

                <nav aria-label="Primary navigation" class="hidden md:flex items-center gap-gutter-sm">
                    <a href="#amenities"
                        class="min-h-12 min-w-11 px-3 inline-flex items-center justify-center font-label text-label-md text-ink transition-colors duration-state-change ease-state-change hover:text-sky-ink">Facilities</a>
                    <a href="#faq"
                        class="min-h-12 min-w-11 px-3 inline-flex items-center justify-center font-label text-label-md text-ink transition-colors duration-state-change ease-state-change hover:text-sky-ink">FAQ</a>
                    <a href="/find-booking"
                        class="min-h-12 min-w-11 px-3 inline-flex items-center justify-center font-label text-label-md text-ink transition-colors duration-state-change ease-state-change hover:text-sky-ink">Find
                        Booking</a>
                </nav>

                <div class="flex items-center gap-gutter-sm shrink-0">
                    <a href="/book"
                        class="inline-flex items-center justify-center min-h-12 px-5 rounded-full bg-ball text-on-ball hover:opacity-90 font-label text-label-md transition-[transform,opacity] duration-150 ease-state-change active:scale-[0.97]">
                        Book a Court
                    </a>
                    <button type="button" id="menu-toggle" aria-expanded="false" aria-controls="mobile-menu"
                        aria-label="Open menu"
                        class="inline-flex md:hidden items-center justify-center w-12 h-12 rounded-full border border-line bg-paper text-ink transition-[transform,border-color] duration-150 ease-state-change hover:border-court active:scale-95">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            aria-hidden="true" data-icon-open>
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                        <svg class="hidden w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" aria-hidden="true" data-icon-close>
                            <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Disclosure Navigation -->
            <nav id="mobile-menu" class="md:hidden mobile-menu-panel border-t border-line/70"
                data-open="false" inert aria-label="Mobile navigation">
                <div class="px-gutter-lg py-gutter-md">
                    <ul class="space-y-1">
                        <li><a href="#amenities"
                                class="flex min-h-12 items-center rounded-md px-3 font-label text-label-lg text-ink hover:bg-mist active:scale-[0.99] transition-[transform,background-color] duration-150 ease-state-change">Facilities</a>
                        </li>
                        <li><a href="#faq"
                                class="flex min-h-12 items-center rounded-md px-3 font-label text-label-lg text-ink hover:bg-mist active:scale-[0.99] transition-[transform,background-color] duration-150 ease-state-change">FAQ</a>
                        </li>
                        <li><a href="/open-play"
                                class="flex min-h-12 items-center rounded-md px-3 font-label text-label-lg text-ink hover:bg-mist active:scale-[0.99] transition-[transform,background-color] duration-150 ease-state-change">Open
                                Play</a></li>
                        <li><a href="/find-booking"
                                class="flex min-h-12 items-center rounded-md px-3 font-label text-label-lg text-ink hover:bg-mist active:scale-[0.99] transition-[transform,background-color] duration-150 ease-state-change">Find
                                Booking</a></li>
                        <li><a href="/venue"
                                class="flex min-h-12 items-center rounded-md px-3 font-label text-label-lg text-ink hover:bg-mist active:scale-[0.99] transition-[transform,background-color] duration-150 ease-state-change">Venue
                                Info</a></li>
                    </ul>
                </div>
            </nav>
        </header>

        <main id="main-content" class="flex-1 flex flex-col gap-16 pb-16">

            <!-- Framed Editorial Hero -->
            <section class="on-photo px-gutter-lg lg:px-gutter-xl pt-gutter-lg pb-gutter-lg max-w-7xl mx-auto w-full min-h-[calc(100dvh-4.25rem)] flex flex-col"
                aria-labelledby="hero-title">
                <div class="relative rounded-xl overflow-hidden bg-court-dark text-on-court flex-1 flex items-stretch">
                    <picture>
                        @if ($mobileHeroSrcset !== '')
                            <source media="(max-width: 767px)" srcset="{{ $mobileHeroSrcset }}" sizes="100vw">
                        @endif
                        <img src="{{ $heroImageUrl }}"
                            @if ($heroSrcset !== '') srcset="{{ $heroSrcset }}" sizes="(max-width: 1280px) 100vw, 1280px" @endif
                            alt="{{ $heroAlt }}"
                            class="absolute inset-0 w-full h-full object-cover"
                            style="object-position: {{ $heroFocal }}"
                            width="1280" height="720"
                            fetchpriority="high" decoding="async">
                    </picture>
                    <div
                        class="relative z-10 hero-gradient-overlay w-full min-h-full px-gutter-lg sm:px-gutter-xl py-12 md:py-16 lg:py-20 grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-10">
                        <div class="lg:col-span-7 flex flex-col items-start text-left gap-gutter-lg">
                            <span data-reveal
                                class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-court-dark/90 text-on-court border border-white/20">
                                <span class="w-2.5 h-2.5 rounded-full bg-ball shrink-0" aria-hidden="true"></span>
                                <span class="font-label text-label-sm">{{ $totalCourts }} indoor &amp; outdoor {{ $totalCourts === 1 ? 'court' : 'courts' }} &bull; {{ $venueCity }}</span>
                            </span>

                            <h1 id="hero-title" data-reveal style="--reveal-delay: 70ms"
                                class="font-headline text-display-lg-mobile md:text-display-lg text-on-court max-w-2xl text-balance">
                                {{ $heroHeadline }}
                            </h1>

                            <p data-reveal style="--reveal-delay: 140ms"
                                class="font-body text-body-lg text-on-court/95 max-w-xl text-pretty">
                                {{ $heroSubtitle }}
                            </p>

                            <div data-reveal style="--reveal-delay: 210ms"
                                class="flex flex-wrap items-center gap-gutter-md pt-2">
                                <a href="/book"
                                    class="inline-flex items-center justify-center gap-2 min-h-12 px-6 py-3 rounded-full bg-ball text-on-ball font-label text-label-lg hover:opacity-90 transition-[transform,opacity] duration-150 ease-state-change active:scale-[0.97]">
                                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"
                                        aria-hidden="true">
                                        <path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z" />
                                    </svg>
                                    <span>Book a Court</span>
                                </a>
                                <a href="/open-play"
                                    class="inline-flex items-center justify-center min-h-12 px-6 py-3 rounded-full bg-paper text-ink font-label text-label-lg hover:bg-mist transition-[transform,background-color] duration-150 ease-state-change active:scale-[0.97]">
                                    <span>Drop-in Open Play</span>
                                </a>
                            </div>
                        </div>

                        <aside data-reveal style="--reveal-delay: 180ms"
                            aria-label="Live court availability"
                            class="lg:col-span-5 lg:justify-self-end w-full lg:max-w-sm rounded-xl bg-court-dark/80 backdrop-blur-md border border-white/20 p-6 text-on-court shadow-lg">
                            <div class="flex items-center justify-between gap-3 pb-4 border-b border-white/15">
                                <span class="font-label text-label-sm uppercase tracking-wider text-ball">Live Club Pulse</span>
                                <span class="inline-flex items-center gap-1.5 font-label text-label-sm text-on-court">
                                    <span class="w-2 h-2 rounded-full bg-ball" aria-hidden="true"></span>
                                    Today
                                </span>
                            </div>
                            <dl class="mt-4 space-y-3">
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="font-body text-body-md text-on-court/90">Courts free now</dt>
                                    <dd class="font-headline text-headline-sm text-on-court tabular-nums">{{ $courtsFreeNow }} of {{ $totalCourts }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="font-body text-body-md text-on-court/90">Next open slot</dt>
                                    <dd class="font-label text-label-lg text-on-court tabular-nums text-right">{{ $nextOpenSlotLabel }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-4">
                                    <dt class="font-body text-body-md text-on-court/90">Court rate</dt>
                                    <dd class="font-label text-label-lg text-ball tabular-nums">From &#8369;{{ number_format($courtPriceFromPesos) }}/hr</dd>
                                </div>
                            </dl>
                            <p class="mt-4 pt-3 border-t border-white/15 font-body text-body-md text-on-court/90 truncate">
                                {{ $venueAddress }}
                            </p>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- Facilities Carousel -->
            <section id="amenities"
                class="px-gutter-lg lg:px-gutter-xl max-w-7xl mx-auto w-full flex flex-col gap-gutter-lg scroll-mt-20"
                aria-labelledby="amenities-title">
                <div class="flex flex-wrap items-end justify-between gap-gutter-md" data-reveal>
                    <div>
                        <h2 id="amenities-title" class="font-headline text-headline-lg text-ink">Built for every rally
                        </h2>
                        <p class="font-body text-body-lg text-ink/85">Covered all-weather courts, social lounge, and
                            pro-grade gear.</p>
                    </div>
                    <div class="flex items-center gap-gutter-sm lg:hidden">
                        <span id="carousel-counter"
                            class="font-label text-label-md text-ink-soft tabular-nums mr-2">01 / 04</span>
                        <button id="prev-slide" type="button" aria-label="Previous facility"
                            aria-controls="amenities-track"
                            class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-mist text-ink border border-line hover:border-court transition-[transform,border-color] duration-150 ease-state-change active:scale-95">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m15 6-6 6 6 6" />
                            </svg>
                        </button>
                        <button id="next-slide" type="button" aria-label="Next facility"
                            aria-controls="amenities-track"
                            class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-court text-on-court hover:bg-court-dark transition-[transform,background-color] duration-150 ease-state-change active:scale-95">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="amenities-carousel" role="region" aria-roledescription="carousel"
                    aria-label="Club facilities" tabindex="0" class="amenities-carousel overflow-hidden focus:outline-none select-none">
                    <div id="amenities-track"
                        class="amenities-track flex lg:grid lg:grid-cols-4 lg:gap-4 transition-transform duration-300 ease-state-change motion-reduce:transition-none"
                        data-reveal-group>
                        <div class="w-full md:w-1/2 lg:w-auto shrink-0 md:pr-4 lg:pr-0">
                            <div role="group" aria-roledescription="slide" aria-label="1 of 4"
                                data-facility-card="0"
                                class="h-full bg-mist rounded-lg border border-court ring-1 ring-court p-gutter-xl flex flex-col gap-gutter-sm transition-[border-color,box-shadow,background-color] duration-150">
                                <svg class="w-7 h-7 text-court" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 10.5 12 4l9 6.5M5.5 10.5V20h13v-9.5M9.5 20v-5h5v5" />
                                </svg>
                                <h3 class="font-headline text-headline-sm text-ink">{{ $indoorCourts }} Covered Indoor {{ $indoorCourts === 1 ? 'Court' : 'Courts' }}</h3>
                                <p class="font-body text-body-md text-ink/85">Cushioned tournament acrylic with
                                    glare-free LED lighting &mdash; play rain or shine.</p>
                            </div>
                        </div>

                        <div class="w-full md:w-1/2 lg:w-auto shrink-0 md:px-2 lg:px-0">
                            <div role="group" aria-roledescription="slide" aria-label="2 of 4"
                                data-facility-card="1"
                                class="h-full bg-mist rounded-lg border border-line p-gutter-xl flex flex-col gap-gutter-sm transition-[border-color,box-shadow,background-color] duration-150">
                                <svg class="w-7 h-7 text-court" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4" />
                                    <path stroke-linecap="round"
                                        d="M12 2.5v2.5M12 19v2.5M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M2.5 12H5M19 12h2.5M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8" />
                                </svg>
                                <h3 class="font-headline text-headline-sm text-ink">{{ $outdoorCourts }} Open-Air {{ $outdoorCourts === 1 ? 'Court' : 'Courts' }}</h3>
                                <p class="font-body text-body-md text-ink/85">Breezy golden-hour courts with perimeter
                                    seating and courtside hydration.</p>
                            </div>
                        </div>

                        <div class="w-full md:w-1/2 lg:w-auto shrink-0 md:px-2 lg:px-0">
                            <div role="group" aria-roledescription="slide" aria-label="3 of 4"
                                data-facility-card="2"
                                class="h-full bg-mist rounded-lg border border-line p-gutter-xl flex flex-col gap-gutter-sm transition-[border-color,box-shadow,background-color] duration-150">
                                <svg class="w-7 h-7 text-court" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M14.5 3.5c3.2.6 5.4 3.7 4.8 6.9-.6 3.3-3.8 5.5-7 4.9l-1.2-.2-3.8 4.4a1.6 1.6 0 0 1-2.3.1l-.3-.3a1.6 1.6 0 0 1 .1-2.3l4.4-3.8-.2-1.2c-.6-3.2 1.6-6.4 4.9-7l.6-.1Z" />
                                </svg>
                                <h3 class="font-headline text-headline-sm text-ink">Carbon Paddle Bar</h3>
                                <p class="font-body text-body-md text-ink/85">Demo T700 carbon paddles and fresh
                                    tournament balls right at the counter.</p>
                            </div>
                        </div>

                        <div class="w-full md:w-1/2 lg:w-auto shrink-0 md:pl-4 lg:pl-0">
                            <div role="group" aria-roledescription="slide" aria-label="4 of 4"
                                data-facility-card="3"
                                class="h-full bg-mist rounded-lg border border-line p-gutter-xl flex flex-col gap-gutter-sm transition-[border-color,box-shadow,background-color] duration-150">
                                <svg class="w-7 h-7 text-court" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6 10V7a3 3 0 0 1 3-3h6a3 3 0 0 1 3 3v3M4 11a2 2 0 0 1 2 2v1h12v-1a2 2 0 1 1 4 0v4a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-4a2 2 0 0 1 2-2Z" />
                                </svg>
                                <h3 class="font-headline text-headline-sm text-ink">Social Lounge &amp; Showers</h3>
                                <p class="font-body text-body-md text-ink/85">Cool down with cold drinks, fast
                                    Wi-Fi, private showers, and locker amenities.</p>
                            </div>
                        </div>
                    </div>
                    <p id="carousel-status" class="sr-only" aria-live="polite">2 Covered Indoor Courts, 1 of 4</p>
                </div>
            </section>

            <!-- Dark Club Feature Band -->
            <section class="bg-court-dark text-on-court py-16 px-gutter-lg lg:px-gutter-xl">
                <div class="max-w-7xl mx-auto flex flex-col gap-gutter-xl">
                    <div class="flex flex-col gap-2 max-w-2xl" data-reveal>
                        <h2 class="font-headline text-headline-lg text-on-court">Why players choose {{ $venueTitle }}</h2>
                        <p class="font-body text-body-lg text-on-court/80">Designed to get you on court faster with
                            transparent peso pricing.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-gutter-lg" data-reveal-group>
                        <div class="rounded-lg bg-court p-gutter-lg border border-line-strong/20 flex flex-col gap-2">
                            <svg class="w-6 h-6 text-ball" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z" />
                            </svg>
                            <h3 class="font-headline text-headline-sm text-on-court">2-Tap Court Hold</h3>
                            <p class="font-body text-body-md text-on-court/80">Pick a time, enter name and phone, and
                                hold your court for {{ $holdMinutes }} minutes.</p>
                        </div>
                        <div class="rounded-lg bg-court p-gutter-lg border border-line-strong/20 flex flex-col gap-2">
                            <svg class="w-6 h-6 text-ball" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 2h2v4h-2v-4Zm4-2h2v2h-2v-2Zm0 4h2v2h-2v-2Z" />
                            </svg>
                            <h3 class="font-headline text-headline-sm text-on-court">Instant QR Pass</h3>
                            <p class="font-body text-body-md text-on-court/80">Flash your digital pass at Front Desk
                                &mdash; no paper receipts needed.</p>
                        </div>
                        <div class="rounded-lg bg-court p-gutter-lg border border-line-strong/20 flex flex-col gap-2">
                            <svg class="w-6 h-6 text-ball" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <circle cx="9" cy="8.5" r="3" />
                                <path stroke-linecap="round" d="M3.5 19c0-3 2.5-5.4 5.5-5.4s5.5 2.4 5.5 5.4" />
                                <circle cx="17" cy="8" r="2.3" />
                                <path stroke-linecap="round" d="M16 13.2c2.5-.1 4.5 1.7 4.5 4.4" />
                            </svg>
                            <h3 class="font-headline text-headline-sm text-on-court">Skill-Matched Open Play</h3>
                            <p class="font-body text-body-md text-on-court/80">Join Beginner, Intermediate, or Open
                                mixers solo or with friends.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Testimonials -->
            <section class="px-gutter-lg lg:px-gutter-xl max-w-7xl mx-auto w-full flex flex-col gap-gutter-lg">
                <h2 class="font-headline text-headline-lg text-ink" data-reveal>Player stories</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter-lg" data-reveal-group>
                    <article
                        class="bg-paper rounded-lg border border-line p-gutter-xl flex flex-col justify-between gap-gutter-md">
                        <p class="font-body text-body-lg text-ink text-pretty">&ldquo;Booked a 7 PM indoor court in 20
                            seconds on my phone. No app download, just GCash and play.&rdquo;</p>
                        <div>
                            <p class="font-label text-label-md text-ink">Alan Rivera</p>
                            <p class="font-label text-label-sm text-ink-soft">3.5 DUPR &bull; {{ $venueCity }}</p>
                        </div>
                    </article>
                    <article
                        class="bg-paper rounded-lg border border-line p-gutter-xl flex flex-col justify-between gap-gutter-md">
                        <p class="font-body text-body-lg text-ink text-pretty">&ldquo;The Evening Social Mixer is the
                            friendliest Open Play in the metro. Great court lighting too.&rdquo;</p>
                        <div>
                            <p class="font-label text-label-md text-ink">Bea Soriano</p>
                            <p class="font-label text-label-sm text-ink-soft">Beginner &bull; BGC</p>
                        </div>
                    </article>
                    <article
                        class="bg-paper rounded-lg border border-line p-gutter-xl flex flex-col justify-between gap-gutter-md">
                        <p class="font-body text-body-lg text-ink text-pretty">&ldquo;Zero surprise fees and free 2-hour
                            parking makes after-work games effortless.&rdquo;</p>
                        <div>
                            <p class="font-label text-label-md text-ink">Nico Tan</p>
                            <p class="font-label text-label-sm text-ink-soft">4.0 DUPR &bull; Salcedo</p>
                        </div>
                    </article>
                </div>
            </section>

            <!-- 2-Column FAQ Accordion -->
            <section id="faq"
                class="px-gutter-lg lg:px-gutter-xl max-w-7xl mx-auto w-full flex flex-col gap-gutter-lg scroll-mt-20">
                <h2 class="font-headline text-headline-lg text-ink" data-reveal>Frequently asked questions</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md" data-reveal-group>
                    <details class="faq-item bg-mist rounded-lg border border-line p-gutter-lg">
                        <summary class="min-h-12 flex items-center justify-between gap-3 font-label text-label-lg text-ink cursor-pointer">
                            <span>Do I need an account to book?</span>
                            <svg class="faq-chevron w-5 h-5 shrink-0 text-ink-soft transition-transform duration-200 ease-state-change" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </summary>
                        <p class="font-body text-body-md text-ink-soft pt-2">No! Just pick a time block, enter your name
                            and mobile number, and hold your court.</p>
                    </details>
                    <details class="faq-item bg-mist rounded-lg border border-line p-gutter-lg">
                        <summary class="min-h-12 flex items-center justify-between gap-3 font-label text-label-lg text-ink cursor-pointer">
                            <span>How do I pay for my court?</span>
                            <svg class="faq-chevron w-5 h-5 shrink-0 text-ink-soft transition-transform duration-200 ease-state-change" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </summary>
                        <p class="font-body text-body-md text-ink-soft pt-2">Transfer via GCash or Maya within {{ $holdMinutes }}
                            minutes and upload your receipt screenshot.</p>
                    </details>
                    <details class="faq-item bg-mist rounded-lg border border-line p-gutter-lg">
                        <summary class="min-h-12 flex items-center justify-between gap-3 font-label text-label-lg text-ink cursor-pointer">
                            <span>Can I rent paddles at the club?</span>
                            <svg class="faq-chevron w-5 h-5 shrink-0 text-ink-soft transition-transform duration-200 ease-state-change" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </summary>
                        <p class="font-body text-body-md text-ink-soft pt-2">Yes &mdash; gear rentals start at &#8369;{{ number_format($paddlePricePesos) }}
                            per {{ $paddleBlockMinutes }}-min block and can be added inline during checkout.</p>
                    </details>
                    <details class="faq-item bg-mist rounded-lg border border-line p-gutter-lg">
                        <summary class="min-h-12 flex items-center justify-between gap-3 font-label text-label-lg text-ink cursor-pointer">
                            <span>What is the cancellation policy?</span>
                            <svg class="faq-chevron w-5 h-5 shrink-0 text-ink-soft transition-transform duration-200 ease-state-change" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </summary>
                        <p class="font-body text-body-md text-ink-soft pt-2">Free cancel or reschedule up to {{ $cancelCutoffHours }} {{ $cancelCutoffHours === 1 ? 'hour' : 'hours' }}
                            before your slot start time.</p>
                    </details>
                </div>
            </section>

            <!-- Pre-Footer CTA with Clubhouse Crowd Shot -->
            <section class="px-gutter-lg lg:px-gutter-xl max-w-7xl mx-auto w-full" data-reveal>
                <div
                    class="bg-mist rounded-xl border border-line overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-center">
                    <div class="lg:col-span-7 p-gutter-xl md:p-12 flex flex-col items-start gap-gutter-md">
                        <h2 class="font-headline text-headline-lg text-ink">Ready to hit the court in {{ $venueCity }}?</h2>
                        <p class="font-body text-body-lg text-ink/85">Grab today&#39;s open slots before evening
                            prime time fills up, or unwind at the social lounge after your match.</p>
                        <a href="/book"
                            class="mt-2 inline-flex items-center justify-center min-h-12 px-8 py-3 rounded-full bg-ball text-on-ball hover:opacity-90 font-label text-label-lg shrink-0 transition-[transform,opacity] duration-150 ease-state-change active:scale-[0.97]">
                            Book your session
                        </a>
                    </div>
                    <div class="lg:col-span-5 h-56 sm:h-72 lg:h-full w-full">
                        <img src="/images/landing/hero-stitch.webp"
                            alt="{{ $venueTitle }} evening social lounge and courtside crowd"
                            class="w-full h-full object-cover" width="960" height="540" loading="lazy" decoding="async">
                    </div>
                </div>
            </section>

        </main>

        <!-- Dark Footer with Newsletter -->
        <footer class="bg-court text-on-court py-12 px-gutter-lg lg:px-gutter-xl">
            <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-gutter-xl items-start">
                <div class="flex flex-col gap-2">
                    <div class="flex items-center gap-gutter-sm">
                        @if ($logoUrl !== null)
                            <img src="{{ $logoUrl }}" alt="{{ $venueTitle }} logo" class="w-9 h-9 rounded-full object-cover border border-white/20 shrink-0">
                        @else
                            <span
                                class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-ball text-on-ball font-headline text-label-lg shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                        @endif
                        <span class="font-headline text-headline-sm text-on-court">{{ $venueTitle }}</span>
                    </div>
                    <p class="font-body text-body-md text-on-court/80">{{ $venueAddress }}</p>
                    <p class="font-body text-body-md text-on-court/70 mt-1">Powered by {{ $productName }}</p>
                </div>

                <div class="flex flex-col gap-2">
                    <p class="font-label text-label-md text-on-court">Quick Links</p>
                    <div class="flex flex-wrap gap-gutter-md">
                        <a href="/book"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Book
                            a Court</a>
                        <a href="/open-play"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Open
                            Play</a>
                        <a href="/venue"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Venue
                            Info</a>
                        <a href="/find-booking"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Find
                            Booking</a>
                        <a href="{{ route('legal.privacy') }}"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Privacy</a>
                        <a href="{{ route('legal.terms') }}"
                            class="min-h-12 inline-flex items-center font-body text-body-md text-on-court/80 hover:text-on-court">Terms</a>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <p class="font-label text-label-md text-on-court">Club Hours</p>
                    <p class="font-body text-body-md text-on-court/80 tabular-nums">Mon&ndash;Sun: 6:00 AM &ndash; 10:00 PM</p>
                    <a href="/book"
                        class="mt-1 inline-flex self-start items-center justify-center min-h-12 px-5 rounded-full bg-ball text-on-ball font-label text-label-md hover:opacity-90 transition-[transform,opacity] duration-150 ease-state-change active:scale-[0.97]">
                        Book a Court
                    </a>
                </div>
            </div>
        </footer>

    </div>

    <div id="cookie-notice" role="region" aria-label="Cookie notice" class="hidden fixed bottom-4 left-4 right-4 sm:right-auto sm:max-w-md z-40 rounded-xl border border-line bg-paper p-4 shadow-lg flex items-center justify-between gap-3">
        <p class="font-body text-body-md text-ink-soft">
            We use essential cookies for bookings and security. <a href="{{ route('legal.privacy') }}" class="underline font-medium text-ink">Privacy Policy</a>
        </p>
        <button id="cookie-accept" type="button" class="min-h-12 min-w-12 shrink-0 rounded-full bg-court px-4 text-label-md font-label text-on-court hover:bg-court-dark">
            Got it
        </button>
    </div>

    <script>
        (function () {
            'use strict';

            var cookieNotice = document.getElementById('cookie-notice');
            var cookieAccept = document.getElementById('cookie-accept');
            try {
                if (cookieNotice && !localStorage.getItem('pikolbol_cookie_ok')) {
                    cookieNotice.classList.remove('hidden');
                }
                if (cookieAccept) {
                    cookieAccept.addEventListener('click', function () {
                        localStorage.setItem('pikolbol_cookie_ok', '1');
                        cookieNotice.classList.add('hidden');
                    });
                }
            } catch (e) {}

            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            /* ---------- Mobile menu disclosure ---------- */
            var menuToggle = document.getElementById('menu-toggle');
            var mobileMenu = document.getElementById('mobile-menu');

            function isMenuOpen() {
                return mobileMenu && mobileMenu.getAttribute('data-open') === 'true';
            }

            function setMenu(open) {
                if (!menuToggle || !mobileMenu) { return; }
                mobileMenu.setAttribute('data-open', String(open));
                mobileMenu.inert = !open;
                menuToggle.setAttribute('aria-expanded', String(open));
                menuToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
                menuToggle.querySelector('[data-icon-open]').classList.toggle('hidden', open);
                menuToggle.querySelector('[data-icon-close]').classList.toggle('hidden', !open);
            }

            if (menuToggle && mobileMenu) {
                menuToggle.addEventListener('click', function () {
                    setMenu(!isMenuOpen());
                });

                mobileMenu.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', function () { setMenu(false); });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && isMenuOpen()) {
                        setMenu(false);
                        menuToggle.focus();
                    }
                });
            }

            /* ---------- Facilities carousel (1:1 pointer drag + momentum projection + rubber-banding) ---------- */
            var carousel = document.getElementById('amenities-carousel');
            var track = document.getElementById('amenities-track');
            var counter = document.getElementById('carousel-counter');
            var status = document.getElementById('carousel-status');
            var prevBtn = document.getElementById('prev-slide');
            var nextBtn = document.getElementById('next-slide');
            var cards = track ? Array.prototype.slice.call(track.querySelectorAll('[data-facility-card]')) : [];
            var activeIndex = 0;
            var currentTranslatePx = 0;

            function visibleSlidesCount() {
                if (window.innerWidth >= 1024) { return 3; }
                if (window.innerWidth >= 768) { return 2; }
                return 1;
            }

            function slideStepPx() {
                if (!carousel) { return 1; }
                return carousel.clientWidth / visibleSlidesCount();
            }

            function maxShiftIndex() {
                return Math.max(0, cards.length - visibleSlidesCount());
            }

            function targetPxForIndex(index) {
                var shiftIndex = Math.min(Math.max(0, index), maxShiftIndex());
                return -(shiftIndex * slideStepPx());
            }

            function rubberband(overshoot, dimension, constant) {
                var c = constant || 0.55;
                return (overshoot * dimension * c) / (dimension + c * Math.abs(overshoot));
            }

            function projectMomentum(velocityPxPerSec, decelerationRate) {
                var d = decelerationRate || 0.996;
                return (velocityPxPerSec / 1000) * d / (1 - d);
            }

            function updateActiveVisuals() {
                cards.forEach(function (card, index) {
                    var isActive = index === activeIndex;
                    card.classList.toggle('border-court', isActive);
                    card.classList.toggle('ring-1', isActive);
                    card.classList.toggle('ring-court', isActive);
                    card.classList.toggle('border-line', !isActive);
                });

                if (counter) {
                    counter.textContent = '0' + (activeIndex + 1) + ' / 0' + cards.length;
                }

                if (status) {
                    var heading = cards[activeIndex].querySelector('h3');
                    status.textContent = (heading ? heading.textContent : 'Facility') + ', ' + (activeIndex + 1) + ' of ' + cards.length;
                }
            }

            function isDesktopGrid() {
                return window.innerWidth >= 1024;
            }

            function renderCarousel(nextIndex, animate) {
                if (!cards.length) { return; }
                if (isDesktopGrid()) {
                    if (track) {
                        track.style.transition = 'none';
                        track.style.transform = '';
                    }
                    return;
                }
                activeIndex = ((nextIndex % cards.length) + cards.length) % cards.length;
                currentTranslatePx = targetPxForIndex(activeIndex);

                if (track) {
                    track.style.transition = animate === false || reduceMotion
                        ? 'none'
                        : 'transform 340ms var(--ease-out)';
                    track.style.transform = 'translate3d(' + currentTranslatePx + 'px, 0, 0)';
                }

                updateActiveVisuals();
            }

            if (prevBtn && nextBtn) {
                prevBtn.addEventListener('click', function () { renderCarousel(activeIndex - 1); });
                nextBtn.addEventListener('click', function () { renderCarousel(activeIndex + 1); });
            }

            if (carousel && track) {
                carousel.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        renderCarousel(activeIndex - 1);
                    } else if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        renderCarousel(activeIndex + 1);
                    }
                });

                var dragState = null;

                carousel.addEventListener('pointerdown', function (event) {
                    if (isDesktopGrid()) { return; }
                    if (event.button !== 0 && event.pointerType === 'mouse') { return; }
                    if (event.target.closest('button, a')) { return; }

                    // Read live presentation transform so mid-flight grabs are 100% interruptible
                    var matrix = new DOMMatrix(getComputedStyle(track).transform);
                    var liveX = Number.isFinite(matrix.m41) ? matrix.m41 : currentTranslatePx;
                    track.style.transition = 'none';
                    track.style.transform = 'translate3d(' + liveX + 'px, 0, 0)';

                    carousel.setPointerCapture(event.pointerId);
                    carousel.classList.add('is-dragging');

                    dragState = {
                        pointerId: event.pointerId,
                        startX: event.clientX,
                        startY: event.clientY,
                        baseX: liveX,
                        locked: false,
                        samples: [{ x: event.clientX, t: performance.now() }]
                    };
                });

                carousel.addEventListener('pointermove', function (event) {
                    if (!dragState || event.pointerId !== dragState.pointerId) { return; }
                    var dx = event.clientX - dragState.startX;
                    var dy = event.clientY - dragState.startY;

                    if (!dragState.locked) {
                        if (Math.abs(dx) < 8 && Math.abs(dy) < 8) { return; }
                        if (Math.abs(dy) > Math.abs(dx)) {
                            dragState = null;
                            carousel.classList.remove('is-dragging');
                            return;
                        }
                        dragState.locked = true;
                    }

                    var now = performance.now();
                    dragState.samples.push({ x: event.clientX, t: now });
                    if (dragState.samples.length > 5) { dragState.samples.shift(); }

                    var minX = targetPxForIndex(maxShiftIndex());
                    var maxX = 0;
                    var rawX = dragState.baseX + dx;
                    var clampedX = rawX;

                    if (rawX > maxX) {
                        clampedX = maxX + rubberband(rawX - maxX, carousel.clientWidth);
                    } else if (rawX < minX) {
                        clampedX = minX - rubberband(minX - rawX, carousel.clientWidth);
                    }

                    currentTranslatePx = clampedX;
                    track.style.transform = 'translate3d(' + clampedX + 'px, 0, 0)';
                });

                function endDrag(event) {
                    if (!dragState || event.pointerId !== dragState.pointerId) { return; }
                    var state = dragState;
                    dragState = null;
                    carousel.classList.remove('is-dragging');

                    if (!state.locked) { return; }

                    var samples = state.samples;
                    var velocityPxPerSec = 0;
                    if (samples.length >= 2) {
                        var first = samples[0];
                        var last = samples[samples.length - 1];
                        var dt = last.t - first.t;
                        if (dt > 0) {
                            velocityPxPerSec = ((last.x - first.x) / dt) * 1000;
                        }
                    }

                    var projectedX = currentTranslatePx + projectMomentum(velocityPxPerSec);
                    var step = slideStepPx();
                    var projectedIndex = Math.round(-projectedX / step);
                    var boundedIndex = Math.max(0, Math.min(maxShiftIndex(), projectedIndex));
                    renderCarousel(boundedIndex, true);
                }

                carousel.addEventListener('pointerup', endDrag);
                carousel.addEventListener('pointercancel', endDrag);

                window.addEventListener('resize', function () { renderCarousel(activeIndex, false); });
                renderCarousel(0, false);
            }

            /* ---------- Scroll reveal (compositor-only, preserved) ---------- */
            var revealTargets = document.querySelectorAll('[data-reveal], [data-reveal-group]');

            if (reduceMotion || !('IntersectionObserver' in window)) {
                revealTargets.forEach(function (el) { el.classList.add('is-revealed'); });
            } else {
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) { return; }
                        entry.target.classList.add('is-revealed');
                        observer.unobserve(entry.target);
                    });
                }, { threshold: 0.14, rootMargin: '0px 0px -6% 0px' });

                revealTargets.forEach(function (el) { observer.observe(el); });
            }
        })();
    </script>
</body>

</html>
