@php($venueName = app(\App\Services\SiteSettingService::class)->venueName())
<div class="min-h-[100dvh] flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-md rounded-2xl border border-[var(--line)] bg-[var(--card)] p-6 sm:p-8 shadow-sm space-y-5">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-[var(--ink)]">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold">{{ mb_strtoupper(mb_substr($venueName, 0, 1)) }}</span>
                <span>{{ $venueName }}</span>
            </a>
            <a href="{{ route('customer.book') }}" class="min-h-12 inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--mist)] px-3.5 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] transition-[border-color] duration-150">
                Book a court
            </a>
        </div>

        <div class="space-y-1">
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">
                Join the club
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">Save your details for faster 2-tap bookings and booking history.</p>
        </div>

        <form wire:submit="register" class="space-y-4">
            <div>
                <label for="regName" class="block text-sm font-semibold text-[var(--ink)]">Full name</label>
                <input id="regName" type="text" wire:model="name" autocomplete="name" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('name') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="regPhone" class="block text-sm font-semibold text-[var(--ink)]">Mobile number</label>
                <input id="regPhone" type="tel" inputmode="tel" wire:model="phone" autocomplete="tel" placeholder="09171234567" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('phone') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="regEmail" class="block text-sm font-semibold text-[var(--ink)]">Email (optional)</label>
                <input id="regEmail" type="email" wire:model="email" autocomplete="email" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('email') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="regPassword" class="block text-sm font-semibold text-[var(--ink)]">Password</label>
                <input id="regPassword" type="password" wire:model="password" autocomplete="new-password" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('password') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="regPasswordConfirm" class="block text-sm font-semibold text-[var(--ink)]">Confirm password</label>
                <input id="regPasswordConfirm" type="password" wire:model="password_confirmation" autocomplete="new-password" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
            </div>

            <button type="submit" class="min-h-12 w-full rounded-full bg-[var(--court)] px-6 text-base font-bold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.98] transition-[transform,background-color] duration-150 ease-[var(--ease-out)]">
                Create account
            </button>
        </form>

        <p class="text-center text-sm text-[var(--ink-soft)]">
            Already registered?
            <a href="{{ route('login') }}" class="font-bold text-[var(--court)] underline">Log in</a>
        </p>
    </div>
</div>
