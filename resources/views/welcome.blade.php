<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @php($welcomeVenue = app(\App\Services\SiteSettingService::class)->venueName())
        <title>Court Booking | {{ $welcomeVenue }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased overflow-x-clip font-sans">
        <header class="border-b border-[var(--line)] bg-[var(--card)]/90 backdrop-blur sticky top-0 z-40">
            <div class="max-w-5xl mx-auto px-4 flex items-center justify-between min-h-16 gap-3">
                <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--court)]">
                    {{ $welcomeVenue }}
                </a>
                <nav class="flex items-center gap-2">
                    @auth
                        @if (auth()->user()->isStaffOrAdmin())
                            <a href="{{ route('front-desk') }}" class="min-h-12 inline-flex items-center px-5 rounded-full bg-[var(--court)] text-white text-sm font-semibold sm:hover:bg-[var(--court-dark)] transition-colors">
                                Open Front Desk
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="min-h-12 inline-flex items-center px-5 rounded-full border border-[var(--line)] text-sm font-medium text-[var(--ink)] sm:hover:bg-black/5 transition-colors">
                                Log out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center px-5 rounded-full border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-black/5 transition-colors">
                            Log in
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="max-w-5xl mx-auto px-4 py-12 sm:py-20 min-w-0">
            <span class="inline-flex items-center px-4 py-1.5 rounded-full bg-[var(--ball)] text-[var(--ink)] text-sm font-semibold">
                Laro tayo! • Pickleball Club
            </span>
            <h1 class="mt-6 font-[family-name:var(--font-display)] text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                Book your pickleball court in two taps.
            </h1>
            <p class="mt-4 max-w-xl text-base sm:text-lg text-[var(--ink-soft)]">
                Live time blocks, transparent pricing, and instant court holds built for mobile play.
            </p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] text-white px-6 font-semibold sm:hover:bg-[var(--court-dark)] transition-colors">
                            Open Admin Workspace
                        </a>
                    @elseif (auth()->user()->isStaffOrAdmin())
                        <a href="{{ route('front-desk') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] text-white px-6 font-semibold sm:hover:bg-[var(--court-dark)] transition-colors">
                            Open Front Desk
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] text-white px-6 font-semibold sm:hover:bg-[var(--court-dark)] transition-colors">
                        Sign in to continue
                    </a>
                @endauth
            </div>
        </main>
    </body>
</html>