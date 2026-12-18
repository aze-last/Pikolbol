@php($productName = app(\App\Services\SiteSettingService::class)->productName())
<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 sm:p-8 shadow-sm space-y-5">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--ink)]">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold">{{ mb_strtoupper(mb_substr($productName, 0, 1)) }}</span>
                <span>{{ $productName }}</span>
            </a>
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-3.5 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] transition-[border-color] duration-150">
                Book a court
            </a>
        </div>

        <div class="space-y-1">
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                Sign in to {{ $productName }}
            </h1>
            <p class="text-[var(--ink-soft)] text-sm">Use your PH mobile number or email address.</p>
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/15 px-4 py-2.5 text-[var(--court-dark)] text-sm font-medium" role="status">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="authenticate" class="space-y-4">
            <div>
                <label for="identifier" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">Mobile number or email</label>
                <input
                    wire:model="identifier"
                    id="identifier"
                    type="text"
                    autocomplete="username"
                    placeholder="09171234567 or you@example.com"
                    class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                >
                @error('identifier')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div x-data="{ showPassword: false }">
                <label for="password" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">Password</label>
                <div class="relative flex items-center">
                    <input
                        wire:model="password"
                        id="password"
                        :type="showPassword ? 'text' : 'password'"
                        autocomplete="current-password"
                        class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] pl-3.5 pr-12 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                    >
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        class="absolute right-1 inline-flex h-11 w-11 items-center justify-center rounded-full text-[var(--ink-soft)] sm:hover:text-[var(--ink)]"
                    >
                        <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.2 12s3.6-6.5 9.8-6.5S21.8 12 21.8 12s-3.6 6.5-9.8 6.5S2.2 12 2.2 12Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg x-show="showPassword" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.4 10.4 0 0 1 12 5c6.2 0 9.8 7 9.8 7a16.5 16.5 0 0 1-3.3 4.2M6.2 6.8C3.6 8.7 2.2 12 2.2 12s3.6 6.5 9.8 6.5c1.5 0 2.8-.3 4-.8" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between gap-2">
                <label class="min-h-12 inline-flex items-center gap-2.5 cursor-pointer pr-2">
                    <input type="checkbox" wire:model="remember" class="h-5 w-5 rounded border-[var(--line)] accent-[var(--court)] shrink-0">
                    <span class="text-[var(--ink-soft)] text-sm font-medium">Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="min-h-12 inline-flex items-center text-[var(--ink-soft)] text-sm font-medium underline sm:hover:text-[var(--court)]">
                    Forgot password?
                </a>
            </div>

            <button
                type="submit"
                class="min-h-12 w-full rounded-full bg-[var(--court)] text-white text-base font-bold shadow-xs sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150"
            >
                Sign in
            </button>
        </form>

        @if (\Illuminate\Support\Facades\Route::has('register'))
            <p class="text-center text-sm text-[var(--ink-soft)] pt-1 border-t border-[var(--line)]">
                New player?
                <a href="{{ route('register') }}" class="min-h-12 inline-flex items-center font-bold text-[var(--court)] underline ml-1">Create an account</a>
            </p>
        @endif
    </div>
</div>
