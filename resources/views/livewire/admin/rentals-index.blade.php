<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <h1 class="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight text-[var(--ink)]">Rental Inventory</h1>
        <p class="text-sm text-[var(--ink-soft)]">Configure club gear stock, rental block pricing, late fees, and security deposits.</p>
    </div>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <h2 class="text-base font-bold text-[var(--ink)]">{{ $editingId !== null ? 'Edit Rental Item' : 'Add Rental Item' }}</h2>

        <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="name">Name</label>
                <input type="text" wire:model.defer="name" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--mist)] px-3 text-base text-[var(--ink)] focus:bg-[var(--paper)] focus:border-[var(--court)] focus:outline-none" id="name" placeholder="Carbon Paddle">
                @error('name') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="stock_total">Stock Total</label>
                <input type="number" wire:model.defer="stock_total" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" id="stock_total" min="0" placeholder="0">
                @error('stock_total') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="pricePesos">Price (PHP)</label>
                <input type="text" wire:model.defer="pricePesos" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" id="pricePesos" placeholder="100.00">
                @error('pricePesos') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="block_minutes">Block Minutes</label>
                <input type="number" wire:model.defer="block_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" id="block_minutes" min="15" placeholder="60">
                @error('block_minutes') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="lateFeePesos">Late Fee (PHP)</label>
                <input type="text" wire:model.defer="lateFeePesos" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" id="lateFeePesos" placeholder="50.00">
                @error('lateFeePesos') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-[var(--ink)] mb-1" for="depositPesos">Deposit (PHP, optional)</label>
                <input type="text" wire:model.defer="depositPesos" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" id="depositPesos" placeholder="0.00">
                @error('depositPesos') <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-1">
                <label class="inline-flex items-center gap-2 min-h-11 cursor-pointer text-sm font-medium text-[var(--ink)]" for="is_active">
                    <input type="checkbox" wire:model="is_active" class="h-5 w-5 accent-[var(--court)]" id="is_active">
                    <span>Active in catalog</span>
                </label>

                <button type="submit" class="min-h-11 rounded-xl bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                    {{ $editingId !== null ? 'Update' : 'Create' }} Rental Item
                </button>
            </div>
        </form>
    </section>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        @foreach ($rentalItems as $item)
            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-base font-bold text-[var(--ink)] truncate">{{ $item->name }}</p>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            Stock {{ $item->stock_total }} &middot; &#8369;{{ number_format($item->price_per_block_centavos / 100, 2) }} / {{ $item->block_minutes }}m &middot; Late &#8369;{{ number_format($item->late_fee_per_block_centavos / 100, 2) }}
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-[var(--court)]/15 text-[var(--court-dark)]' : 'bg-[var(--clay)]/15 text-[var(--clay-ink)]' }}">
                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                @if (auth()->user()?->is_active && auth()->user()?->isAdmin())
                    <div class="flex gap-2">
                        <button type="button" wire:click="startEdit({{ $item->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">Edit</button>
                        <button type="button" wire:click="toggleActive({{ $item->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--court-dark)]">{{ $item->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <!-- Desktop Table -->
    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-[0.06em] text-[var(--ink-soft)]">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Block Min</th>
                    <th class="px-4 py-3">Late Fee</th>
                    <th class="px-4 py-3">Status</th>
                    @if (auth()->user()?->is_active && auth()->user()?->isAdmin())
                        <th class="px-4 py-3 text-right">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line)]">
                @foreach ($rentalItems as $item)
                    <tr class="sm:hover:bg-[var(--paper)]">
                        <td class="px-4 py-3 font-medium text-[var(--ink)]">{{ $item->name }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ $item->stock_total }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">&#8369;{{ number_format($item->price_per_block_centavos / 100, 2) }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ $item->block_minutes }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">&#8369;{{ number_format($item->late_fee_per_block_centavos / 100, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-[var(--court)]/15 text-[var(--court-dark)]' : 'bg-[var(--clay)]/15 text-[var(--clay-ink)]' }}">
                                {{ $item->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        @if (auth()->user()?->is_active && auth()->user()?->isAdmin())
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" wire:click="startEdit({{ $item->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)]">Edit</button>
                                    <button type="button" wire:click="toggleActive({{ $item->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--court-dark)]">{{ $item->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
