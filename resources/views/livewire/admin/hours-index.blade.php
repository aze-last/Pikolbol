<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <h1 class="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight text-[var(--ink)]">Hours &amp; Closures</h1>
        <p class="text-sm text-[var(--ink-soft)]">Configure weekly club hours and holiday or maintenance blockouts.</p>
    </div>

    <form wire:submit="saveHours" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Weekly Operating Hours</h2>
            <button type="submit" class="min-h-11 px-5 rounded-full bg-[var(--court)] sm:hover:bg-[var(--court-dark)] text-white text-sm font-semibold transition-[transform,background-color] duration-150 active:scale-[0.98]">
                Save Hours
            </button>
        </div>

        <div class="divide-y divide-[var(--line)]">
            @foreach ($dayNames as $d => $dayName)
                <div class="py-3 grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
                    <label class="inline-flex items-center justify-between md:justify-start gap-3 min-h-11 cursor-pointer text-sm font-semibold text-[var(--ink)]">
                        <span class="w-24">{{ $dayName }}</span>
                        <span class="inline-flex items-center gap-2 text-xs text-[var(--ink-soft)]">
                            <input type="checkbox" wire:model="hours.{{ $d }}.is_closed" class="h-5 w-5 accent-[var(--court)]">
                            Closed
                        </span>
                    </label>
                    <input type="time" wire:model="hours.{{ $d }}.open_time" aria-label="{{ $dayName }} open time" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] tabular-nums">
                    <input type="time" wire:model="hours.{{ $d }}.close_time" aria-label="{{ $dayName }} close time" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)] tabular-nums">
                    @error("hours.{$d}.close_time")
                        <p class="md:col-span-3 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
    </form>

    <form wire:submit="addClosure" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-6 space-y-4">
        <h2 class="text-base font-bold text-[var(--ink)]">Add Closure</h2>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="closureDate" class="block text-sm font-medium text-[var(--ink)] mb-1">Date</label>
                <input id="closureDate" type="date" wire:model="closureDate" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
                @error('closureDate')
                    <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="closureReason" class="block text-sm font-medium text-[var(--ink)] mb-1">Reason</label>
                <input id="closureReason" type="text" wire:model="closureReason" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]" placeholder="Maintenance or holiday">
                @error('closureReason')
                    <p class="text-xs text-[var(--clay-ink)] mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="closureCourt" class="block text-sm font-medium text-[var(--ink)] mb-1">Court</label>
                <select id="closureCourt" wire:model="closureCourtId" class="w-full text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-[var(--ink)]">
                    <option value="">All Courts</option>
                    @foreach ($courts as $court)
                        <option value="{{ $court->id }}">{{ $court->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <button type="submit" class="min-h-11 px-5 rounded-xl bg-[var(--court)] sm:hover:bg-[var(--court-dark)] text-white text-sm font-semibold transition-[transform,background-color] duration-150 active:scale-[0.98]">
            Add Closure
        </button>
    </form>

    <div>
        <div class="md:hidden space-y-3">
            @forelse ($closures as $closure)
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-[var(--ink)] break-words">{{ $closure->reason }}</p>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ $closure->date?->format('Y-m-d') }} &middot; {{ $closure->court_id ? $closure->court?->name : 'All Courts' }}
                        </p>
                    </div>
                    <button type="button" wire:click="deleteClosure({{ $closure->id }})" class="min-h-11 shrink-0 rounded-xl border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-3 text-xs font-semibold text-[var(--clay-ink)]">
                        Delete
                    </button>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-6 text-center text-sm text-[var(--ink-soft)]">No scheduled closures</p>
            @endforelse
        </div>

        <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-[0.06em] text-[var(--ink-soft)]">
                    <tr>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Court</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)]">
                    @forelse ($closures as $closure)
                        <tr class="sm:hover:bg-[var(--paper)]">
                            <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ $closure->date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-[var(--ink)]">{{ $closure->reason }}</td>
                            <td class="px-4 py-3 text-[var(--ink-soft)]">{{ $closure->court_id ? $closure->court?->name : 'All Courts' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" wire:click="deleteClosure({{ $closure->id }})" class="min-h-11 rounded-lg border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-3 text-xs font-semibold text-[var(--clay-ink)]">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-sm text-[var(--ink-soft)]">No scheduled closures</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
