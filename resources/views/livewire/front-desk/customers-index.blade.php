<div class="space-y-4 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Customers</h1>
            <p class="text-sm text-[var(--ink-soft)] tabular-nums">
                {{ $customers->count() }} registered customer(s)
            </p>
        </div>

        <input
            type="search"
            wire:model.live.debounce.250ms="search"
            placeholder="Search name, phone, or email..."
            aria-label="Search customers"
            class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none sm:w-72"
        >
    </div>

    @if ($customers->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
            <p class="text-base font-semibold text-[var(--ink)]">No customers found</p>
            <p class="mt-1 text-sm text-[var(--ink-soft)]">Registered players will appear here once they create an account or book online.</p>
        </div>
    @else
        {{-- Mobile Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($customers as $customer)
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-bold text-[var(--ink)]">{{ $customer->name }}</h2>
                            <p class="truncate text-sm text-[var(--ink-soft)] tabular-nums">{{ $customer->phone }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $customer->is_active ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                            {{ $customer->is_active ? 'Active' : 'Blocked' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[var(--ink-soft)] tabular-nums">
                        <span>{{ $customer->bookings_count }} bookings &middot; {{ $customer->no_shows_count }} no-shows</span>
                        <button type="button" wire:click="selectCustomer({{ $customer->id }})" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--mist)] px-4 font-semibold text-[var(--ink)] sm:hover:border-[var(--court)]">
                            View Profile
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-[var(--line)] bg-[var(--mist)] text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                    <tr>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Bookings</th>
                        <th class="px-4 py-3">No-Shows</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)]">
                    @foreach ($customers as $customer)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-[var(--ink)]">
                                <span class="block max-w-xs truncate">{{ $customer->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-[var(--ink-soft)] tabular-nums">{{ $customer->phone }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $customer->bookings_count }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $customer->no_shows_count }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $customer->is_active ? 'bg-[var(--court)]/15 text-[var(--court)]' : 'bg-[var(--clay)]/15 text-[var(--clay-ink)]' }}">
                                    {{ $customer->is_active ? 'Active' : 'Blocked' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" wire:click="selectCustomer({{ $customer->id }})" class="min-h-11 rounded-xl border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                                    Manage
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($selectedCustomer)
        <div class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Customer details">
            <div class="absolute inset-0 bg-black/50" wire:click="closeDrawer" aria-hidden="true"></div>
            <div class="relative flex h-[100dvh] w-full max-w-md flex-col overflow-y-auto bg-[var(--card)] pb-[env(safe-area-inset-bottom)] shadow-xl">
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
                    <h2 class="truncate text-lg font-bold text-[var(--ink)]">{{ $selectedCustomer->name }}</h2>
                    <button type="button" wire:click="closeDrawer" class="min-h-11 min-w-11 rounded-lg text-lg text-[var(--ink)]" aria-label="Close">&times;</button>
                </div>

                <div class="flex flex-1 flex-col gap-4 p-4">
                    <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-sm space-y-1">
                        <p class="font-medium text-[var(--ink)] tabular-nums">{{ $selectedCustomer->phone }}</p>
                        @if ($selectedCustomer->email)
                            <p class="truncate text-xs text-[var(--ink-soft)]">{{ $selectedCustomer->email }}</p>
                        @endif
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ $selectedCustomer->bookings_count }} bookings &middot; {{ $selectedCustomer->no_shows_count }} no-shows
                        </p>
                        @if (! $selectedCustomer->is_active && $selectedCustomer->blocked_reason)
                            <p class="text-xs font-semibold text-[var(--clay-ink)]">Blocked: {{ $selectedCustomer->blocked_reason }}</p>
                        @endif
                    </div>

                    <form wire:submit="saveNotes" class="space-y-2 rounded-xl border border-[var(--line)] p-3">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Staff Notes</h3>
                        <textarea wire:model="staffNotes" aria-label="Staff notes" rows="3" class="w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"></textarea>
                        @error('staffNotes') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                            Save Notes
                        </button>
                    </form>

                    @if (auth()->user()?->isAdmin())
                        <form wire:submit="saveCustomerProfile" class="space-y-2.5 rounded-xl border border-[var(--line)] p-3">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Edit Customer Profile</h3>
                            <div>
                                <label for="custEditName" class="block text-xs font-medium text-[var(--ink)] mb-1">Name</label>
                                <input id="custEditName" type="text" wire:model.defer="editName" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" required>
                                @error('editName') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="custEditPhone" class="block text-xs font-medium text-[var(--ink)] mb-1">Phone</label>
                                <input id="custEditPhone" type="tel" wire:model.defer="editPhone" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" required>
                                @error('editPhone') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="custEditEmail" class="block text-xs font-medium text-[var(--ink)] mb-1">Email</label>
                                <input id="custEditEmail" type="email" wire:model.defer="editEmail" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                                @error('editEmail') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="custEditPhoto" class="block text-xs font-medium text-[var(--ink)] mb-1">Photo (JPEG/PNG/WebP, max 2 MB)</label>
                                <input id="custEditPhoto" type="file" wire:model="editPhoto" accept="image/jpeg,image/png,image/webp" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-xs text-[var(--ink)]">
                                @error('editPhoto') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </div>
                            <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                                Save Profile
                            </button>
                        </form>

                        <div class="space-y-3 rounded-xl border border-[var(--clay)]/30 p-3">
                            <h3 class="text-sm font-semibold text-[var(--clay-ink)]">Admin Controls</h3>
                            <form wire:submit="mergeDuplicate" class="space-y-2">
                                <label for="mergeDupId" class="block text-xs font-medium text-[var(--ink)]">Merge duplicate customer ID into #{{ $selectedCustomer->id }}</label>
                                <div class="flex gap-2">
                                    <input id="mergeDupId" type="number" min="1" wire:model.defer="mergeDuplicateId" placeholder="Duplicate ID" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                                    <button type="submit" class="min-h-11 shrink-0 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-bold text-[var(--ink)]">
                                        Merge
                                    </button>
                                </div>
                                @error('mergeDuplicateId') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                            </form>
                            @if ($selectedCustomer->is_active)
                                <form wire:submit="blockCustomer" class="space-y-2">
                                    <input type="text" wire:model="blockReason" aria-label="Reason for blocking" placeholder="Reason for blocking" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                                    @error('blockReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                                    <button type="submit" class="min-h-11 w-full rounded-xl border border-[var(--clay)] text-sm font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10">
                                        Block Customer
                                    </button>
                                </form>
                            @else
                                <button type="button" wire:click="unblockCustomer" class="min-h-11 w-full rounded-xl border border-[var(--court)] text-sm font-semibold text-[var(--court-dark)] sm:hover:bg-[var(--court)]/10">
                                    Unblock Customer
                                </button>
                            @endif

                            <button type="button" wire:click="anonymizeCustomer" class="min-h-11 w-full rounded-xl bg-[var(--clay-ink)] text-sm font-semibold text-white">
                                Anonymize / Delete PII
                            </button>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Booking History</h3>
                        @forelse ($selectedBookings as $booking)
                            <a href="{{ route('front-desk.calendar', ['booking' => $booking->id]) }}" class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-xs sm:hover:border-[var(--court)]">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[var(--ink)] tabular-nums">{{ $booking->start_at->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</p>
                                    <p class="truncate text-[var(--ink-soft)]">{{ $booking->court?->name ?? 'Court' }}</p>
                                </div>
                                <span class="shrink-0 font-semibold uppercase">{{ $booking->status->label() }}</span>
                            </a>
                        @empty
                            <p class="text-xs text-[var(--ink-soft)]">No bookings recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
