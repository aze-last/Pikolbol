<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div class="rounded-md bg-green-100 p-4 text-green-800 text-sm max-w-md mb-4">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <!-- Create/Edit Form (mobile: md:hidden) -->
        <div class="md:hidden space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="name">Name</label>
                <input type="text" wire:model.defer="name" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="name" placeholder="Rental item name">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="stock_total">Stock Total</label>
                <input type="number" wire:model.defer="stock_total" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="stock_total" min="0" placeholder="0">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="pricePesos">Price (PHP)</label>
                <input type="text" wire:model.defer="pricePesos" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="pricePesos" placeholder="50.00">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="block_minutes">Block Minutes</label>
                <input type="number" wire:model.defer="block_minutes" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="block_minutes" min="15" placeholder="60">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="lateFeePesos">Late Fee (PHP)</label>
                <input type="text" wire:model.defer="lateFeePesos" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="lateFeePesos" placeholder="25.00">
            </div>
            @if ($editingId !== null)
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="depositPesos">Deposit (PHP)</label>
                <input type="text" wire:model.defer="depositPesos" class="w-full rounded-md border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) transition-colors" id="depositPesos" placeholder="0.00">
            </div>
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2" for="is_active">Active</label>
                <div class="flex items-center space-x-2">
                    <input type="checkbox" wire:model="is_active" class="check-box cursor-pointer rounded border var(--border) var(--ring-inset) var(--ring-2px var(--gray-200)) var:ring var(--gray-200) focus:var(--ring-2) focus:border-2 var(--focus-ring) h-4 w-4 transition-colors" id="is_active" {{ $is_active ? 'checked' : '' }}>
                    <span class="text-sm text-gray-600">Active</span>
                </div>
            </div>
            <button wire:submit="save" class="mt-4 rounded-md px-4 py-2 var(--button-bg) var(--button-hover-bg) text-sm font-medium var(--button-text) hover:var(--button-hover-text) transition-colors">
                {{ $editingId !== null ? 'Update' : 'Create' }} Rental Item
            </button>
        </div>

        <!-- Desktop Table (hidden md:block) -->
        <div class="hidden md:block">
            <table class="w-full collapse var(--table)">
                <thead>
                    <tr class="var(--thead)">
                        <th class="var(--th) text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="var(--th) text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th class="var(--th) text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        <th class="var(--th) text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Block Min</th>
                        <th class="var(--th) text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Late Fee</th>
                        @if (auth()->user()?->is_active && auth()->user()?->isAdmin())
                        <th class="var(--th) text-right px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="var(--tbody)">
                    @foreach ($rentalItems as $item)
                    <tr class="var(--tr) even:var(--even-row)">
                        <td class="var(--td) font-medium px-6 py-4 whitespace-nowrap">{{ $item->name }}</td>
                        <td class="var(--td) px-6 py-4">{{ $item->stock_total }}</td>
                        <td class="var(--td) px-6 py-4">{{ '₱ ' . number_format($item->price_per_block_centavos / 100, 2) }}</td>
                        <td class="var(--td) px-6 py-4">{{ $item->block_minutes }}</td>
                        <td class="var(--td) px-6 py-4">{{ '₱ ' . number_format($item->late_fee_per_block_centavos / 100, 2) }}</td>
                        @if (auth()->user()?->is_active && auth()->user()?->isAdmin())
                        <td class="var(--td) text-right px-6 py-4">
                            <button class="var(--btn) text-sm var(--btn-text) underline underline-offset-2 var(--underline-offset) hover:var(--btn-hover) transition-colors" wire:click="startEdit({$item->id})">Edit</button>
                            <button class="var(--btn) text-sm var(--btn-text) underline underline-offset-2 var(--underline-offset) hover:var(--btn-hover) transition-colors" wire:click="toggleActive({$item->id})">{{ $item->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>