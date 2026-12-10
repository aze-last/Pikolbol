<div class="max-w-xl mx-auto space-y-6 min-w-0">
    @php
        $initials = collect(explode(' ', trim((string) ($name ?? 'P'))))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        if ($initials === '') {
            $initials = 'P';
        }
    @endphp

    <section aria-label="Player summary" class="rounded-2xl bg-[var(--court)] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="h-14 w-14 rounded-full bg-[var(--ball)] text-[var(--ink)] flex items-center justify-center font-[family-name:var(--font-display)] text-xl font-extrabold shrink-0">
                {{ $initials }}
            </div>
            <div class="min-w-0 space-y-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-[family-name:var(--font-display)] text-xl sm:text-2xl font-extrabold tracking-tight truncate">
                        {{ $name !== '' ? $name : 'Player Profile' }}
                    </h1>
                    @if ($skill_level !== null && $skill_level !== '')
                        <span class="inline-flex items-center rounded-full bg-[var(--court-dark)] border border-[var(--line-strong)]/30 px-2.5 py-0.5 text-xs font-bold text-[var(--ball)] tabular-nums">
                            {{ $skill_level }} DUPR
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-white/80 tabular-nums truncate">
                    {{ $phone !== '' ? $phone : 'Add your mobile number for 2-tap holds' }}
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit" class="min-h-12 w-full sm:w-auto rounded-full border border-white/25 bg-[var(--court-dark)] px-5 text-sm font-bold text-white sm:hover:bg-white/15 transition-colors duration-150">
                Log out
            </button>
        </form>
    </section>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4">
        <div>
            <h2 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">Saved details</h2>
            <p class="text-sm text-[var(--ink-soft)]">Keep your name and mobile ready for 2-tap holds.</p>
        </div>

        @if (session('profile_saved'))
            <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-2.5 text-sm font-semibold text-[var(--court-dark)]">
                {{ session('profile_saved') }}
            </div>
        @endif

        <form wire:submit="saveProfile" class="space-y-4">
            <div>
                <label for="profileName" class="block text-sm font-semibold text-[var(--ink)]">Name</label>
                <input id="profileName" type="text" wire:model="name" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('name') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profilePhone" class="block text-sm font-semibold text-[var(--ink)]">Mobile number</label>
                <input id="profilePhone" type="tel" inputmode="tel" wire:model="phone" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('phone') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profileEmail" class="block text-sm font-semibold text-[var(--ink)]">Email (optional)</label>
                <input id="profileEmail" type="email" wire:model="email" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('email') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profileSkill" class="block text-sm font-semibold text-[var(--ink)]">Skill rating (1.0 &ndash; 6.0, for Open Play)</label>
                <input id="profileSkill" type="number" step="0.5" min="1" max="6" wire:model="skill_level" placeholder="e.g., 3.5" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('skill_level') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="min-h-12 rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white sm:hover:bg-[var(--court-dark)]">
                Save details
            </button>
        </form>
    </section>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4">
        <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Change password</h2>

        @if (session('password_saved'))
            <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-2.5 text-sm font-semibold text-[var(--court-dark)]">
                {{ session('password_saved') }}
            </div>
        @endif

        <form wire:submit="updatePassword" class="space-y-4">
            <div>
                <label for="curPass" class="block text-sm font-semibold text-[var(--ink)]">Current password</label>
                <input id="curPass" type="password" wire:model="current_password" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('current_password') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPass" class="block text-sm font-semibold text-[var(--ink)]">New password</label>
                <input id="newPass" type="password" wire:model="password" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
                @error('password') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="confPass" class="block text-sm font-semibold text-[var(--ink)]">Confirm new password</label>
                <input id="confPass" type="password" wire:model="password_confirmation" class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)]">
            </div>

            <button type="submit" class="min-h-12 rounded-full border border-[var(--line)] bg-[var(--paper)] px-6 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)]">
                Update password
            </button>
        </form>
    </section>
</div>
