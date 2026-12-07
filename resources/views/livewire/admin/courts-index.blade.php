<div class="space-y-6 min-w-0">

    @if (session('status')) <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">{{ session('status') }}</div> @endif

    <div>
        <h2 class="text-[var(--ink)] text-xl font-bold">Courts</h2>
        <button wire:click="startCreate" class="inline-flex items-center gap-2 rounded bg-[var(--court)] px-3 py-1.5 text-sm font-medium text-white hover:opacity-90 min-h-11">
            New Court
        </button>
    </div>

    @if ($editingId)
        <p class="text-[var(--ink)] text-xl font-bold">Edit Court</p>
    @else
        <p class="text-[var(--ink)] text-xl font-bold">Create Court</p>
    @endif

    <form wire:submit="save">
        <input type="hidden" wire:model="editingId" />

        <!-- Name -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Name</label>
            <input wire:model="name" type="text"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 resize-none min-h-11"
                maxlength="100" required />
            @error('name')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Type -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Type</label>
            <select wire:model="type"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11">
                <option value="indoor">Indoor</option>
                <option value="outdoor">Outdoor</option>
            </select>
            @error('type')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Surface -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Surface</label>
            <input wire:model="surface" type="text"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 resize-none min-h-11"
                maxlength="100" />
            @error('surface')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Notes -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Notes</label>
            <textarea wire:model="notes"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 resize-y min-h-11"
                maxlength="500"></textarea>
            @error('notes')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Sort Order -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Sort Order</label>
            <input wire:model.number="sort_order" type="number"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11"
                min="0" required />
        </div>

        <!-- Is Active -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Is Active</label>
            <select wire:model="is_active"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus:ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11">
                <option value="true">Yes</option>
                <option value="false">No</option>
            </select>
        </div>

        <!-- Buttons -->
        <div class="flex gap-2 mt-4">
            <button type="submit"
                class="flex-1 bg-[var(--court)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                {{ $editingId ? 'Update' : 'Create' }}
            </button>
            <button type="button"
                wire:click="startCreate"
                class="flex-1 bg-[var(--court-dark)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                Cancel
            </button>
        </div>
    </form>

    <!-- Mobile stacked card list (hidden on md+) -->
    <div class="md:hidden">
        @foreach ($courts->sortBy('sort_order') as $court)
            <div class="bg-[var(--card)] border-[var(--line)] rounded-lg p-3">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[var(--ink)] font-medium">{{ $court->name }}</p>
                        <p class="text-[var(--ink-soft)] text-sm">
                            {{ ucfirst($court->type->value) }} {{ $court->surface ? ', ' . $court->surface : '' }}
                        </p>
                    </div>
                    <div class="flex space-x-2">
                        <button wire:click="startEdit({{ $court->id }})"
                            class="text-[var(--court)] hover:underline text-sm min-h-11">Edit</button>
                        <button wire:click="toggleActive({{ $court->id }})"
                            class="text-[var(--court-dark)] hover:underline text-sm min-h-11">
                            {{ $court->is_active ? 'Inactive' : 'Active' }}
                        </button>
                        <button wire:click="moveUp({{ $court->id }})"
                            class="text-[var(--amber)] hover:underline text-sm min-h-11">Up</button>
                        <button wire:click="moveDown({{ $court->id }})"
                            class="text-[var(--amber)] hover:underline text-sm min-h-11">Down</button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Desktop table (hidden on md-) -->
    <div class="hidden md:block">
        <table class="w-full border-collapse border-[var(--line)]">
            <thead>
                <tr class="border-b-[var(--line)]">
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Name</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Type</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Surface</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Sort Order</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Active</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($courts->sortBy('sort_order') as $court)
                    <tr class="border-b-[var(--line)] hover:bg-[var(--paper)]">
                        <td class="py-2 text-[var(--ink)]">{{ $court->name }}</td>
                        <td class="py-2 text-[var(--ink)]">{{ ucfirst($court->type->value) }}</td>
                        <td class="py-2 text-[var(--ink)]">{{ $court->surface ?? '-' }}</td>
                        <td class="py-2 text-[var(--ink)]">{{ $court->sort_order }}</td>
                        <td class="py-2 text-[var(--ink)]">
                            <span class="{{ $court->is_active ? 'text-green-500' : 'text-red-500' }} font-medium">
                                {{ $court->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="py-2 text-[var(--ink)]">
                            <div class="flex space-x-2">
                                <button wire:click="startEdit({{ $court->id }})"
                                    class="text-[var(--court)] text-sm hover:underline min-h-11">Edit</button>
                                <button wire:click="toggleActive({{ $court->id }})"
                                    class="text-[var(--court-dark)] text-sm hover:underline min-h-11">
                                    {{ $court->is_active ? 'Inactive' : 'Active' }}
                                </button>
                                <button wire:click="moveUp({{ $court->id }})"
                                    class="text-[var(--amber)] text-sm hover:underline min-h-11">Up</button>
                                <button wire:click="moveDown({{ $court->id }})"
                                    class="text-[var(--amber)] text-sm hover:underline min-h-11">Down</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>