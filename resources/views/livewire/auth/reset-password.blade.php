@php($venueName = app(\App\Services\SiteSettingService::class)->venueName())
<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 sm:p-8 shadow-sm space-y-5">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--ink)]">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold">{{ mb_strtoupper(mb_substr($venueName, 0, 1)) }}</span>
                <span>{{ $venueName }}</span>
            </a>
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-3.5 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] transition-[border-color] duration-150">
                Book a court
            </a>
        </div>

        <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
            Choose a new password
        </h1>

        <form wire:submit="resetPassword" class="space-y-4">
            <div>
                <label for="email" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">Email</label>
                <input
                    wire:model="email"
                    id="email"
                    type="email"
                    class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                >
                @error('email')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">New password</label>
                <input
                    wire:model="password"
                    id="password"
                    type="password"
                    class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                >
                @error('password')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-[var(--ink)] text-sm font-semibold mb-1.5">Confirm password</label>
                <input
                    wire:model="password_confirmation"
                    id="password_confirmation"
                    type="password"
                    class="w-full min-h-12 text-base rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-[var(--ink)] focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/20 focus:outline-none transition-colors duration-150"
                >
                @error('password_confirmation')
                    <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="min-h-12 w-full rounded-full bg-[var(--court)] text-white text-base font-bold shadow-xs sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150"
            >
                Reset password
            </button>
        </form>
    </div>
</div>
