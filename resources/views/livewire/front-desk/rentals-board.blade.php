<div class="space-y-4 min-w-0" wire:poll.10s>
    @if ($pendingAddonCount > 0)
        <div role="status" class="rounded-xl border border-[var(--amber)] bg-[var(--amber-tint)] px-4 py-3 text-sm font-semibold text-[var(--amber-ink)] flex items-center justify-between gap-2">
            <span>{{ $pendingAddonCount }} late gear add-on{{ $pendingAddonCount === 1 ? '' : 's' }} waiting for hand-over</span>
            <span class="rounded-full bg-[var(--amber)] px-2.5 py-0.5 text-xs font-extrabold text-[var(--ink)] tabular-nums">{{ $pendingAddonCount }}</span>
        </div>
    @endif

    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">
            {{ session('status') }}
        </div>
    @endif

    @if ($boardError)
        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-4 py-3 text-sm font-medium text-[var(--clay-ink)]">
            {{ $boardError }}
        </div>
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Rentals Board</h1>
                <p class="text-sm text-[var(--ink-soft)] tabular-nums">
                    {{ $activeCount }} active rentals tracked across lanes
                    @if ($pendingAddonCount > 0)
                        &bull; <span class="font-bold text-[var(--amber-ink)]">{{ $pendingAddonCount }} add-on pending</span>
                    @endif
                </p>
            </div>

            <button
                type="button"
                wire:click="openWalkInModal"
                class="min-h-11 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-4 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150"
            >
                New Walk-In Rental
            </button>
        </div>

        @if ($stockSummary->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($stockSummary as $entry)
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[var(--line)] bg-[var(--mist)] px-3 py-1 text-xs font-medium text-[var(--ink)] tabular-nums">
                        <span>{{ $entry['item']->name }}</span>
                        <span class="font-bold {{ $entry['available'] > 0 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                            {{ $entry['available'] }} left
                        </span>
                    </span>
                @endforeach
            </div>
        @endif

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <select
                wire:model.live="itemFilter"
                aria-label="Filter rental item"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
            >
                <option value="all">All items</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </select>

            <input
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="Search renter, phone, item..."
                aria-label="Search rentals"
                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none sm:w-64"
            >

            <button
                type="button"
                wire:click="$toggle('showHistory')"
                class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--mist)] px-4 text-sm font-semibold text-[var(--ink)] sm:ml-auto sm:hover:border-[var(--court)]"
            >
                {{ $showHistory ? 'Hide History' : 'Show History ('.$historyRentals->count().')' }}
            </button>
        </div>
    </div>

    @php
        $laneDefinitions = [
            'reserved' => ['label' => 'Reserved', 'accent' => 'border-[var(--sky)]/40 text-[var(--sky-ink)]'],
            'out' => ['label' => 'Out', 'accent' => 'border-[var(--court)]/40 text-[var(--court-dark)]'],
            'due_soon' => ['label' => 'Due Soon', 'accent' => 'border-[var(--amber)]/40 text-[var(--amber-ink)]'],
            'late' => ['label' => 'Late', 'accent' => 'border-[var(--clay)]/40 text-[var(--clay-ink)]'],
        ];
    @endphp

    @if ($activeCount === 0 && ! $showHistory)
        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
            <p class="text-base font-semibold text-[var(--ink)]">No rentals in queue</p>
            <p class="max-w-md text-sm text-[var(--ink-soft)]">
                Attach paddles or ball sets inside any booking drawer, or issue a walk-in rental ticket here.
            </p>
        </div>
    @endif

    {{-- Mobile Lane Tabs --}}
    <div class="space-y-3 md:hidden">
        <div class="grid grid-cols-2 gap-2">
            @foreach ($laneDefinitions as $laneKey => $laneMeta)
                <button
                    type="button"
                    wire:click="$set('mobileLane', '{{ $laneKey }}')"
                    class="min-h-11 rounded-xl border px-3 text-sm font-semibold tabular-nums {{ $mobileLane === $laneKey ? 'border-[var(--court)] bg-[var(--court)] text-white' : 'border-[var(--line)] bg-[var(--card)] text-[var(--ink)]' }}"
                >
                    {{ $laneMeta['label'] }} ({{ $lanes[$laneKey]->count() }})
                </button>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse ($lanes[$mobileLane] ?? [] as $rental)
                @include('livewire.front-desk.partials.rental-card', ['rental' => $rental, 'rentalService' => $rentalService])
            @empty
                <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-6 text-center text-sm text-[var(--ink-soft)]">
                    No rentals in {{ $laneDefinitions[$mobileLane]['label'] ?? 'lane' }}.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Desktop 4-Column Board --}}
    <div class="hidden md:grid md:grid-cols-4 gap-4 items-start">
        @foreach ($laneDefinitions as $laneKey => $laneMeta)
            <section class="flex min-w-0 flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-3">
                <header class="flex items-center justify-between border-b border-[var(--line)] pb-2">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-[var(--ink)]">{{ $laneMeta['label'] }}</h2>
                    <span class="rounded-full border px-2 py-0.5 text-xs font-bold tabular-nums {{ $laneMeta['accent'] }}">
                        {{ $lanes[$laneKey]->count() }}
                    </span>
                </header>

                <div class="space-y-3">
                    @forelse ($lanes[$laneKey] as $rental)
                        @include('livewire.front-desk.partials.rental-card', ['rental' => $rental, 'rentalService' => $rentalService])
                    @empty
                        <p class="py-4 text-center text-xs text-[var(--ink-soft)]">Empty lane</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    @if ($showHistory && $historyRentals->isNotEmpty())
        <section class="space-y-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
            <h2 class="text-sm font-bold uppercase tracking-wide text-[var(--ink)]">Returned &amp; Closed History</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                @foreach ($historyRentals as $rental)
                    @include('livewire.front-desk.partials.rental-card', ['rental' => $rental, 'rentalService' => $rentalService])
                @endforeach
            </div>
        </section>
    @endif

    @if ($showWalkInModal)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="New walk-in rental">
            <div class="absolute inset-0 bg-black/60" wire:click="closeWalkInModal" aria-hidden="true"></div>
            <form wire:submit="createWalkInRental" class="relative flex h-[100dvh] w-full max-w-md flex-col justify-between overflow-y-auto bg-[var(--card)] p-4 pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:rounded-2xl">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-[var(--ink)]">New Walk-In Rental</h2>
                        <button type="button" wire:click="closeWalkInModal" class="min-h-11 min-w-11 rounded-lg text-lg text-[var(--ink)]" aria-label="Close">&times;</button>
                    </div>

                    @if ($walkInError)
                        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-3 py-2 text-sm font-medium text-[var(--clay-ink)]">
                            {{ $walkInError }}
                        </div>
                    @endif

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Item
                        <select wire:model="walkInItemId" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            @foreach ($stockSummary as $entry)
                                <option value="{{ $entry['item']->id }}">
                                    {{ $entry['item']->name }} ({{ $entry['available'] }} left · ₱{{ number_format($entry['item']->price_per_block_centavos / 100, 2) }}/{{ $entry['item']->block_minutes }}m)
                                </option>
                            @endforeach
                        </select>
                        @error('walkInItemId') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Quantity
                        <input type="number" min="1" wire:model="walkInQty" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                        @error('walkInQty') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Customer name
                        <input type="text" wire:model="walkInCustomerName" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('walkInCustomerName') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Phone
                        <input type="tel" wire:model="walkInCustomerPhone" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('walkInCustomerPhone') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>

                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Duration
                        <select wire:model="walkInDurationMinutes" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            <option value="60">60 minutes</option>
                            <option value="90">90 minutes</option>
                            <option value="120">120 minutes</option>
                        </select>
                        @error('walkInDurationMinutes') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="closeWalkInModal" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">Cancel</button>
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--court)] text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">Issue Walk-In</button>
                </div>
            </form>
        </div>
    @endif

    @if ($waivingRentalId !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="Waive late fee">
            <div class="absolute inset-0 bg-black/60" wire:click="closeWaiveModal" aria-hidden="true"></div>
            <form wire:submit="confirmWaiveFee" class="relative flex h-[100dvh] w-full max-w-md flex-col justify-between bg-[var(--card)] p-4 pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:rounded-2xl">
                <div class="space-y-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Waive Late Fee</h2>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Reason
                        <input type="text" wire:model="waiveReason" placeholder="e.g., First-time courtesy" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('waiveReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="closeWaiveModal" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)]">Cancel</button>
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--court)] text-sm font-semibold text-white">Confirm Waive</button>
                </div>
            </form>
        </div>
    @endif

    @if ($damagingRentalId !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="Mark lost or damaged">
            <div class="absolute inset-0 bg-black/60" wire:click="closeDamageModal" aria-hidden="true"></div>
            <form wire:submit="confirmLostOrDamaged" class="relative flex h-[100dvh] w-full max-w-md flex-col justify-between bg-[var(--card)] p-4 pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:rounded-2xl">
                <div class="space-y-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Mark Lost / Damaged</h2>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Outcome
                        <select wire:model="damageStatus" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                            <option value="damaged">Damaged</option>
                            <option value="lost">Lost</option>
                        </select>
                    </label>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Charge (PHP)
                        <input type="number" step="0.01" min="0" wire:model="damageChargePesos" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none">
                        @error('damageChargePesos') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Incident note
                        <input type="text" wire:model="damageNote" placeholder="Describe damage or loss" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        @error('damageNote') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="closeDamageModal" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)]">Cancel</button>
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--clay-ink)] text-sm font-semibold text-white">Save Incident</button>
                </div>
            </form>
        </div>
    @endif
</div>
