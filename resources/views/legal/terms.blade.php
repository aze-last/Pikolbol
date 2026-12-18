@php
    $settingSvc = app(\App\Services\SettingService::class);
    $siteSvc = app(\App\Services\SiteSettingService::class);
    $venueName = trim((string) $siteSvc->get('venue_name', 'Pikolbol Club')) ?: 'Pikolbol Club';
    $venueAddress = trim((string) $settingSvc->get('venue_address', 'Metro Manila')) ?: 'Metro Manila';
    $venueContact = trim((string) $settingSvc->get('venue_contact', '+639170000001')) ?: '+639170000001';
    $holdMinutes = max(5, $settingSvc->getInt('payment_hold_minutes', 30));
    $cancelCutoffHours = max(0, $settingSvc->getInt('cancel_cutoff_hours', 2));
    $graceMinutes = max(0, $settingSvc->getInt('checkin_grace_minutes', 15));
@endphp

@component('layouts.customer', [
    'title' => "Terms & House Rules — {$venueName}",
    'metaDescription' => "Booking holds, payment verification, cancellation cutoffs, and court house rules at {$venueName}.",
])
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
        <div class="space-y-2">
            <a href="{{ route('home') }}" class="inline-flex items-center min-h-12 text-sm font-semibold text-[var(--sky-ink)] hover:underline">&larr; Back to home</a>
            <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-tight text-[var(--ink)]">
                Terms &amp; House Rules
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">Last updated: {{ date('F Y') }} &bull; {{ $venueName }}</p>
        </div>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4 text-sm sm:text-base leading-relaxed text-[var(--ink)]">
            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">1. Court Holds &amp; Payment</h2>
                <p class="text-[var(--ink-soft)]">
                    Online bookings are held for {{ $holdMinutes }} minutes while you complete payment via GCash, Maya, or bank transfer and upload your receipt. Unpaid holds expire automatically when the timer ends.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">2. Cancellations &amp; No-Shows</h2>
                <p class="text-[var(--ink-soft)]">
                    Bookings may be cancelled or rescheduled free of charge up to {{ $cancelCutoffHours }} {{ $cancelCutoffHours === 1 ? 'hour' : 'hours' }} before your scheduled start time. Please check in within {{ $graceMinutes }} minutes of your slot start; late arrivals past the grace window may be marked as no-show and released.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">3. Gear Rentals</h2>
                <p class="text-[var(--ink-soft)]">
                    Rented paddles and ball sets must be returned to the front desk at the end of your booking. Late returns or damaged/lost equipment may incur fees per club rates.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">4. Court Safety &amp; Footwear</h2>
                <p class="text-[var(--ink-soft)]">
                    Non-marking court shoes are required on all playing surfaces. Players participate at their own risk and agree to follow posted club safety guidelines at {{ $venueAddress }}.
                </p>
            </div>

            <div class="space-y-1.5">
                <h2 class="text-base font-bold text-[var(--ink)]">5. Questions</h2>
                <p class="text-[var(--ink-soft)]">
                    For booking assistance or policy questions, reach {{ $venueName }} at {{ $venueContact }}.
                </p>
            </div>
        </section>
    </div>
@endcomponent
