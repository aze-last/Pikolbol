<div class="space-y-6 min-w-0">

    @if (session('status'))
    <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">{{ session('status') }}</div>
    @endif

    <h2 class="font-[family-name:var(--font-display)] text-2xl font-bold text-[var(--ink)]">Hours &amp; Closures</h2>

    <!-- Save Hours form -->
    <form wire:submit="saveHours" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-6 space-y-4">
        @foreach ($dayNames as $d => $dayName)
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
            <div>
                <label class="inline-flex items-center gap-2 min-h-11 cursor-pointer">
                    {{ $dayName }}
                    <input type="checkbox" wire:model="hours.{{ $d }}.is_closed" class="h-5 w-5 accent-[var(--court)]"> Closed
                </label>
            </div>
            <div>
                <input type="time" wire:model="hours.{{ $d }}.open_time" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
            </div>
            <div>
                <input type="time" wire:model="hours.{{ $d }}.close_time" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
            </div>
            @error("hours.{$d}.close_time")
            <p class="text-xs text-[var(--clay)]">{{ $message }}</p>
            @enderror
        </div>
        @endforeach
        <button type="submit" class="min-h-11 px-5 rounded-full bg-[var(--court)] hover:bg-[var(--court-dark)] text-white text-sm font-semibold">Save Hours</button>
    </form>

    <!-- Add Closure form -->
    <form wire:submit="addClosure" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-6 space-y-4">
        <div>
            <label class="block text-base min-h-11">Date</label>
            <input type="date" wire:model="closureDate" class="text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
            @error('closureDate')
            <p class="text-xs text-[var(--clay)]">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-base min-h-11">Reason</label>
            <input type="text" wire:model="closureReason" class="text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]" placeholder="Reason">
            @error('closureReason')
            <p class="text-xs text-[var(--clay)]">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-base min-h-11">Court</label>
            <select wire:model="closureCourtId" class="text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
                <option value="">All Courts</option>
                @foreach ($courts as $court)
                <option value="{{ $court->id }}">{{ $court->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="min-h-11 px-5 rounded-full bg-[var(--court)] hover:bg-[var(--court-dark)] text-white text-sm font-semibold">Add Closure</button>
    </form>

    <!-- Closures list -->
    <div class="mt-6">
        <!-- Mobile cards (hidden on md+) -->
        <div class="md:hidden space-y-3">
            @foreach ($closures as $closure)
            <div class="bg-[var(--card)] border-[var(--line)] rounded-lg p-3 min-h-11 flex flex-col justify-between">
                <div>
                    <p class="font-medium text-[var(--court)]">{{ $closure->reason }}</p>
                    <p class="text-xs text-[var(--ink-soft)]">{{ $closure->date?->format('Y-m-d') }}</p>
                </div>
                <div class="flex justify-end">
                    <button wire:click="deleteClosure({{ $closure->id }})" class="rounded border-[var(--line)] bg-[var(--court)] text-white text-xs px-2 py-1 min-h-11">Delete</button>
                </div>
            </div>
            @endforeach
            @if (empty($closures))
            <p class="text-[var(--ink-soft)] text-xs min-h-11">No closures</p>
            @endif
        </div>

        <!-- Desktop table (hidden on md-) -->
        <div class="hidden md:block">
            <table class="w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] min-h-32">
                <thead>
                    <tr class="text-xs font-medium text-[var(--ink-soft)] border-b border-[var(--line)]">
                        <th class="p-2 col-span-1">Date</th>
                        <th class="p-2 col-span-1">Reason</th>
                        <th class="p-2 col-span-1">Court</th>
                        <th class="p-2 text-right">Delete</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($closures as $closure)
                    <tr class="text-base border-b border-[var(--line)] hover:bg-[var(--court)]">
                        <td class="p-2">{{ $closure->date?->format('Y-m-d') }}</td>
                        <td class="p-2">{{ $closure->reason }}</td>
                        <td class="p-2">
                            @if ($closure->court_id)
                            {{ $closure->court->name }}
                            @else
                            All Courts
                            @endif
                        </td>
                        <td class="p-2 text-right">
                            <button wire:click="deleteClosure({{ $closure->id }})" class="rounded border-[var(--line)] bg-[var(--court)] text-white text-xs px-2 py-1 min-h-11">Delete</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>