@php
    $settingSvc = app(\App\Services\SettingService::class);
    $siteSvc = app(\App\Services\SiteSettingService::class);
    $venueName = trim((string) $siteSvc->get('venue_name', 'Pikolbol Club')) ?: 'Pikolbol Club';
    $venueAddress = trim((string) $settingSvc->get('venue_address', 'Metro Manila')) ?: 'Metro Manila';
    $venueContact = trim((string) $settingSvc->get('venue_contact', '+639170000001')) ?: '+639170000001';
@endphp

@component('layouts.customer', [
    'title' => "Privacy Policy — {$venueName}",
    'metaDescription' => "How {$venueName} collects, uses, and protects your booking, Open Play, and payment verification information.",
])
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
        <div class="space-y-2">
            <a href="{{ route('home') }}" class="inline-flex items-center min-h-12 text-sm font-semibold text-[var(--sky-ink)] hover:underline">&larr; Back to home</a>
            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-tight text-[var(--ink)]">
                Privacy Policy
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">Last updated: {{ date('F Y') }} &bull; {{ $venueName }}</p>
        </div>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4 text-sm sm:text-base leading-relaxed text-[var(--ink)]">
            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">1. Information We Collect</h2>
                <p class="text-[var(--ink-soft)]">
                    When you hold a court or join Open Play at {{ $venueName }}, we collect only the minimum details needed to manage your reservation: your name, mobile number, optional email address, and payment proof screenshots you upload for manual verification.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">2. How We Use Your Information</h2>
                <p class="text-[var(--ink-soft)]">
                    Your details are used solely to confirm court assignments, verify GCash/Maya/bank payments, issue your private booking pass link, and contact you about schedule changes or check-ins. We do not sell or share your personal data with third-party marketers.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">3. Payment Proofs &amp; Security</h2>
                <p class="text-[var(--ink-soft)]">
                    Uploaded payment receipts are stored in private server storage and are accessible only to authorized {{ $venueName }} staff and your private booking token link.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">4. Essential Cookies</h2>
                <p class="text-[var(--ink-soft)]">
                    We use strictly necessary session and CSRF security cookies so booking forms, logins, and payment uploads work safely.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">5. Data Requests &amp; Contact</h2>
                <p class="text-[var(--ink-soft)]">
                    You may request updates or anonymization of your customer record at any time by contacting {{ $venueName }} at {{ $venueContact }} or visiting {{ $venueAddress }}.
                </p>
            </div>
        </section>
    </div>
@endcomponent
