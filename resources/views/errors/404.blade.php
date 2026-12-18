<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Page Not Found | {{ app(\App\Services\SiteSettingService::class)->venueName() }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-[100dvh] bg-[var(--paper)] text-[var(--ink)] antialiased font-sans flex items-center justify-center p-6">
    <main class="max-w-md w-full rounded-2xl border border-[var(--line)] bg-[var(--card)] p-8 text-center space-y-5 shadow-xs">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] font-extrabold text-lg">
            404
        </span>
        <div class="space-y-2">
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-tight text-[var(--ink)]">
                Out of bounds
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">
                That page doesn&#39;t exist or the link has moved. Let&#39;s get you back on court.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 pt-2">
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--ball)] px-6 text-sm font-bold text-[var(--on-ball)] hover:opacity-90">
                Book a Court
            </a>
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-6 text-sm font-semibold text-[var(--ink)] hover:border-[var(--court)]">
                Back to Home
            </a>
        </div>
    </main>
</body>
</html>
