<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
            <h1 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Default Hourly Rate</h1>

            <form wire:submit="saveDefaultRate" class="space-y-3">
                <div>
                    <label for="defaultRateInput" class="block text-sm font-medium text-[var(--ink)] mb-1">Default Hourly Rate (&#8369;)</label>
                    <input id="defaultRateInput" wire:model="defaultHourlyPesos" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums focus:border-[var(--court)] focus:outline-none" placeholder="300.00" required />
                    @error('defaultHourlyPesos')
                        <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="min-h-11 flex-1 rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                        Save Rate
                    </button>
                    <button type="button" wire:click="startCreateRule" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--mist)] px-5 text-sm font-semibold text-[var(--ink)] sm:hover:border-[var(--court)]">
                        Reset
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
            <h2 class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">Live Price Preview</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="previewCourt" class="block text-xs font-semibold text-[var(--ink-soft)] mb-1">Court</label>
                    <select id="previewCourt" wire:model.live="previewCourtId" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                        <option value="">-- Select Court --</option>
                        @foreach ($courts as $court)
                            <option value="{{ $court->id }}">{{ $court->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="previewDateInput" class="block text-xs font-semibold text-[var(--ink-soft)] mb-1">Date</label>
                    <input id="previewDateInput" type="date" wire:model.live="previewDate" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" />
                </div>

                <div>
                    <label for="previewStartInput" class="block text-xs font-semibold text-[var(--ink-soft)] mb-1">Start Time</label>
                    <input id="previewStartInput" type="time" wire:model.live="previewStartTime" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" />
                </div>

                <div>
                    <label for="previewDurationInput" class="block text-xs font-semibold text-[var(--ink-soft)] mb-1">Duration (min)</label>
                    <input id="previewDurationInput" type="number" wire:model.live="previewDurationMinutes" min="30" step="30" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" />
                </div>
            </div>

            <div class="rounded-xl border border-[var(--line)] bg-[var(--mist)] p-3.5">
                <p class="text-base font-bold text-[var(--ink)] tabular-nums">Preview Total: &#8369;{{ $previewTotalFormatted }}</p>
                <p class="text-xs text-[var(--ink-soft)] mt-0.5">Matched rule: {{ $previewMatchedRule }}</p>
            </div>
        </section>
    </div>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <h2 class="text-base font-bold text-[var(--ink)]">{{ $ruleId ? 'Edit Price Rule' : 'Create Price Rule' }}</h2>

        <form wire:submit="saveRule" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <input type="hidden" wire:model="ruleId" />

            <div>
                <label for="ruleName" class="block text-sm font-medium text-[var(--ink)] mb-1">Rule Name</label>
                <input id="ruleName" wire:model="name" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="100" required />
                @error('name') <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ruleCourt" class="block text-sm font-medium text-[var(--ink)] mb-1">Court</label>
                <select id="ruleCourt" wire:model="courtId" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    <option value="">All courts</option>
                    @foreach ($courts as $court)
                        <option value="{{ $court->id }}">{{ $court->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ruleDay" class="block text-sm font-medium text-[var(--ink)] mb-1">Day of Week</label>
                <select id="ruleDay" wire:model="dayOfWeek" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    <option value="">Any day</option>
                    @for ($i = 0; $i < 7; $i++)
                        <option value="{{ $i }}">{{ $dayNames[$i] }}</option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="ruleStart" class="block text-sm font-medium text-[var(--ink)] mb-1">Start Time</label>
                <input id="ruleStart" wire:model="startTime" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" placeholder="17:00" required />
                @error('startTime') <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="ruleEnd" class="block text-sm font-medium text-[var(--ink)] mb-1">End Time</label>
                <input id="ruleEnd" wire:model="endTime" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" placeholder="22:00" required />
                @error('endTime') <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="ruleRate" class="block text-sm font-medium text-[var(--ink)] mb-1">Hourly (&#8369;)</label>
                    <input id="ruleRate" wire:model="hourlyPesos" type="text" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" placeholder="450.00" required />
                    @error('hourlyPesos') <p class="text-[var(--clay-ink)] text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rulePriority" class="block text-sm font-medium text-[var(--ink)] mb-1">Priority</label>
                    <input id="rulePriority" wire:model.number="priority" type="number" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] tabular-nums" min="1" required />
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 flex flex-col sm:flex-row gap-2 pt-1">
                <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--court)] px-4 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                    {{ $ruleId ? 'Update Rule' : 'Create Rule' }}
                </button>
                <button type="button" wire:click="startCreateRule" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-semibold text-[var(--ink)]">
                    Cancel
                </button>
            </div>
        </form>
    </section>

    <div class="md:hidden space-y-3">
        @foreach ($rules->sortBy('priority') as $rule)
            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-base font-bold text-[var(--ink)] truncate">{{ $rule->name }}</p>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
                            {{ $rule->court ? $rule->court->name : 'All courts' }} &middot; {{ $rule->day_of_week !== null ? ($dayNames[$rule->day_of_week] ?? 'Any day') : 'Any day' }} &middot; {{ substr($rule->start_time, 0, 5) }}&ndash;{{ substr($rule->end_time, 0, 5) }}
                        </p>
                    </div>
                    <span class="shrink-0 font-bold text-sm text-[var(--court-dark)] tabular-nums">&#8369;{{ number_format($rule->price_per_hour_centavos / 100, 0) }}/h</span>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="startEditRule({{ $rule->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">Edit</button>
                    <button type="button" wire:click="deleteRule({{ $rule->id }})" class="min-h-11 rounded-xl border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-3 text-xs font-semibold text-[var(--clay-ink)]">Delete</button>
                </div>
            </article>
        @endforeach
    </div>

    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-[0.06em] text-[var(--ink-soft)]">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Court</th>
                    <th class="px-4 py-3">Day</th>
                    <th class="px-4 py-3">Time</th>
                    <th class="px-4 py-3">Rate</th>
                    <th class="px-4 py-3">Priority</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line)]">
                @foreach ($rules->sortBy('priority') as $rule)
                    <tr class="sm:hover:bg-[var(--paper)]">
                        <td class="px-4 py-3 font-medium text-[var(--ink)]">{{ $rule->name }}</td>
                        <td class="px-4 py-3 text-[var(--ink-soft)]">{{ $rule->court ? $rule->court->name : 'All courts' }}</td>
                        <td class="px-4 py-3 text-[var(--ink-soft)]">{{ $rule->day_of_week !== null ? ($dayNames[$rule->day_of_week] ?? 'Any') : 'Any' }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ substr($rule->start_time, 0, 5) }}&ndash;{{ substr($rule->end_time, 0, 5) }}</td>
                        <td class="px-4 py-3 font-semibold tabular-nums text-[var(--court-dark)]">&#8369;{{ number_format($rule->price_per_hour_centavos / 100, 0) }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink)]">{{ $rule->priority }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex gap-1.5">
                                <button type="button" wire:click="startEditRule({{ $rule->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)]">Edit</button>
                                <button type="button" wire:click="deleteRule({{ $rule->id }})" class="min-h-11 rounded-lg border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-3 text-xs font-semibold text-[var(--clay-ink)]">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
