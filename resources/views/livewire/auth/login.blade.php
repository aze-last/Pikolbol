<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 shadow-sm">
        <h2 class="text-[var(--ink)] text-2xl font-bold mb-2">Sign in to Pikolbol</h2>
        <p class="text-[var(--ink-soft)] text-base mb-6">Use your PH mobile number or email</p>

        @if(session('status'))
            <div class="rounded-md border border-[var(--court)]/30 bg-[var(--court)]/15 px-4 py-2 mb-4 text-[var(--court-dark)] text-sm font-medium" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="authenticate" class="space-y-4">
            <div>
                <label for="identifier" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Identifier</label>
                <input wire:model="identifier" id="identifier" type="text" autocomplete="username"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('identifier')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Password</label>
                <input wire:model="password" id="password" type="password" autocomplete="current-password"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('password')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between">
                <label class="min-h-12 inline-flex items-center">
                    <input type="checkbox" wire:model="remember" class="rounded-md h-4 w-4 flex-shrink-0 mr-2">
                    <span class="text-[var(--ink-soft)] text-sm">Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="min-h-12 inline-flex items-center text-[var(--ink-soft)] text-sm underline">Forgot password?</a>
            </div>

            <button type="submit" class="min-h-12 w-full rounded-full bg-[var(--court)] text-white font-semibold mt-4 sm:hover:bg-[var(--court-dark)]">
                Sign in
            </button>
        </form>
    </div>
</div>