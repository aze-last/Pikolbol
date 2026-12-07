<div class="max-w-xl mx-auto space-y-6 min-w-0">
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold text-[var(--ink)]">My profile</h1>
                <p class="text-sm text-[var(--ink-soft)]">Keep your name and mobile ready for 2-tap holds.</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="min-h-12 rounded-full border border-[var(--line)] px-4 text-sm font-bold text-[var(--ink)]">
                    Log out
                </button>
            </form>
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
