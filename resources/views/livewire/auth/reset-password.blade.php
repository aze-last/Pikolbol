<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 shadow-sm">
        <h2 class="text-[var(--ink)] text-2xl font-bold mb-4">Choose a new password</h2>

        <form wire:submit="resetPassword" class="space-y-4">
            <div>
                <label for="email" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Email</label>
                <input wire:model="email" id="email" type="email"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('email')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Password</label>
                <input wire:model="password" id="password" type="password"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('password')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Confirm password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('password_confirmation')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="min-h-12 w-full rounded-full bg-[var(--court)] text-white font-semibold mt-4 sm:hover:bg-[var(--court-dark)]">
                Reset password
            </button>
        </form>
    </div>
</div>