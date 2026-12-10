<div class="space-y-4 min-w-0">
    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Audit Log</h1>
            <p class="text-sm text-[var(--ink-soft)]">Immutable trail of booking, payment, rental, and configuration changes.</p>
        </div>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
            <select wire:model.live="userFilter" aria-label="Filter by actor" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none">
                <option value="">All users</option>
                @foreach ($actors as $actor)
                    <option value="{{ $actor->id }}">{{ $actor->name }}</option>
                @endforeach
            </select>

            <input
                type="search"
                wire:model.live.debounce.250ms="actionFilter"
                placeholder="Filter by action key..."
                aria-label="Filter by action"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
            >

            <input
                type="date"
                wire:model.live="dateFilter"
                aria-label="Filter by date"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
            >
        </div>
    </div>

    @if ($logs->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
            <p class="text-base font-semibold text-[var(--ink)]">No audit entries match</p>
        </div>
    @else
        {{-- Mobile Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($logs as $log)
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <span class="rounded-full bg-[var(--paper)] px-2.5 py-0.5 text-xs font-semibold text-[var(--ink)]">
                            {{ $log->action }}
                        </span>
                        <span class="shrink-0 text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ optional($log->created_at)->setTimezone('Asia/Manila')->format('M j, g:i A') }}
                        </span>
                    </div>
                    <p class="text-xs text-[var(--ink-soft)]">
                        {{ $log->user?->name ?? 'System' }} &middot; {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                    </p>
                    @if ($log->after_json)
                        <p class="break-all rounded-lg bg-[var(--paper)] p-2 font-mono text-xs text-[var(--ink-soft)]">
                            {{ json_encode($log->after_json) }}
                        </p>
                    @endif
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">
                    <tr>
                        <th class="px-4 py-3">Time (Manila)</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Subject</th>
                        <th class="px-4 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)]">
                    @foreach ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-[var(--ink-soft)] tabular-nums">
                                {{ optional($log->created_at)->setTimezone('Asia/Manila')->format('Y-m-d g:i A') }}
                            </td>
                            <td class="px-4 py-3 font-medium text-[var(--ink)]">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-[var(--paper)] px-2.5 py-0.5 text-xs font-semibold text-[var(--ink)]">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-[var(--ink-soft)] tabular-nums">
                                {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[var(--ink-soft)] break-all">
                                {{ $log->after_json ? json_encode($log->after_json) : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>
            {{ $logs->links() }}
        </div>
    @endif
</div>
