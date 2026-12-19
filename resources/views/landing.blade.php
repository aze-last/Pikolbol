@php
    $branding = [
        'venue_name' => 'Pikolbol Club',
        'product_name' => 'Pikolbol',
        'hero_headline' => '',
        'hero_subtitle' => 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.',
        'announcement_banner' => '',
        'primary_color' => '#0B192C',
        'accent_color' => '#D6F23A',
        'logo_path' => '',
        'logo_alt' => 'Club logo',
        'favicon_path' => '',
        'phone' => '',
        'address' => 'Metro Manila',
        'social_instagram' => '',
        'social_facebook' => '',
        'social_x' => '',
        'footer_text' => 'Crafted for court & community.',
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
    $courtStates = [];
    $courtPriceFromPesos = 300;
    $nextOpenSlotLabel = 'Open daily';
    $quickSlots = [];
    $clubHoursLabel = 'Mon–Sun: 6:00 AM – 10:00 PM';
    $clubHoursShort = '6 AM – 10 PM';

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $branding = array_merge($branding, app(\App\Services\SiteSettingService::class)->all());
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $settingSvc = app(\App\Services\SettingService::class);
            $addr = trim((string) $settingSvc->get('venue_address', ''));
            $brandAddr = trim((string) ($branding['address'] ?? ''));
            if ($brandAddr !== '') {
                $venueAddress = $brandAddr;
            } elseif ($addr !== '') {
                $venueAddress = $addr;
            }
            $holdMinutes = max(5, $settingSvc->getInt('payment_hold_minutes', 30));
            $cancelCutoffHours = max(0, $settingSvc->getInt('cancel_cutoff_hours', 2));
            $courtPriceFromPesos = max(1, (int) round($settingSvc->getInt('default_price_per_hour_centavos', 30000) / 100));
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('courts')) {
            $activeCourts = \App\Models\Court::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'type']);
            if ($activeCourts->isNotEmpty()) {
                $totalCourts = $activeCourts->count();
                $indoorCourts = $activeCourts->filter(fn ($c): bool => $c->type === \App\Enums\CourtType::Indoor)->count();
                $outdoorCourts = $activeCourts->filter(fn ($c): bool => $c->type === \App\Enums\CourtType::Outdoor)->count();
            }
            $inUseIds = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('bookings')) {
                $nowUtc = \Carbon\CarbonImmutable::now('UTC');
                $inUseIds = \App\Models\Booking::query()
                    ->whereIn('status', [\App\Enums\BookingStatus::Confirmed, \App\Enums\BookingStatus::CheckedIn])
                    ->where('start_at', '<=', $nowUtc)
                    ->where('end_at', '>', $nowUtc)
                    ->distinct('court_id')
                    ->pluck('court_id')
                    ->all();
                $courtsFreeNow = max(0, $totalCourts - count($inUseIds));
            } else {
                $courtsFreeNow = $totalCourts;
            }
            foreach ($activeCourts->take(4) as $court) {
                $courtStates[] = ! in_array($court->id, $inUseIds, true);
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('operating_hours')) {
            $openHours = \App\Models\OperatingHour::query()
                ->where('is_closed', false)
                ->orderBy('day_of_week')
                ->get(['day_of_week', 'open_time', 'close_time']);
            if ($openHours->isNotEmpty()) {
                $first = $openHours->first();
                $openFmt = \Carbon\CarbonImmutable::createFromFormat('H:i:s', substr((string) $first->open_time, 0, 5).':00');
                $closeFmt = \Carbon\CarbonImmutable::createFromFormat('H:i:s', substr((string) $first->close_time, 0, 5).':00');
                if ($openFmt && $closeFmt) {
                    $allSame = $openHours->every(fn ($h): bool => substr((string) $h->open_time, 0, 5) === substr((string) $first->open_time, 0, 5)
                        && substr((string) $h->close_time, 0, 5) === substr((string) $first->close_time, 0, 5));
                    $prefix = $openHours->count() === 7 && $allSame ? 'Mon–Sun' : ($openHours->count().' days/wk');
                    $clubHoursLabel = "{$prefix}: {$openFmt->format('g:i A')} – {$closeFmt->format('g:i A')}";
                    $clubHoursShort = "{$openFmt->format('g A')} – {$closeFmt->format('g A')}";
                }
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('operating_hours') && \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $todayManila = \Carbon\CarbonImmutable::now('Asia/Manila')->startOfDay();
            $minDuration = max(30, app(\App\Services\SettingService::class)->getInt('min_booking_minutes', 60));
            $availabilitySvc = app(\App\Services\CustomerAvailabilityService::class);
            $todayAvail = $availabilitySvc->dayAvailability($todayManila->format('Y-m-d'), $minDuration);

            $candidates = [];
            foreach (($todayAvail['periods'] ?? []) as $periodSlots) {
                if (is_array($periodSlots)) {
                    foreach ($periodSlots as $slot) {
                        if (! empty($slot['label'])) {
                            $candidates[] = [
                                'date' => $todayManila->format('Y-m-d'),
                                'label' => (string) $slot['label'],
                                'price' => (int) round(((int) ($slot['price_centavos'] ?? ($courtPriceFromPesos * 100))) / 100),
                            ];
                        }
                    }
                }
            }
            if ($candidates !== []) {
                $quickSlots = array_slice($candidates, 0, 3);
            }
            if (($todayAvail['first_available']['label'] ?? null) !== null) {
                $nextOpenSlotLabel = 'Today, '.$todayAvail['first_available']['label'];
            } else {
                $tomorrow = $todayManila->addDay();
                $tomorrowAvail = $availabilitySvc->dayAvailability($tomorrow->format('Y-m-d'), $minDuration);
                if (($tomorrowAvail['first_available']['label'] ?? null) !== null) {
                    $nextOpenSlotLabel = 'Tomorrow, '.$tomorrowAvail['first_available']['label'];
                }
                if ($quickSlots === []) {
                    foreach (($tomorrowAvail['periods'] ?? []) as $periodSlots) {
                        if (is_array($periodSlots)) {
                            foreach ($periodSlots as $slot) {
                                if (! empty($slot['label']) && count($quickSlots) < 3) {
                                    $quickSlots[] = [
                                        'date' => $tomorrow->format('Y-m-d'),
                                        'label' => (string) $slot['label'],
                                        'price' => (int) round(((int) ($slot['price_centavos'] ?? ($courtPriceFromPesos * 100))) / 100),
                                    ];
                                }
                            }
                        }
                    }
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

    if ($courtStates === []) {
        $fillCount = max(1, min(4, $totalCourts));
        for ($i = 0; $i < $fillCount; $i++) {
            $courtStates[] = $i < $courtsFreeNow;
        }
    }

    $addressParts = array_values(array_filter(array_map('trim', explode(',', $venueAddress))));
    $venueCity = $addressParts !== [] ? end($addressParts) : $venueAddress;
    $venueTitle = trim((string) ($branding['venue_name'] ?? '')) !== '' ? $branding['venue_name'] : 'Pikolbol Club';
    $productName = trim((string) ($branding['product_name'] ?? '')) !== '' ? $branding['product_name'] : 'Pikolbol';
    $logoAlt = trim((string) ($branding['logo_alt'] ?? '')) !== '' ? $branding['logo_alt'] : "{$venueTitle} logo";
    $brandPhone = trim((string) ($branding['phone'] ?? ''));
    $footerText = trim((string) ($branding['footer_text'] ?? '')) !== '' ? $branding['footer_text'] : 'Crafted for court & community.';
    $socialInstagram = trim((string) ($branding['social_instagram'] ?? ''));
    $socialFacebook = trim((string) ($branding['social_facebook'] ?? ''));
    $socialX = trim((string) ($branding['social_x'] ?? ''));

    $pageSvc = app(\App\Services\PageSectionService::class);
    $heroSection = $pageSvc->published('hero');
    $featuresSection = $pageSvc->published('features');
    $whyChooseSection = $pageSvc->published('why_choose');
    $storiesSection = $pageSvc->published('stories');
    $faqSection = $pageSvc->published('faq');
    $ctaSection = $pageSvc->published('cta');
    $gallerySection = $pageSvc->published('gallery');

    $defaultHeroHeadline = "Laro tayo! {$venueCity}'s modern social pickleball club.";
    $heroHeadline = trim((string) ($heroSection['headline'] ?? '')) !== ''
        ? $heroSection['headline']
        : (trim((string) ($branding['hero_headline'] ?? '')) !== '' ? $branding['hero_headline'] : $defaultHeroHeadline);
    if ($indoorCourts > 0 && $outdoorCourts > 0 && stripos($heroHeadline, 'Dedicated Indoor Courts') !== false) {
        $heroHeadline = $defaultHeroHeadline;
    }
    $heroSubtitle = trim((string) ($heroSection['subtitle'] ?? '')) !== ''
        ? $heroSection['subtitle']
        : (trim((string) ($branding['hero_subtitle'] ?? '')) !== '' ? $branding['hero_subtitle'] : 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.');
    $announcement = trim((string) ($heroSection['announcement'] ?? '')) !== ''
        ? trim((string) $heroSection['announcement'])
        : trim((string) ($branding['announcement_banner'] ?? ''));
    $logoUrl = ($branding['logo_path'] ?? '') !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($branding['logo_path']) : null;
    $faviconUrl = ($branding['favicon_path'] ?? '') !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($branding['favicon_path']) : null;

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

    $galleryVariants = $gallerySection['image_variants'] ?? [];
    if (is_array($galleryVariants) && ! empty($galleryVariants[800])) {
        $ctaImageUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($galleryVariants[1600] ?? $galleryVariants[800]);
    } else {
        $ctaImageUrl = '/images/landing/hero-stitch.webp';
    }
    $ctaImageAlt = trim((string) ($gallerySection['image_alt'] ?? '')) ?: "{$venueTitle} evening social lounge and courtside crowd";
    $ctaImageFocal = trim((string) ($gallerySection['focal_point'] ?? '')) ?: '50% 50%';

    $featureCards = is_array($featuresSection['items'] ?? null) && $featuresSection['items'] !== []
        ? array_values($featuresSection['items'])
        : \App\Services\PageSectionService::defaults('features')['items'];
    $featureImages = [
        '/images/landing/courts-wide.webp',
        '/images/landing/training-action.webp',
        '/images/landing/amenity-proshop.webp',
        '/images/landing/amenity-lounge.webp',
    ];

    $whyChooseHeading = trim((string) ($whyChooseSection['heading'] ?? '')) !== ''
        ? $whyChooseSection['heading']
        : "Why players choose {$venueTitle}";
    $whyChooseSubtitle = trim((string) ($whyChooseSection['subtitle'] ?? '')) !== ''
        ? $whyChooseSection['subtitle']
        : 'Designed to get you on court faster with transparent peso pricing.';
    $whyChooseCards = is_array($whyChooseSection['items'] ?? null) && $whyChooseSection['items'] !== []
        ? array_values($whyChooseSection['items'])
        : \App\Services\PageSectionService::defaults('why_choose')['items'];

    $storiesHeading = trim((string) ($storiesSection['heading'] ?? '')) !== ''
        ? $storiesSection['heading']
        : 'Player stories';
    $storyItems = is_array($storiesSection['items'] ?? null) && $storiesSection['items'] !== []
        ? array_values($storiesSection['items'])
        : \App\Services\PageSectionService::defaults('stories')['items'];
    $storyAvatars = [
        '/images/landing/avatar-1.webp',
        '/images/landing/avatar-2.webp',
        '/images/landing/avatar-3.webp',
        '/images/landing/avatar-4.webp',
    ];

    $faqHeading = trim((string) ($faqSection['heading'] ?? '')) !== ''
        ? $faqSection['heading']
        : 'Frequently asked questions';
    $faqItems = is_array($faqSection['items'] ?? null) && $faqSection['items'] !== []
        ? array_values($faqSection['items'])
        : [
            [
                'question' => 'Do I need an account to book?',
                'answer' => 'No! Browse live availability publicly, pick a time block, and hold your court in seconds with your name and mobile number.',
            ],
            [
                'question' => 'How do I pay for my court?',
                'answer' => "Transfer via GCash or Maya within {$holdMinutes} minutes and upload your receipt screenshot on your private booking link.",
            ],
            [
                'question' => 'Can I rent paddles at the club?',
                'answer' => "Yes — gear rentals start at ₱".number_format($paddlePricePesos)." per {$paddleBlockMinutes}-min block and can be added inline during checkout.",
            ],
            [
                'question' => 'What is the cancellation policy?',
                'answer' => 'Free cancel or reschedule up to '.$cancelCutoffHours.' '.($cancelCutoffHours === 1 ? 'hour' : 'hours').' before your slot start time.',
            ],
        ];

    $ctaHeading = trim((string) ($ctaSection['heading'] ?? '')) !== ''
        ? $ctaSection['heading']
        : "Ready to hit the court in {$venueCity}?";
    $ctaSubtitle = trim((string) ($ctaSection['subtitle'] ?? '')) !== ''
        ? $ctaSection['subtitle']
        : "Grab today's open slots before evening prime time fills up, or unwind at the social lounge after your match.";
    $ctaButtonLabel = trim((string) ($ctaSection['button_label'] ?? '')) !== ''
        ? $ctaSection['button_label']
        : 'Book your session';

    $deriveDarkHex = static function (string $hex, float $amount = 0.34): string {
        $clean = ltrim($hex, '#');
        if (strlen($clean) !== 6) {
            return '#071120';
        }
        $r = max(0, (int) round(hexdec(substr($clean, 0, 2)) * (1 - $amount)));
        $g = max(0, (int) round(hexdec(substr($clean, 2, 2)) * (1 - $amount)));
        $b = max(0, (int) round(hexdec(substr($clean, 4, 2)) * (1 - $amount)));

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    };

    $customVars = [];
    $themeColor = '#0B192C';
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($branding['primary_color'] ?? '')) === 1) {
        $themeColor = strtoupper((string) $branding['primary_color']);
        $customVars[] = '--court: '.$themeColor;
        $customVars[] = '--court-dark: '.$deriveDarkHex($themeColor);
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
    <meta name="description" content="{{ $heroHeadline }} {{ $heroSubtitle }}">
    <meta property="og:title" content="{{ $venueTitle }} &mdash; Modern Social Pickleball Club">
    <meta property="og:description" content="Book covered or open-air pickleball courts in 2 taps, join Open Play mixers, and check in with your instant QR pass.">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ url('/images/landing/hero-courts.webp') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="{{ $themeColor }}">
    @if ($faviconUrl !== null)
        <link rel="icon" href="{{ $faviconUrl }}">
    @else
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" href="/favicon.ico" sizes="any">
    @endif
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/landing.css?v={{ @filemtime(public_path('css/landing.css')) ?: 1 }}">
    <script>document.documentElement.classList.add('js');</script>
    <style>
        /* Court Almanac Editorial Landing Styles (scoped to /) */
        :root {
            --ca-paper: #FAFAF7;
            --ca-surface: #FFFFFF;
            --ca-mist: #F0F3F5;
            --ca-ink: #0B192C;
            --ca-ink-soft: #526273;
            --ca-line: rgba(11, 25, 44, 0.11);
            --ca-line-strong: rgba(11, 25, 44, 0.22);
            --ca-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
            --ca-ease: cubic-bezier(0.22, 1, 0.36, 1);
            --ca-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        body.ca-body {
            background-color: var(--ca-paper);
            color: var(--ca-ink);
        }

        .ca-grain {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 90;
            opacity: 0.022;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
        }

        .ca-wrap {
            width: 100%;
            max-width: 1320px;
            margin-inline: auto;
            padding-inline: clamp(16px, 3vw, 32px);
        }

        .ca-mono { font-family: var(--ca-mono); font-variant-numeric: tabular-nums; }

        /* Announcement bar */
        .ca-announcement {
            background: var(--court);
            color: var(--on-court);
            font-size: 12.5px;
            font-weight: 600;
            padding: 9px 16px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .ca-announcement-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--ball);
            margin-right: 8px;
            vertical-align: middle;
        }

        /* Header — solid opaque sticky bar so scrolled hero content never bleeds through */
        .ca-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background-color: var(--paper);
            padding-top: env(safe-area-inset-top);
            border-bottom: 1px solid var(--ca-line);
        }
        .ca-drawer-backdrop {
            position: fixed;
            inset: 0;
            z-index: 45;
            background: rgba(0, 0, 0, 0.42);
            opacity: 0;
            pointer-events: none;
            transition: opacity 200ms var(--ca-ease);
        }
        .ca-drawer-backdrop[data-open='true'] {
            opacity: 1;
            pointer-events: auto;
        }
        .ca-drawer {
            position: fixed;
            inset-block: 0;
            left: 0;
            z-index: 50;
            width: 18rem;
            max-width: 85vw;
            height: 100dvh;
            background: var(--card);
            border-right: 1px solid var(--line);
            box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.35);
            display: flex;
            flex-direction: column;
            padding-top: env(safe-area-inset-top);
            padding-bottom: env(safe-area-inset-bottom);
            transform: translate3d(-100%, 0, 0);
            transition: transform 220ms var(--ca-ease);
        }
        .ca-drawer[data-open='true'] {
            transform: translate3d(0, 0, 0);
        }
        @media (min-width: 768px) {
            .ca-drawer-backdrop,
            .ca-drawer { display: none !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            .ca-drawer-backdrop,
            .ca-drawer { transition: none !important; }
        }
        .ca-nav-inner {
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .ca-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            flex-shrink: 0;
        }
        .ca-brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--court);
            color: var(--ball);
            display: grid;
            place-items: center;
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 17px;
            overflow: hidden;
            transition: transform 200ms var(--ca-spring);
        }
        .ca-brand:hover .ca-brand-mark { transform: rotate(-8deg) scale(1.06); }
        .ca-brand-name {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 19px;
            letter-spacing: -0.03em;
            color: var(--ca-ink);
        }
        .ca-nav-pills {
            display: none;
            align-items: center;
            gap: 4px;
            background: var(--ca-surface);
            border: 1px solid var(--ca-line);
            border-radius: 999px;
            padding: 4px;
        }
        @media (min-width: 820px) { .ca-nav-pills { display: flex; } }
        .ca-nav-pills a {
            min-height: 40px;
            padding: 0 16px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ca-ink-soft);
            transition: background 150ms var(--ca-ease), color 150ms var(--ca-ease);
        }
        .ca-nav-pills a:hover { background: var(--ca-mist); color: var(--ca-ink); }

        .ca-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            padding: 0 22px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 14.5px;
            letter-spacing: -0.01em;
            white-space: nowrap;
            transition: transform 160ms var(--ca-ease), opacity 160ms var(--ca-ease), background 160ms var(--ca-ease);
        }
        .ca-btn:active { transform: scale(0.965); }
        .ca-btn-ball {
            background: var(--ball);
            color: var(--on-ball);
            box-shadow: 0 6px 20px -6px color-mix(in srgb, var(--ball) 65%, transparent);
        }
        .ca-btn-ball:hover { opacity: 0.92; transform: translateY(-1px); }
        .ca-btn-paper {
            background: var(--ca-surface);
            color: var(--ca-ink);
            border: 1px solid var(--ca-line-strong);
        }
        .ca-btn-paper:hover { background: var(--ca-mist); }
        .ca-btn-ghost {
            background: rgba(255, 255, 255, 0.12);
            color: var(--on-court);
            border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(10px);
        }
        .ca-btn-ghost:hover { background: rgba(255, 255, 255, 0.2); }

        /* Hero Stage */
        .ca-hero-stage {
            position: relative;
            border-radius: 28px;
            overflow: hidden;
            background: var(--court-dark);
            color: var(--on-court);
            min-height: clamp(540px, 78dvh, 760px);
            display: grid;
            grid-template-columns: 1fr;
            align-items: end;
            box-shadow: 0 28px 60px -24px rgba(7, 17, 32, 0.36);
        }
        @media (min-width: 1024px) {
            .ca-hero-stage {
                grid-template-columns: minmax(0, 1.32fr) minmax(320px, 0.68fr);
                align-items: stretch;
            }
        }
        .ca-hero-stage > picture {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
            z-index: 0;
        }
        .ca-hero-scrim {
            position: absolute;
            inset: 0;
            z-index: 1;
            background:
                linear-gradient(105deg,
                    color-mix(in srgb, var(--court-dark) 92%, transparent) 0%,
                    color-mix(in srgb, var(--court-dark) 78%, transparent) 48%,
                    color-mix(in srgb, var(--court-dark) 36%, transparent) 100%),
                linear-gradient(0deg,
                    color-mix(in srgb, var(--court-dark) 88%, transparent) 0%,
                    transparent 45%);
            pointer-events: none;
        }
        .ca-court-lines {
            position: absolute;
            inset: 0;
            z-index: 1;
            width: 100%;
            height: 100%;
            pointer-events: none;
            opacity: 0.14;
            mix-blend-mode: screen;
        }
        .ca-hero-left {
            position: relative;
            z-index: 2;
            padding: clamp(28px, 5vw, 56px);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 28px;
        }
        @media (min-width: 1024px) {
            .ca-hero-left { grid-column: 1; grid-row: 1; }
            .ca-hero-right { grid-column: 2; grid-row: 1; }
        }
        .ca-eyebrow-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            align-self: flex-start;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(12px);
            font-size: 12.5px;
            font-weight: 600;
        }
        .ca-pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--ball);
            position: relative;
            flex-shrink: 0;
        }
        .ca-pulse-dot::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            background: var(--ball);
            opacity: 0.45;
            animation: ca-ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
        }
        @keyframes ca-ping {
            75%, 100% { transform: scale(2.1); opacity: 0; }
        }
        .ca-hero-title {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: clamp(2.35rem, 5vw, 4.35rem);
            line-height: 1.02;
            letter-spacing: -0.04em;
            text-wrap: balance;
            max-width: 16ch;
        }
        .ca-hero-subtitle {
            font-size: clamp(1rem, 1.4vw, 1.12rem);
            line-height: 1.55;
            color: rgba(255, 255, 255, 0.9);
            max-width: 52ch;
            text-wrap: pretty;
        }
        .ca-hero-reassurance {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
        }
        .ca-hero-reassurance span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .ca-hero-reassurance svg {
            width: 15px;
            height: 15px;
            color: var(--ball);
            flex-shrink: 0;
        }

        /* Perforated Scoreboard Ticket */
        .ca-hero-right {
            position: relative;
            z-index: 2;
            padding: 0 clamp(20px, 3vw, 40px) clamp(24px, 3vw, 40px);
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
        }
        @media (min-width: 1024px) {
            .ca-hero-right {
                padding: clamp(28px, 4vw, 44px);
                padding-left: 0;
                align-items: center;
            }
        }
        .ca-ticket {
            width: 100%;
            max-width: 390px;
            border-radius: 22px;
            background: color-mix(in srgb, var(--court) 88%, transparent);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(22px) saturate(160%);
            -webkit-backdrop-filter: blur(22px) saturate(160%);
            box-shadow: 0 24px 48px -18px rgba(0, 0, 0, 0.45);
            overflow: hidden;
        }
        .ca-ticket-top { padding: 20px 22px 16px; }
        .ca-kpi-pair {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }
        .ca-kpi-box {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.11);
            border-radius: 14px;
            padding: 12px 14px;
        }
        .ca-court-meter {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(56px, 1fr));
            gap: 6px;
        }
        .ca-court-pip {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 8px 6px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            font-family: var(--ca-mono);
            font-size: 10px;
            font-weight: 700;
        }
        .ca-court-pip.open {
            background: color-mix(in srgb, var(--ball) 18%, transparent);
            border-color: color-mix(in srgb, var(--ball) 50%, transparent);
            color: var(--ball);
        }
        .ca-court-pip.busy { color: rgba(255, 255, 255, 0.56); }
        .ca-court-pip-bar { height: 4px; border-radius: 999px; background: currentColor; opacity: 0.85; }
        .ca-perf {
            position: relative;
            height: 22px;
            display: flex;
            align-items: center;
            padding-inline: 18px;
        }
        .ca-perf::before {
            content: '';
            flex: 1;
            border-top: 1.5px dashed rgba(255, 255, 255, 0.22);
        }
        .ca-notch {
            position: absolute;
            top: 50%;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--court-dark);
            transform: translateY(-50%);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .ca-notch-l { left: -9px; }
        .ca-notch-r { right: -9px; }
        .ca-ticket-bottom {
            padding: 12px 22px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ca-slot-chips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .ca-slot-chip {
            min-height: 48px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-family: var(--ca-mono);
            font-size: 11px;
            font-weight: 700;
            line-height: 1.2;
            transition: background 150ms var(--ca-ease), color 150ms var(--ca-ease), border-color 150ms var(--ca-ease), transform 150ms var(--ca-ease);
        }
        .ca-slot-chip small { font-size: 9.5px; opacity: 0.8; font-weight: 500; }
        .ca-slot-chip:hover {
            background: var(--ball);
            color: var(--on-ball);
            border-color: var(--ball);
            transform: translateY(-1px);
        }

        /* Marquee Band */
        .ca-marquee {
            background: var(--court);
            color: var(--on-court);
            border-block: 1px solid rgba(255, 255, 255, 0.08);
            overflow: hidden;
            padding: 13px 0;
        }
        .ca-marquee-track {
            display: flex;
            gap: 40px;
            width: max-content;
            animation: ca-marquee 30s linear infinite;
            font-family: var(--ca-mono);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .ca-marquee:hover .ca-marquee-track { animation-play-state: paused; }
        .ca-marquee-item {
            display: inline-flex;
            align-items: center;
            gap: 40px;
            white-space: nowrap;
        }
        .ca-marquee-item::after {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--ball);
        }
        @keyframes ca-marquee {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        /* Section Typography */
        .ca-eyebrow {
            font-family: var(--ca-mono);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--sky-ink);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        .ca-eyebrow::before {
            content: '';
            width: 18px;
            height: 2px;
            background: currentColor;
            border-radius: 99px;
        }
        .ca-section-title {
            font-family: var(--font-display);
            font-weight: 800;
            font-size: clamp(2rem, 3.8vw, 3.05rem);
            line-height: 1.04;
            letter-spacing: -0.035em;
            text-wrap: balance;
        }

        /* Bento Facilities */
        .ca-bento-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        @media (min-width: 720px) {
            .ca-bento-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (min-width: 1080px) {
            .ca-bento-grid {
                grid-template-columns: repeat(12, 1fr);
                grid-auto-rows: 265px;
            }
            .ca-bento-card.c-0 { grid-column: span 7; grid-row: span 2; }
            .ca-bento-card.c-1 { grid-column: span 5; }
            .ca-bento-card.c-2 { grid-column: span 5; }
            .ca-bento-card.c-3 {
                grid-column: span 12;
                display: grid;
                grid-template-columns: 1.1fr 0.9fr;
            }
        }
        .ca-bento-card {
            position: relative;
            border-radius: 22px;
            overflow: hidden;
            background: var(--ca-surface);
            border: 1px solid var(--ca-line);
            min-height: 270px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            transition: transform 260ms var(--ca-ease), box-shadow 260ms var(--ca-ease), border-color 260ms var(--ca-ease);
        }
        .ca-bento-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 22px 44px -22px rgba(11, 25, 44, 0.24);
            border-color: var(--ca-line-strong);
        }
        .ca-bento-card > img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 600ms var(--ca-ease);
        }
        .ca-bento-card:hover > img { transform: scale(1.045); }
        .ca-bento-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(7, 17, 32, 0.08) 0%, rgba(7, 17, 32, 0.84) 100%);
            pointer-events: none;
        }
        .ca-bento-index {
            position: absolute;
            top: 16px;
            left: 16px;
            z-index: 2;
            font-family: var(--ca-mono);
            font-size: 11px;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(7, 17, 32, 0.72);
            color: var(--ball);
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        .ca-bento-card.c-3 {
            background: var(--ca-mist);
            color: var(--ca-ink);
            justify-content: stretch;
        }

        /* Dark Band + Rate Calculator */
        .ca-dark-band {
            background: var(--court-dark);
            color: var(--on-court);
            position: relative;
            overflow: hidden;
        }
        .ca-dark-band::before {
            content: '';
            position: absolute;
            width: 560px;
            height: 560px;
            right: -180px;
            top: -180px;
            border-radius: 50%;
            background: radial-gradient(circle, color-mix(in srgb, var(--ball) 15%, transparent) 0%, transparent 70%);
            pointer-events: none;
        }
        .ca-why-card {
            padding: 26px;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            flex-direction: column;
            gap: 14px;
            transition: background 200ms var(--ca-ease), border-color 200ms var(--ca-ease);
        }
        .ca-why-card:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: color-mix(in srgb, var(--ball) 45%, transparent);
        }
        .ca-why-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: color-mix(in srgb, var(--ball) 14%, transparent);
            color: var(--ball);
            display: grid;
            place-items: center;
        }
        .ca-calc-strip {
            border-radius: 22px;
            background: var(--court);
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 24px 28px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            align-items: center;
        }
        @media (min-width: 960px) {
            .ca-calc-strip { grid-template-columns: 1.15fr 1.25fr auto; }
        }
        .ca-seg-pill {
            min-height: 48px;
            padding: 0 16px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: rgba(255, 255, 255, 0.88);
            background: rgba(255, 255, 255, 0.06);
            transition: background 150ms var(--ca-ease), color 150ms var(--ca-ease), border-color 150ms var(--ca-ease);
        }
        .ca-seg-pill.active {
            background: var(--ball);
            color: var(--on-ball);
            border-color: var(--ball);
        }

        /* Stories */
        .ca-stories-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 18px;
        }
        @media (min-width: 900px) {
            .ca-stories-grid { grid-template-columns: 1.35fr 1fr 1fr; }
        }
        .ca-story-card {
            border-radius: 22px;
            border: 1px solid var(--ca-line);
            background: var(--ca-surface);
            padding: 28px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 24px;
        }
        .ca-story-card.featured {
            background: var(--court);
            color: var(--on-court);
            border-color: var(--court);
        }
        .ca-quote-mark {
            font-family: var(--font-display);
            font-size: 52px;
            line-height: 0.72;
            font-weight: 800;
            color: var(--sky);
            margin-bottom: 10px;
        }
        .ca-story-card.featured .ca-quote-mark { color: var(--ball); }

        /* FAQ Accordion */
        .ca-faq-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            align-items: start;
        }
        @media (min-width: 900px) {
            .ca-faq-layout { grid-template-columns: 0.85fr 1.15fr; gap: 52px; }
            .ca-faq-sticky { position: sticky; top: 96px; }
        }
        .ca-faq-item {
            background: var(--ca-surface);
            border: 1px solid var(--ca-line);
            border-radius: 16px;
            overflow: hidden;
            transition: border-color 180ms var(--ca-ease), box-shadow 180ms var(--ca-ease);
        }
        .ca-faq-item[open] {
            border-color: var(--court);
            box-shadow: 0 10px 26px -18px rgba(11, 25, 44, 0.24);
        }
        .ca-faq-item summary {
            list-style: none;
            min-height: 60px;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            font-weight: 700;
            font-size: 15.5px;
            cursor: pointer;
        }
        .ca-faq-item summary::-webkit-details-marker { display: none; }
        .ca-faq-plus {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--ca-mist);
            display: grid;
            place-items: center;
            flex-shrink: 0;
            font-size: 18px;
            font-weight: 600;
            transition: transform 220ms var(--ca-ease), background 220ms var(--ca-ease), color 220ms var(--ca-ease);
        }
        .ca-faq-item[open] .ca-faq-plus {
            transform: rotate(45deg);
            background: var(--ball);
            color: var(--on-ball);
        }

        /* Boarding-pass CTA */
        .ca-cta-ticket {
            border-radius: 28px;
            background: var(--court);
            color: var(--on-court);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr;
            box-shadow: 0 26px 56px -24px rgba(7, 17, 32, 0.38);
        }
        @media (min-width: 960px) {
            .ca-cta-ticket { grid-template-columns: 1.12fr 0.88fr; min-height: 360px; }
        }
        .ca-cta-media { position: relative; min-height: 240px; }
        .ca-cta-media img { width: 100%; height: 100%; object-fit: cover; }
        .ca-cta-media::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, var(--court) 0%, transparent 28%);
            pointer-events: none;
        }
        @media (max-width: 959px) {
            .ca-cta-media::after {
                background: linear-gradient(180deg, var(--court) 0%, transparent 32%);
            }
        }

        /* Footer */
        .ca-footer {
            background: var(--court-dark);
            color: var(--on-court);
            padding: 56px 0 36px;
        }
        .ca-social-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            display: grid;
            place-items: center;
            transition: background 150ms var(--ca-ease), color 150ms var(--ca-ease), border-color 150ms var(--ca-ease);
        }
        .ca-social-btn:hover {
            background: var(--ball);
            color: var(--on-ball);
            border-color: var(--ball);
        }

        @media (prefers-reduced-motion: reduce) {
            .ca-marquee-track,
            .ca-pulse-dot::after { animation: none !important; }
            .ca-bento-card > img { transition: none !important; }
        }
    </style>
</head>

<body id="top" class="ca-body font-body antialiased overflow-x-clip">
    <div class="ca-grain" aria-hidden="true"></div>

    <a href="#main-content"
        class="sr-only rounded-full bg-court px-5 py-3 text-label-md text-on-court focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">
        Skip to content
    </a>

    <div class="min-h-[100dvh] flex flex-col">

        @if ($announcement !== '')
            <div id="landing-announcement" role="region" aria-label="Club announcement" class="ca-announcement">
                <span class="ca-announcement-dot" aria-hidden="true"></span>
                <span id="landing-announcement-text">{{ $announcement }}</span>
            </div>
        @endif

        <!-- Solid Sticky Navigation -->
        <header class="ca-header">
            <div class="ca-wrap h-14 md:h-16 flex items-center justify-between gap-2 whitespace-nowrap">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" id="menu-toggle" aria-expanded="false" aria-controls="mobile-drawer"
                        aria-label="Open navigation menu"
                        class="inline-flex md:hidden items-center justify-center min-h-11 min-w-11 shrink-0 rounded-xl border border-line bg-card text-ink active:scale-95 transition-transform duration-150">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <a href="#top" class="inline-flex items-center gap-2 min-h-11 md:min-h-12 min-w-0">
                        @if ($logoUrl !== null)
                            <img src="{{ $logoUrl }}" alt="{{ $logoAlt }}" class="w-8 h-8 md:w-9 md:h-9 rounded-full object-cover border border-line shrink-0">
                        @else
                            <span class="ca-brand-mark shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                        @endif
                        <span class="ca-brand-name truncate max-w-[10.5rem] sm:max-w-none">{{ $venueTitle }}</span>
                    </a>
                </div>

                <nav aria-label="Primary navigation" class="ca-nav-pills">
                    <a href="#amenities">Facilities</a>
                    <a href="#why">How It Works</a>
                    <a href="#stories">Stories</a>
                    <a href="#faq">FAQ</a>
                    <a href="/find-booking">Find Booking</a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="/book" class="md:hidden inline-flex items-center justify-center min-h-11 px-4 rounded-full bg-ball text-on-ball font-label text-label-md whitespace-nowrap active:scale-95 transition-transform duration-150">
                        Book
                    </a>
                    <a href="/book" class="hidden md:inline-flex ca-btn ca-btn-ball min-h-12">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z" />
                        </svg>
                        <span>Book a Court</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Mobile Slide-Over Left Drawer (< md) -->
        <div id="mobile-drawer-backdrop" class="ca-drawer-backdrop" data-open="false" aria-hidden="true"></div>
        <aside id="mobile-drawer" class="ca-drawer" data-open="false" inert role="dialog" aria-modal="true" aria-label="Mobile navigation">
            <div class="flex items-center justify-between gap-2 px-4 min-h-14 border-b border-line">
                <a href="#top" class="inline-flex items-center gap-2 min-h-11 min-w-0">
                    @if ($logoUrl !== null)
                        <img src="{{ $logoUrl }}" alt="{{ $logoAlt }}" class="w-8 h-8 rounded-full object-cover border border-line shrink-0">
                    @else
                        <span class="ca-brand-mark shrink-0">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                    @endif
                    <span class="ca-brand-name truncate">{{ $venueTitle }}</span>
                </a>
                <button type="button" id="menu-close" aria-label="Close navigation menu"
                    class="inline-flex items-center justify-center min-h-11 min-w-11 shrink-0 rounded-xl border border-line text-ink active:scale-95">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav aria-label="Mobile menu links" class="flex-1 overflow-y-auto overscroll-contain p-3 space-y-1.5">
                <a href="/book" class="min-h-12 flex items-center justify-between rounded-xl bg-ball px-4 text-label-md font-bold text-on-ball">
                    <span>Book a court</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="/open-play" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-label-md font-semibold text-ink hover:bg-mist">
                    <span>Open Play</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="/find-booking" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-label-md font-semibold text-ink hover:bg-mist">
                    <span>Find my booking</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="/venue" class="min-h-12 flex items-center justify-between rounded-xl px-4 text-label-md font-semibold text-ink hover:bg-mist">
                    <span>Venue &amp; hours</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </nav>

            <div class="mt-auto border-t border-line p-3">
                @auth
                    <a href="{{ route('customer.dashboard') }}" class="min-h-11 flex items-center justify-between rounded-xl px-3 text-label-md font-semibold text-ink-soft hover:text-ink">
                        <span>Player Home</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="min-h-11 flex items-center justify-between rounded-xl px-3 text-label-md font-semibold text-ink-soft hover:text-ink">
                        <span>Log in</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endauth
            </div>
        </aside>

        <main id="main-content" class="flex-1 flex flex-col">

            <!-- Asymmetric Court-Line Editorial Hero + Perforated Live Scoreboard -->
            <section class="on-photo ca-wrap pt-4 pb-6" aria-labelledby="hero-title">
                <div class="ca-hero-stage">
                    <picture class="absolute inset-0 w-full h-full block pointer-events-none">
                        @if ($mobileHeroSrcset !== '')
                            <source media="(max-width: 767px)" srcset="{{ $mobileHeroSrcset }}" sizes="100vw">
                        @endif
                        <img src="{{ $heroImageUrl }}"
                            @if ($heroSrcset !== '') srcset="{{ $heroSrcset }}" sizes="(max-width: 1320px) 100vw, 1320px" @endif
                            alt="{{ $heroAlt }}"
                            class="w-full h-full object-cover"
                            style="object-position: {{ $heroFocal }}"
                            width="1280" height="720"
                            fetchpriority="high" decoding="async">
                    </picture>
                    <div class="ca-hero-scrim" aria-hidden="true"></div>

                    <!-- Architectural pickleball kitchen-line SVG overlay -->
                    <svg class="ca-court-lines" viewBox="0 0 1200 700" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                        <rect x="64" y="48" width="1072" height="604" stroke="white" stroke-width="2" />
                        <line x1="600" y1="48" x2="600" y2="652" stroke="white" stroke-width="3" stroke-dasharray="10 8" />
                        <line x1="410" y1="48" x2="410" y2="652" stroke="white" stroke-width="2" />
                        <line x1="790" y1="48" x2="790" y2="652" stroke="white" stroke-width="2" />
                        <line x1="64" y1="350" x2="410" y2="350" stroke="white" stroke-width="2" />
                        <line x1="790" y1="350" x2="1136" y2="350" stroke="white" stroke-width="2" />
                    </svg>

                    <div class="ca-hero-left">
                        <span data-reveal class="ca-eyebrow-pill">
                            <span class="ca-pulse-dot" aria-hidden="true"></span>
                            <span>{{ $totalCourts }} indoor &amp; outdoor {{ $totalCourts === 1 ? 'court' : 'courts' }} &bull; {{ $venueCity }}</span>
                        </span>

                        <div class="flex flex-col gap-5">
                            <h1 id="hero-title" data-reveal style="--reveal-delay: 70ms" class="ca-hero-title">
                                {{ $heroHeadline }}
                            </h1>

                            <p data-reveal style="--reveal-delay: 140ms" class="ca-hero-subtitle">
                                {{ $heroSubtitle }}
                            </p>

                            <div data-reveal style="--reveal-delay: 210ms" class="flex flex-wrap items-center gap-3 pt-1">
                                <a href="/book" class="ca-btn ca-btn-ball min-h-12">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z" />
                                    </svg>
                                    <span>Book a Court</span>
                                </a>
                                <a href="/open-play" class="ca-btn ca-btn-ghost min-h-12">
                                    <span>Drop-in Open Play</span>
                                </a>
                            </div>

                            <div class="ca-hero-reassurance">
                                <span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                    No app download needed
                                </span>
                                <span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                    GCash &amp; Maya QR
                                </span>
                                <span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                    Instant check-in pass
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Perforated Live Club Pulse Scoreboard -->
                    <div class="ca-hero-right">
                        <aside data-reveal style="--reveal-delay: 180ms" aria-label="Live court availability" class="ca-ticket">
                            <div class="ca-ticket-top">
                                <div class="flex items-center justify-between gap-2 mb-3.5">
                                    <span class="ca-mono text-label-sm uppercase tracking-wider text-ball">Live Club Pulse</span>
                                    <span class="ca-mono text-label-sm text-on-court/80 inline-flex items-center gap-1.5">
                                        <span class="ca-pulse-dot" style="width:6px;height:6px" aria-hidden="true"></span>
                                        TODAY
                                    </span>
                                </div>

                                <div class="ca-kpi-pair">
                                    <div class="ca-kpi-box">
                                        <div class="text-label-sm text-on-court/75">Courts free now</div>
                                        <div class="font-headline text-2xl font-bold text-on-court tabular-nums leading-tight mt-0.5">
                                            {{ $courtsFreeNow }} <span class="text-base font-medium text-on-court/60">/ {{ $totalCourts }}</span>
                                        </div>
                                    </div>
                                    <div class="ca-kpi-box">
                                        <div class="text-label-sm text-on-court/75">Starting rate</div>
                                        <div class="font-headline text-2xl font-bold text-ball tabular-nums leading-tight mt-0.5">
                                            &#8369;{{ number_format($courtPriceFromPesos) }}<span class="text-xs font-semibold text-on-court/75">/hr</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="ca-court-meter" aria-label="Current court occupancy">
                                    @foreach ($courtStates as $isOpen)
                                        <div class="ca-court-pip {{ $isOpen ? 'open' : 'busy' }}">
                                            <span>{{ $isOpen ? 'OPEN' : 'IN' }}</span>
                                            <span class="ca-court-pip-bar" aria-hidden="true"></span>
                                            <span>{{ $isOpen ? 'NOW' : 'PLAY' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="ca-perf" aria-hidden="true">
                                <span class="ca-notch ca-notch-l"></span>
                                <span class="ca-notch ca-notch-r"></span>
                            </div>

                            <div class="ca-ticket-bottom">
                                <div class="flex items-center justify-between gap-2 text-label-sm text-on-court/80">
                                    <span>Next open window</span>
                                    <strong class="ca-mono text-ball">{{ $nextOpenSlotLabel }}</strong>
                                </div>

                                @if ($quickSlots !== [])
                                    <div class="ca-slot-chips">
                                        @foreach ($quickSlots as $qs)
                                            <a href="/book" class="ca-slot-chip">
                                                <span>{{ $qs['label'] }}</span>
                                                <small>&#8369;{{ number_format($qs['price']) }}</small>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <a href="/book" class="ca-btn ca-btn-ball w-full min-h-12">See open slots</a>
                                @endif

                                <div class="flex items-center justify-between gap-2 text-label-sm text-on-court/75">
                                    <span class="inline-flex items-center gap-1.5 min-w-0">
                                        <svg class="w-3.5 h-3.5 text-ball shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-4.5 7-11a7 7 0 1 0-14 0c0 6.5 7 11 7 11Z" />
                                            <circle cx="12" cy="10" r="2.5" />
                                        </svg>
                                        <span class="truncate">{{ $venueAddress }}</span>
                                    </span>
                                    <span class="ca-mono font-bold text-on-court shrink-0">{{ $holdMinutes }}m hold</span>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>

            <!-- Court-Chalk Marquee -->
            <div class="ca-marquee" aria-hidden="true">
                <div class="ca-marquee-track">
                    <div class="ca-marquee-item">Covered Indoor &amp; Open-Air Courts</div>
                    <div class="ca-marquee-item">2-Tap Court Hold &bull; Zero Account Wall</div>
                    <div class="ca-marquee-item">From &#8369;{{ number_format($courtPriceFromPesos) }} / hr Transparent Pricing</div>
                    <div class="ca-marquee-item">GCash &amp; Maya Instant QR</div>
                    <div class="ca-marquee-item">Gear Rentals From &#8369;{{ number_format($paddlePricePesos) }}/{{ $paddleBlockMinutes }}m</div>
                    <div class="ca-marquee-item">Covered Indoor &amp; Open-Air Courts</div>
                    <div class="ca-marquee-item">2-Tap Court Hold &bull; Zero Account Wall</div>
                    <div class="ca-marquee-item">From &#8369;{{ number_format($courtPriceFromPesos) }} / hr Transparent Pricing</div>
                    <div class="ca-marquee-item">GCash &amp; Maya Instant QR</div>
                    <div class="ca-marquee-item">Gear Rentals From &#8369;{{ number_format($paddlePricePesos) }}/{{ $paddleBlockMinutes }}m</div>
                </div>
            </div>

            <!-- Facilities Bento Mosaic (PageSection 'features') -->
            <section id="amenities" class="ca-wrap py-16 md:py-20 scroll-mt-20" aria-labelledby="amenities-title">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-10" data-reveal>
                    <div>
                        <span class="ca-eyebrow">The Club</span>
                        <h2 id="amenities-title" class="ca-section-title">{{ trim((string) ($featuresSection['heading'] ?? '')) !== '' ? $featuresSection['heading'] : 'Built for every rally' }}</h2>
                        <p class="font-body text-body-lg text-ink-soft mt-2 max-w-xl">{{ trim((string) ($featuresSection['subtitle'] ?? '')) !== '' ? $featuresSection['subtitle'] : 'Covered all-weather courts, social lounge, and pro-grade gear.' }}</p>
                    </div>
                    <a href="/book" class="ca-btn ca-btn-paper min-h-12">Check live availability &rarr;</a>
                </div>

                <div role="region" aria-roledescription="carousel" aria-label="Club facilities" class="ca-bento-grid" data-reveal>
                    @foreach ($featureCards as $fIdx => $fCard)
                        @php
                            $fImg = $featureImages[$fIdx % count($featureImages)];
                            $fNum = str_pad((string) ($fIdx + 1), 2, '0', STR_PAD_LEFT);
                        @endphp
                        @if ($fIdx === 3)
                            <article class="ca-bento-card c-3">
                                <div class="p-7 md:p-9 flex flex-col justify-center gap-3">
                                    <span class="ca-eyebrow" style="margin-bottom:2px">{{ $fNum }} &bull; Clubhouse</span>
                                    <h3 class="font-headline text-2xl md:text-3xl font-bold tracking-tight text-ink">{{ $fCard['title'] ?? '' }}</h3>
                                    <p class="font-body text-body-lg text-ink-soft max-w-lg">{{ $fCard['body'] ?? '' }}</p>
                                    <div class="flex flex-wrap gap-2 pt-2">
                                        <span class="px-3 py-1.5 rounded-full bg-paper border border-line text-label-sm text-ink">Cold Drinks Bar</span>
                                        <span class="px-3 py-1.5 rounded-full bg-paper border border-line text-label-sm text-ink">Private Showers</span>
                                        <span class="px-3 py-1.5 rounded-full bg-paper border border-line text-label-sm text-ink">Day Lockers</span>
                                        <span class="px-3 py-1.5 rounded-full bg-paper border border-line text-label-sm text-ink">Free Wi-Fi</span>
                                    </div>
                                </div>
                                <div class="relative min-h-[220px] overflow-hidden">
                                    <img src="{{ $fImg }}" alt="{{ $fCard['title'] ?? 'Clubhouse amenity' }}" class="w-full h-full object-cover" loading="lazy" decoding="async">
                                </div>
                            </article>
                        @else
                            <article class="ca-bento-card c-{{ $fIdx % 4 }}">
                                <span class="ca-bento-index">{{ $fNum }}</span>
                                <img src="{{ $fImg }}" alt="{{ $fCard['title'] ?? 'Club facility' }}" loading="lazy" decoding="async">
                                <div class="ca-bento-scrim" aria-hidden="true"></div>
                                <div class="relative z-10 p-6 md:p-7 text-on-court flex flex-col gap-1.5">
                                    <h3 class="font-headline text-xl md:text-2xl font-bold tracking-tight leading-tight">{{ $fCard['title'] ?? '' }}</h3>
                                    <p class="font-body text-body-md text-on-court/85 max-w-md">{{ $fCard['body'] ?? '' }}</p>
                                </div>
                            </article>
                        @endif
                    @endforeach
                </div>
            </section>

            <!-- Dark Club Band: Why Choose + Interactive Quick Rate Estimator -->
            <section id="why" class="ca-dark-band on-photo py-16 md:py-24 scroll-mt-20">
                <div class="ca-wrap relative z-10">
                    <div class="mb-10 max-w-2xl" data-reveal>
                        <span class="ca-eyebrow" style="color: var(--ball)">Why Players Stay</span>
                        <h2 class="ca-section-title text-on-court">{{ $whyChooseHeading }}</h2>
                        <p class="font-body text-body-lg text-on-court/75 mt-2">{{ $whyChooseSubtitle }}</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-9" data-reveal-group>
                        @foreach ($whyChooseCards as $wIdx => $wCard)
                            <article class="ca-why-card">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="ca-mono text-label-sm text-ball">STEP {{ str_pad((string) ($wIdx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="ca-why-icon" aria-hidden="true">
                                        @if ($wIdx % 3 === 0)
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M13 2 4.5 13.5h6.25L9.5 22 19.5 10.5h-6.25L13 2Z" /></svg>
                                        @elseif ($wIdx % 3 === 1)
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 2h2v4h-2v-4Zm4-2h2v2h-2v-2Zm0 4h2v2h-2v-2Z" /></svg>
                                        @else
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8.5" r="3" /><path stroke-linecap="round" d="M3.5 19c0-3 2.5-5.4 5.5-5.4s5.5 2.4 5.5 5.4" /><circle cx="17" cy="8" r="2.3" /><path stroke-linecap="round" d="M16 13.2c2.5-.1 4.5 1.7 4.5 4.4" /></svg>
                                        @endif
                                    </span>
                                </div>
                                <h3 class="font-headline text-xl font-bold text-on-court tracking-tight">{{ $wCard['title'] ?? '' }}</h3>
                                <p class="font-body text-body-md text-on-court/80 leading-relaxed">{{ $wCard['body'] ?? '' }}</p>
                            </article>
                        @endforeach
                    </div>

                    <!-- Interactive Live Rate Preview -->
                    <div class="ca-calc-strip" data-reveal
                        data-base-rate="{{ $courtPriceFromPesos }}"
                        data-paddle-rate="{{ $paddlePricePesos }}"
                        data-paddle-block="{{ $paddleBlockMinutes }}"
                        id="rate-estimator">
                        <div>
                            <h3 class="font-headline text-lg font-bold text-on-court">Quick rate check &mdash; zero surprise fees</h3>
                            <p class="font-body text-body-md text-on-court/70 mt-0.5">Tap your session length &amp; optional paddle add-on.</p>
                        </div>

                        <div class="flex flex-wrap gap-2" role="group" aria-label="Session length estimator">
                            <button type="button" class="ca-seg-pill active" data-dur="60">60 min</button>
                            <button type="button" class="ca-seg-pill" data-dur="90">90 min</button>
                            <button type="button" class="ca-seg-pill" data-dur="120">120 min</button>
                            <button type="button" class="ca-seg-pill" id="toggle-paddles">+ 2 Paddles</button>
                        </div>

                        <div class="flex items-center justify-between gap-4 border-t border-white/15 pt-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-6">
                            <div>
                                <div id="calc-price" class="font-headline text-3xl font-bold text-ball tabular-nums leading-none">&#8369;{{ number_format($courtPriceFromPesos) }}</div>
                                <div id="calc-breakdown" class="font-body text-label-sm text-on-court/70 tabular-nums mt-1">60 min court only</div>
                            </div>
                            <a href="/book" class="ca-btn ca-btn-ball min-h-12">Hold slot</a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Editorial Player Stories (PageSection 'stories') -->
            <section id="stories" class="ca-wrap py-16 md:py-20 scroll-mt-20" aria-labelledby="stories-title">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-10" data-reveal>
                    <div>
                        <span class="ca-eyebrow">Community</span>
                        <h2 id="stories-title" class="ca-section-title">{{ $storiesHeading }}</h2>
                    </div>
                    <span class="ca-mono text-label-md text-ink-soft">Loved by regular players</span>
                </div>

                <div class="ca-stories-grid" data-reveal-group>
                    @foreach ($storyItems as $sIdx => $story)
                        <article class="ca-story-card {{ $sIdx === 0 ? 'featured on-photo' : '' }}">
                            <div>
                                <div class="ca-quote-mark" aria-hidden="true">&ldquo;</div>
                                <p class="font-headline text-lg md:text-xl font-semibold leading-snug tracking-tight text-pretty {{ $sIdx === 0 ? 'text-on-court' : 'text-ink' }}">
                                    {{ $story['quote'] ?? '' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <img src="{{ $storyAvatars[$sIdx % count($storyAvatars)] }}"
                                    alt="{{ $story['author'] ?? 'Player' }}"
                                    class="w-11 h-11 rounded-full object-cover border border-white/20 shrink-0"
                                    width="44" height="44" loading="lazy" decoding="async">
                                <div>
                                    <p class="font-label text-label-lg {{ $sIdx === 0 ? 'text-on-court' : 'text-ink' }}">{{ $story['author'] ?? '' }}</p>
                                    @if (trim((string) ($story['meta'] ?? '')) !== '')
                                        <p class="ca-mono text-label-sm {{ $sIdx === 0 ? 'text-on-court/75' : 'text-ink-soft' }}">{{ $story['meta'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            <!-- Split Sticky FAQ (PageSection 'faq' + live SettingService policies) -->
            <section id="faq" class="ca-wrap py-8 md:py-16 scroll-mt-20" aria-labelledby="faq-title">
                <div class="ca-faq-layout">
                    <div class="ca-faq-sticky" data-reveal>
                        <span class="ca-eyebrow">Good to Know</span>
                        <h2 id="faq-title" class="ca-section-title">{{ $faqHeading }}</h2>
                        <p class="font-body text-body-lg text-ink-soft mt-2">Quick answers about holds, payments, gear, and house rules.</p>

                        <div class="mt-6 rounded-2xl bg-mist border border-line p-5 space-y-2.5">
                            <div class="flex items-center justify-between gap-3 text-body-md">
                                <span class="text-ink-soft">Payment hold window</span>
                                <span class="ca-mono font-bold text-ink">{{ $holdMinutes }} min</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-body-md">
                                <span class="text-ink-soft">Free cancellation</span>
                                <span class="ca-mono font-bold text-ink">Up to {{ $cancelCutoffHours }} {{ $cancelCutoffHours === 1 ? 'hr' : 'hrs' }} before</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-body-md">
                                <span class="text-ink-soft">Gear rental start</span>
                                <span class="ca-mono font-bold text-ink">&#8369;{{ number_format($paddlePricePesos) }} / {{ $paddleBlockMinutes }}m</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-body-md">
                                <span class="text-ink-soft">Club hours</span>
                                <span class="ca-mono font-bold text-ink">{{ $clubHoursShort }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5" data-reveal-group>
                        @foreach ($faqItems as $fIdx => $faq)
                            <details class="ca-faq-item" @if ($fIdx === 0) open @endif>
                                <summary class="min-h-12 text-ink">
                                    <span>{{ $faq['question'] ?? '' }}</span>
                                    <span class="ca-faq-plus" aria-hidden="true">+</span>
                                </summary>
                                <div class="px-5 pb-5 font-body text-body-md text-ink-soft leading-relaxed max-w-prose">
                                    {{ $faq['answer'] ?? '' }}
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Boarding-Pass Pre-Footer CTA (PageSection 'cta' + 'gallery') -->
            <section class="ca-wrap py-10 pb-20" data-reveal>
                <div class="ca-cta-ticket on-photo">
                    <div class="p-8 sm:p-12 flex flex-col justify-center items-start gap-4">
                        <span class="ca-eyebrow" style="color: var(--ball)">Ready When You Are</span>
                        <h2 class="ca-section-title text-on-court">{{ $ctaHeading }}</h2>
                        <p class="font-body text-body-lg text-on-court/80 max-w-lg">{{ $ctaSubtitle }}</p>
                        <div class="flex flex-wrap gap-3 pt-2">
                            <a href="/book" class="ca-btn ca-btn-ball min-h-12">{{ $ctaButtonLabel }}</a>
                            <a href="/find-booking" class="ca-btn ca-btn-ghost min-h-12">Find my booking</a>
                        </div>
                    </div>
                    <div class="ca-cta-media">
                        <img src="{{ $ctaImageUrl }}"
                            alt="{{ $ctaImageAlt }}"
                            style="object-position: {{ $ctaImageFocal }}"
                            width="960" height="540" loading="lazy" decoding="async">
                    </div>
                </div>
            </section>

        </main>

        <!-- Complete Dark Footer (All SiteBrandingIndex fields wired) -->
        <footer class="ca-footer on-photo">
            <div class="ca-wrap">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-10 border-b border-white/15">
                    <div>
                        <a href="#top" class="inline-flex items-center gap-2.5 min-h-12">
                            @if ($logoUrl !== null)
                                <img src="{{ $logoUrl }}" alt="{{ $logoAlt }}" class="w-9 h-9 rounded-full object-cover border border-white/20 shrink-0">
                            @else
                                <span class="ca-brand-mark" style="background: var(--ball); color: var(--on-ball)">{{ mb_strtoupper(mb_substr($venueTitle, 0, 1)) }}</span>
                            @endif
                            <span class="font-headline text-xl font-bold text-on-court tracking-tight">{{ $venueTitle }}</span>
                        </a>
                        <p class="font-body text-body-md text-on-court/75 mt-3 max-w-xs">{{ $footerText }}</p>

                        @if ($socialInstagram !== '' || $socialFacebook !== '' || $socialX !== '')
                            <div class="flex items-center gap-2 mt-4" aria-label="Social media">
                                @if ($socialInstagram !== '')
                                    <a href="{{ $socialInstagram }}" target="_blank" rel="noopener noreferrer" class="ca-social-btn" aria-label="Instagram">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" /></svg>
                                    </a>
                                @endif
                                @if ($socialFacebook !== '')
                                    <a href="{{ $socialFacebook }}" target="_blank" rel="noopener noreferrer" class="ca-social-btn" aria-label="Facebook">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 9h3V6h-3c-2.2 0-4 1.8-4 4v2H7v3h3v6h3v-6h3l1-3h-4v-2c0-.6.4-1 1-1Z" /></svg>
                                    </a>
                                @endif
                                @if ($socialX !== '')
                                    <a href="{{ $socialX }}" target="_blank" rel="noopener noreferrer" class="ca-social-btn" aria-label="X">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.2 3H21l-6.1 7 7.2 9.5h-5.6l-4.4-5.7-5 5.7H4.3l6.5-7.5L3.9 3h5.7l4 5.2L18.2 3Z" /></svg>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div>
                        <h4 class="ca-mono text-label-sm uppercase tracking-wider text-ball mb-3">Play</h4>
                        <ul class="space-y-1.5">
                            <li><a href="/book" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Book a Court</a></li>
                            <li><a href="/open-play" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Open Play</a></li>
                            <li><a href="#amenities" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Facilities</a></li>
                            <li><a href="#faq" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">FAQ</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="ca-mono text-label-sm uppercase tracking-wider text-ball mb-3">Visit</h4>
                        <ul class="space-y-1.5 text-body-md text-on-court/80">
                            <li>{{ $venueAddress }}</li>
                            @if ($brandPhone !== '')
                                <li class="tabular-nums"><a href="tel:{{ preg_replace('/[^+\d]/', '', $brandPhone) }}" class="hover:text-on-court">{{ $brandPhone }}</a></li>
                            @endif
                            <li class="tabular-nums">{{ $clubHoursLabel }}</li>
                            <li><a href="/venue" class="min-h-12 md:min-h-8 inline-flex items-center hover:text-on-court">Venue Info &amp; Directions</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="ca-mono text-label-sm uppercase tracking-wider text-ball mb-3">Account &amp; Legal</h4>
                        <ul class="space-y-1.5">
                            <li><a href="/find-booking" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Find Booking</a></li>
                            <li><a href="{{ route('legal.privacy') }}" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Privacy Policy</a></li>
                            <li><a href="{{ route('legal.terms') }}" class="min-h-12 md:min-h-8 inline-flex items-center text-body-md text-on-court/80 hover:text-on-court">Terms of Play</a></li>
                        </ul>
                    </div>
                </div>

                <div class="pt-6 flex flex-wrap items-center justify-between gap-3 text-label-sm text-on-court/65">
                    <span>&copy; {{ date('Y') }} {{ $venueTitle }}. All rights reserved.</span>
                    <span class="font-semibold text-on-court/85">Powered by {{ $productName }}</span>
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

            /* ---------- Mobile slide-over left drawer ---------- */
            var menuToggle = document.getElementById('menu-toggle');
            var menuClose = document.getElementById('menu-close');
            var mobileDrawer = document.getElementById('mobile-drawer');
            var drawerBackdrop = document.getElementById('mobile-drawer-backdrop');

            function isDrawerOpen() {
                return mobileDrawer && mobileDrawer.getAttribute('data-open') === 'true';
            }

            function setDrawer(open) {
                if (!mobileDrawer) { return; }
                mobileDrawer.setAttribute('data-open', String(open));
                mobileDrawer.inert = !open;
                if (drawerBackdrop) { drawerBackdrop.setAttribute('data-open', String(open)); }
                if (menuToggle) { menuToggle.setAttribute('aria-expanded', String(open)); }
                document.body.style.overflow = open ? 'hidden' : '';
            }

            if (menuToggle && mobileDrawer) {
                menuToggle.addEventListener('click', function () { setDrawer(!isDrawerOpen()); });
                if (menuClose) { menuClose.addEventListener('click', function () { setDrawer(false); menuToggle.focus(); }); }
                if (drawerBackdrop) { drawerBackdrop.addEventListener('click', function () { setDrawer(false); }); }
                mobileDrawer.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', function () { setDrawer(false); });
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && isDrawerOpen()) {
                        setDrawer(false);
                        menuToggle.focus();
                    }
                });
            }

            /* ---------- Quick Rate Estimator ---------- */
            var estimator = document.getElementById('rate-estimator');
            if (estimator) {
                var baseRate = Number(estimator.getAttribute('data-base-rate')) || 300;
                var paddleRate = Number(estimator.getAttribute('data-paddle-rate')) || 50;
                var paddleBlock = Math.max(15, Number(estimator.getAttribute('data-paddle-block')) || 60);
                var dur = 60;
                var paddlesOn = false;
                var calcPrice = document.getElementById('calc-price');
                var calcBreakdown = document.getElementById('calc-breakdown');
                var togglePaddles = document.getElementById('toggle-paddles');

                function updateEstimate() {
                    var courtCost = Math.round((dur / 60) * baseRate);
                    var blocks = Math.max(1, Math.ceil(dur / paddleBlock));
                    var paddleCost = paddlesOn ? blocks * paddleRate * 2 : 0;
                    var total = courtCost + paddleCost;
                    if (calcPrice) {
                        calcPrice.textContent = '\u20B1' + total.toLocaleString();
                    }
                    if (calcBreakdown) {
                        calcBreakdown.textContent = paddlesOn
                            ? dur + ' min court (\u20B1' + courtCost.toLocaleString() + ') + 2 paddles (\u20B1' + paddleCost.toLocaleString() + ')'
                            : dur + ' min court only';
                    }
                }

                estimator.querySelectorAll('[data-dur]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        estimator.querySelectorAll('[data-dur]').forEach(function (b) { b.classList.remove('active'); });
                        btn.classList.add('active');
                        dur = Number(btn.getAttribute('data-dur')) || 60;
                        updateEstimate();
                    });
                });

                if (togglePaddles) {
                    togglePaddles.addEventListener('click', function () {
                        paddlesOn = !paddlesOn;
                        togglePaddles.classList.toggle('active', paddlesOn);
                        updateEstimate();
                    });
                }
            }

            /* ---------- Scroll reveal ---------- */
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
                }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
                revealTargets.forEach(function (el) { observer.observe(el); });
            }
        })();
    </script>
</body>

</html>
