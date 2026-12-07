<div class="min-h-[100dvh] px-4 py-8 flex items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-[var(--card)] border border-[var(--line)] p-6 shadow-sm">
        <h2 class="text-[var(--ink)] text-2xl font-bold mb-2">Reset your password</h2>
        <p class="text-[var(--ink-soft)] text-base mb-6">Enter your mobile number or email</p>

        @if($statusMessage)
            <div class="rounded-md border border-[var(--court)]/30 bg-[var(--court)]/15 px-4 py-2 mb-4 text-[var(--court-dark)] text-sm font-medium" role="status">
                {{ $statusMessage }}
            </div>
        @endif

        <form wire:submit="sendResetLink" class="space-y-4">
            <div>
                <label for="identifier" class="block text-[var(--ink-soft)] text-sm font-medium mb-2">Identifier</label>
                <input wire:model="identifier" id="identifier" type="text"
                    class="w-full min-h-12 text-base rounded-md border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] focus:ring-2 focus:ring-[var(--court)] focus:outline-none transition-colors">
                @error('identifier')
                    <p class="mt-1 text-[var(--clay-ink)] text-sm" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="min-h-12 w-full rounded-full bg-[var(--court)] text-white font-semibold mt-4 sm:hover:bg-[var(--court-dark)]">
                Send reset link
            </button>

            <a href="{{ route('login') }}" class="min-h-12 inline-flex items-center mt-2 text-[var(--ink-soft)] text-sm underline">Back to login</a>
        </form>
    </div>
</div>