@php($venueName = app(\App\Services\SiteSettingService::class)->venueName())
<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 sm:p-8 shadow-sm space-y-5">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--ink)]">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold">{{ mb_strtoupper(mb_substr($venueName, 0, 1)) }}</span>
                <span>{{ $venueName }}</span>
            </a>
            <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-3.5 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)]">
                Log in
            </a>
        </div>

        <div class="space-y-1">
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                Reset your password
            </h1>
            <p class="text-[var(--ink-soft)] text-sm">Enter your PH mobile number or email to receive a reset link.</p>
        </div>

        @if($statusMessage)
            <div class="rounded-xl border border-[var(--line)] bg-[var(--ball-tint)] px-4 py-2.5 text-[var(--ink)] text-sm font-medium" role="status">
                {{ $statusMessage }}
            </div>
        @endif

        <form wire:submit="sendResetLink" class="space-y-4">
            <div>
                <label for="identifier" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">Mobile number or email</label>
                <input
                    wire:model="identifier"
                    id="identifier"
                    type="text"
                    placeholder="09171234567 or you@example.com"
                    class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                >
                @error('identifier')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="min-h-12 w-full rounded-full bg-[var(--court)] text-white text-base font-bold shadow-xs sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150"
            >
                Send reset link
            </button>
        </form>
    </div>
</div>
