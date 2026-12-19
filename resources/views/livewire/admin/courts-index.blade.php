<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight text-[var(--ink)]">Courts</h1>
            <p class="text-sm text-[var(--ink-soft)]">Manage court types, surfaces, display order, and active availability.</p>
        </div>
        <button type="button" wire:click="startCreate" class="min-h-11 rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 active:scale-[0.97] sm:hover:bg-[var(--court-dark)]">
            New Court
        </button>
    </div>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold text-[var(--ink)]">
                {{ $editingId ? 'Edit Court' : 'Create Court' }}
            </h2>
            @php $formActive = filter_var($is_active, FILTER_VALIDATE_BOOLEAN); @endphp
            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $formActive ? 'border-[var(--active)]/35 bg-[var(--active-tint)] text-[var(--active-ink)]' : 'border-[var(--clay)]/35 bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $formActive ? 'bg-[var(--active)]' : 'bg-[var(--clay-ink)]' }}" aria-hidden="true"></span>
                {{ $formActive ? 'Active' : 'Inactive' }}
            </span>
        </div>

        <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <input type="hidden" wire:model="editingId" />

            <div>
                <label for="courtName" class="block text-sm font-medium text-[var(--ink)] mb-1">Name</label>
                <input id="courtName" wire:model="name" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none" maxlength="100" required />
                @error('name')
                    <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="courtType" class="block text-sm font-medium text-[var(--ink)] mb-1">Type</label>
                <select id="courtType" wire:model="type" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                    <option value="indoor">Indoor</option>
                    <option value="outdoor">Outdoor</option>
                </select>
                @error('type')
                    <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="courtSurface" class="block text-sm font-medium text-[var(--ink)] mb-1">Surface</label>
                <input id="courtSurface" wire:model="surface" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none" maxlength="100" />
                @error('surface')
                    <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="courtSort" class="block text-sm font-medium text-[var(--ink)] mb-1">Sort Order</label>
                    <input id="courtSort" wire:model.number="sort_order" type="number" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" min="0" required />
                </div>

                <div>
                    <label for="courtActive" class="block text-sm font-medium text-[var(--ink)] mb-1">Status</label>
                    <select id="courtActive" wire:model="is_active" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                        <option value="true">Active</option>
                        <option value="false">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="sm:col-span-2">
                <label for="courtNotes" class="block text-sm font-medium text-[var(--ink)] mb-1">Notes</label>
                <textarea id="courtNotes" wire:model="notes" rows="2" class="w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none" maxlength="500"></textarea>
                @error('notes')
                    <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 flex flex-col sm:flex-row gap-2">
                <button type="submit" class="min-h-11 flex-1 rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 active:scale-[0.98] sm:hover:bg-[var(--court-dark)]">
                    {{ $editingId ? 'Update' : 'Create' }}
                </button>
                <button type="button" wire:click="startCreate" class="min-h-11 flex-1 rounded-full border border-[var(--line)] bg-[var(--mist)] px-5 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)]">
                    Cancel
                </button>
            </div>
        </form>
    </section>

    <!-- Mobile stacked card list -->
    <div class="md:hidden space-y-3">
        @foreach ($courts->sortBy('sort_order') as $court)
            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-base font-bold text-[var(--ink)] truncate">{{ $court->name }}</p>
                        <p class="text-xs text-[var(--ink-soft)]">
                            {{ ucfirst($court->type->value) }}{{ $court->surface ? ' · '.$court->surface : '' }} · Order {{ $court->sort_order }}
                        </p>
                    </div>
                    <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $court->is_active ? 'border-[var(--active)]/35 bg-[var(--active-tint)] text-[var(--active-ink)]' : 'border-[var(--clay)]/35 bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $court->is_active ? 'bg-[var(--active)]' : 'bg-[var(--clay-ink)]' }}" aria-hidden="true"></span>
                        {{ $court->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="startEdit({{ $court->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">Edit</button>
                    <button type="button" wire:click="toggleActive({{ $court->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--court-dark)]">
                        {{ $court->is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                    <button type="button" wire:click="moveUp({{ $court->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">Up</button>
                    <button type="button" wire:click="moveDown({{ $court->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">Down</button>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-[0.06em] text-[var(--ink-soft)]">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Surface</th>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line)]">
                @foreach ($courts->sortBy('sort_order') as $court)
                    <tr class="sm:hover:bg-[var(--paper)]">
                        <td class="px-4 py-3 font-medium text-[var(--ink)]">{{ $court->name }}</td>
                        <td class="px-4 py-3 text-[var(--ink)]">{{ ucfirst($court->type->value) }}</td>
                        <td class="px-4 py-3 text-[var(--ink-soft)]">{{ $court->surface ?? '—' }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ $court->sort_order }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $court->is_active ? 'border-[var(--active)]/35 bg-[var(--active-tint)] text-[var(--active-ink)]' : 'border-[var(--clay)]/35 bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $court->is_active ? 'bg-[var(--active)]' : 'bg-[var(--clay-ink)]' }}" aria-hidden="true"></span>
                                {{ $court->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                <button type="button" wire:click="startEdit({{ $court->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">Edit</button>
                                <button type="button" wire:click="toggleActive({{ $court->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--court-dark)] sm:hover:bg-[var(--paper)]">
                                    {{ $court->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                                <button type="button" wire:click="moveUp({{ $court->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">Up</button>
                                <button type="button" wire:click="moveDown({{ $court->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">Down</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
