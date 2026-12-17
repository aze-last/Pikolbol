<div class="space-y-4 min-w-0" x-effect="document.body.style.overflow = @json($showCreateModal || $selectedSession !== null) ? 'hidden' : ''">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Open Play Sessions</h1>
            <p class="text-sm text-[var(--ink-soft)]">Schedule drop-in mixers, auto-block court slots, and manage player check-ins.</p>
        </div>

        <button
            type="button"
            wire:click="openCreateModal"
            class="min-h-11 rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] transition shrink-0"
        >
            New Open Play
        </button>
    </div>

    @if (session('open_play_flash'))
        <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('open_play_flash') }}
        </div>
    @endif

    @if ($sessions->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center space-y-3">
            <p class="text-base font-semibold text-[var(--ink)]">No Open Play sessions scheduled yet</p>
            <button
                type="button"
                wire:click="openCreateModal"
                class="min-h-11 rounded-xl bg-[var(--court)] px-5 text-sm font-semibold text-white"
            >
                Create the first session
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($sessions as $session)
                @php
                    $startManila = $session->start_at->toImmutable()->setTimezone('Asia/Manila');
                    $endManila = $session->end_at->toImmutable()->setTimezone('Asia/Manila');
                @endphp
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-[var(--ink)] truncate">{{ $session->title }}</h2>
                            <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                                {{ $startManila->format('D, M j \a\t g:i A') }} &ndash; {{ $endManila->format('g:i A') }} &bull; {{ $session->court?->name }}
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold shrink-0 {{ $session->status === $scheduledStatus ? 'bg-[var(--ball)] text-[var(--ink)]' : 'bg-[var(--clay-tint)] text-[var(--clay-ink)]' }}">
                            {{ $session->status->label() }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--ink-soft)] tabular-nums">
                        <span>Players: <strong class="text-[var(--ink)]">{{ $session->spotsTaken() }}/{{ $session->max_players }}</strong></span>
                        <span>Skill: <strong class="text-[var(--ink)]">{{ $session->skillRangeLabel() }}</strong></span>
                        <span>Fee: <strong class="text-[var(--ink)]">&#8369;{{ number_format((int) round($session->price_per_player_centavos / 100)) }}</strong></span>
                    </div>

                    <button
                        type="button"
                        wire:click="openRoster({{ $session->id }})"
                        class="min-h-11 w-full rounded-full border border-[var(--line)] bg-[var(--mist)] px-4 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)]"
                    >
                        Manage roster
                    </button>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Create Session Modal --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 p-0 sm:p-4" role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-lg max-h-[90dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Schedule Open Play</h2>
                    <button type="button" wire:click="closeCreateModal" class="min-h-11 min-w-11 rounded-xl border border-[var(--line)] text-base font-bold">&times;</button>
                </div>

                @if ($formError !== '')
                    <div role="alert" class="rounded-xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3 text-sm text-[var(--ink)]">{{ $formError }}</div>
                @endif

                <form wire:submit="createSession" class="space-y-3">
                    <div>
                        <label for="opTitle" class="block text-xs font-semibold text-[var(--ink)]">Title</label>
                        <input id="opTitle" type="text" wire:model="title" placeholder="Friday Night Mixer" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        @error('title') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="opCourt" class="block text-xs font-semibold text-[var(--ink)]">Court</label>
                            <select id="opCourt" wire:model="courtId" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                                @foreach ($courts as $court)
                                    <option value="{{ $court->id }}">{{ $court->name }} ({{ ucfirst($court->type->value) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="opDate" class="block text-xs font-semibold text-[var(--ink)]">Date (Manila)</label>
                            <input id="opDate" type="date" wire:model="sessionDate" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="opStart" class="block text-xs font-semibold text-[var(--ink)]">Start time</label>
                            <input id="opStart" type="time" wire:model="startTime" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                        <div>
                            <label for="opEnd" class="block text-xs font-semibold text-[var(--ink)]">End time</label>
                            <input id="opEnd" type="time" wire:model="endTime" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label for="opMax" class="block text-xs font-semibold text-[var(--ink)]">Max players</label>
                            <input id="opMax" type="number" min="2" max="40" wire:model="maxPlayers" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                        <div>
                            <label for="opFee" class="block text-xs font-semibold text-[var(--ink)]">Fee (&#8369;)</label>
                            <input id="opFee" type="number" min="0" wire:model="pricePesos" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                        <div>
                            <label for="opMinSkill" class="block text-xs font-semibold text-[var(--ink)]">Min skill</label>
                            <input id="opMinSkill" type="number" step="0.5" min="1" max="6" wire:model="minSkill" placeholder="Any" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                        <div>
                            <label for="opMaxSkill" class="block text-xs font-semibold text-[var(--ink)]">Max skill</label>
                            <input id="opMaxSkill" type="number" step="0.5" min="1" max="6" wire:model="maxSkill" placeholder="Any" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        </div>
                    </div>

                    <button type="submit" class="min-h-11 w-full rounded-xl bg-[var(--court)] px-5 text-sm font-semibold text-white">
                        Create session &amp; block court
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Roster Drawer --}}
    @if ($selectedSession !== null)
        <div class="fixed inset-0 z-50 flex justify-end bg-black/50" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg h-[100dvh] overflow-y-auto bg-[var(--card)] p-5 space-y-4 shadow-xl" style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
                <div class="flex items-start justify-between gap-2 border-b border-[var(--line)] pb-3">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--ink)]">{{ $selectedSession->title }}</h2>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ $selectedSession->spotsTaken() }}/{{ $selectedSession->max_players }} spots &bull; {{ $selectedSession->skillRangeLabel() }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeRoster" class="min-h-11 min-w-11 rounded-xl border border-[var(--line)] text-base font-bold">&times;</button>
                </div>

                @if ($drawerError !== '')
                    <div role="alert" class="rounded-xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3 text-sm text-[var(--ink)]">{{ $drawerError }}</div>
                @endif

                <div class="space-y-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-[var(--ink-soft)]">Player Roster</h3>
                    @forelse ($selectedSession->signups as $signup)
                        <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[var(--ink)] truncate">{{ $signup->user?->name ?? $signup->guest_name ?? 'Guest Player' }}</p>
                                    <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                                        {{ $signup->user?->phone ?? $signup->guest_phone }} &bull; Skill {{ $signup->user?->skill_level ?? $signup->guest_skill_level ?? '—' }} &bull; Paid &#8369;{{ number_format((int) round($signup->paid_centavos / 100)) }}
                                    </p>
                                </div>
                                <span class="rounded-full bg-[var(--card)] border border-[var(--line)] px-2.5 py-0.5 text-xs font-semibold">
                                    {{ $signup->status->label() }}
                                </span>
                            </div>

                            @if ($signup->status->occupiesSpot())
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="markPaid({{ $signup->id }})" class="min-h-11 rounded-lg border border-[var(--line)] bg-[var(--card)] px-3 text-xs font-semibold">Mark paid</button>
                                    <button type="button" wire:click="markAttended({{ $signup->id }})" class="min-h-11 rounded-lg bg-[var(--court)] px-3 text-xs font-semibold text-white">Mark attended</button>
                                    <button type="button" wire:click="markNoShow({{ $signup->id }})" class="min-h-11 rounded-lg border border-[var(--clay)] px-3 text-xs font-semibold text-[var(--clay-ink)]">No show</button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-[var(--ink-soft)]">No players joined yet.</p>
                    @endforelse
                </div>

                @if ($selectedSession->status === $scheduledStatus)
                    <div class="border-t border-[var(--line)] pt-4 space-y-2">
                        <label for="opCancelReason" class="block text-xs font-semibold text-[var(--ink)]">Cancel session reason</label>
                        <input id="opCancelReason" type="text" wire:model="cancelReason" placeholder="Reason for cancelling session" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base">
                        <button type="button" wire:click="cancelSelectedSession" class="min-h-11 w-full rounded-xl bg-[var(--clay-ink)] px-4 text-sm font-semibold text-white">
                            Cancel Open Play session
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
