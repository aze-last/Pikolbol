<div class="space-y-6 min-w-0">

    @if (session('status'))
    <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">{{ session('status') }}</div>
    @endif

    <!-- Default Hourly Rate form -->
    <div>
        <h2 class="text-[var(--ink)] text-xl font-bold">Default Hourly Rate</h2>

        <form wire:submit="saveDefaultRate">
            <input type="hidden" wire:model="defaultHourlyPesos" />

            <div>
                <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Default Hourly Rate (₱)</label>
                <input wire:model="defaultHourlyPesos" type="text"
                    class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums"
                    placeholder="300.00" required />
                @error('defaultHourlyPesos')
                    <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex mt-4">
                <button type="submit"
                    class="flex-1 bg-[var(--court)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                    Save Rate
                </button>
                <button type="button"
                    wire:click="startCreateRule"
                    class="flex-1 bg-[var(--court-dark)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Live Price Preview card -->
    <div>
        <h2 class="text-[var(--ink)] text-xl font-bold">Live Price Preview</h2>

        <form wire:submit="">
            <input type="hidden" wire:model="previewCourtId" />
            <input type="hidden" wire:model="previewDate" />
            <input type="hidden" wire:model="previewStartTime" />
            <input type="hidden" wire:model="previewDurationMinutes" />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Court</label>
                    <select wire:model="previewCourtId"
                        class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums">
                        <option value="">-- Select Court --</option>
                        @foreach ($courts as $court)
                            <option value="{{ $court->id }}" {{ $previewCourtId == $court->id ? 'selected' : '' }}>
                                {{ $court->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('previewCourtId')
                        <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Date</label>
                    <input type="date"
                        wire:model="previewDate"
                        class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums" />
                    @error('previewDate')
                        <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Start Time</label>
                    <input type="time"
                        wire:model="previewStartTime"
                        class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums" />
                    @error('previewStartTime')
                        <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Duration (min)</label>
                    <input type="number"
                        wire:model="previewDurationMinutes"
                        class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums" min="30" required />
                    @error('previewDurationMinutes')
                        <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-4 p-4 rounded bg-[var(--card)] border border-[var(--line)]">
                <p class="text-[var(--ink)] font-medium">Preview Total: ₱{{ $previewTotalFormatted }}</p>
                <p class="text-[var(--ink-soft)] mt-1">Matched rule: {{ $previewMatchedRule }}</p>
            </div>
        </form>
    </div>

    <!-- Price Rule Create/Edit form -->
    @if ($ruleId)
        <div>
            <h2 class="text-[var(--ink)] text-xl font-bold">Edit Price Rule</h2>
        </div>
    @else
        <div>
            <h2 class="text-[var(--ink)] text-xl font-bold">Create Price Rule</h2>
        </div>
    @endif

    <form wire:submit="saveRule">
        <input type="hidden" wire:model="ruleId" />

        <!-- Name -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Name</label>
            <input wire:model="name" type="text"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums"
                maxlength="100" required />
            @error('name')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Court -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Court</label>
            <select wire:model="courtId"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums">
                <option value="">-- Select Court --</option>
                @foreach ($courts as $court)
                    <option value="{{ $court->id }}" {{ $courtId == $court->id ? 'selected' : '' }}>
                        {{ $court->name }}
                    </option>
                @endforeach
            </select>
            @error('courtId')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Day of Week -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Day of Week</label>
            <select wire:model="dayOfWeek"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums">
                <option value="">-- Select Day --</option>
                @for ($i = 0; $i < 7; $i++)
                    <option value="{{ $i }}" {{ $dayOfWeek == $i ? 'selected' : '' }}>
                        {{ $dayNames[$i] }}
                    </option>
                @endfor
            </select>
            @error('dayOfWeek')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Start Time -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Start Time</label>
            <input wire:model="startTime" type="text"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums"
                placeholder="17:00" required />
            @error('startTime')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- End Time -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">End Time</label>
            <input wire:model="endTime" type="text"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums"
                placeholder="22:00" required />
            @error('endTime')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Priority -->
        <div>
            <label class="block text-[var(--ink-soft)] text-sm font-medium mb-1">Priority</label>
            <input wire:model.number="priority" type="number"
                class="w-full bg-[var(--paper)] border border-[var(--line)] rounded text-[var(--ink)] text-base shadow-sm focus:ring-2 focus-ring-[var(--court)] focus:border-[var(--court)] py-2 px-3 min-h-11 tabular-nums" min="1" required />
            @error('priority')
                <p class="text-[var(--ink-soft)] text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex mt-4">
            <button type="submit"
                class="flex-1 bg-[var(--court)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                {{ $ruleId ? 'Update' : 'Create' }}
            </button>
            <button type="button"
                wire:click="startCreateRule"
                class="flex-1 bg-[var(--court-dark)] text-white font-medium rounded py-2 px-4 min-h-11 hover:opacity-90">
                Cancel
            </button>
        </div>
    </form>

    <!-- Mobile stacked card list (hidden on md+) -->
    <div class="md:hidden">
        @foreach ($rules->sortBy('priority') as $rule)
            <div class="bg-[var(--card)] border-[var(--line)] rounded-lg p-3">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[var(--ink)] font-medium">{{ $rule->name }}</p>
                        <p class="text-[var(--ink-soft)] text-sm">
                            {{ $rule->court ? $rule->court->name : 'All courts' }}, {{ $rule->day_of_week !== null ? ($dayNames[$rule->day_of_week] ?? 'Any day') : 'Any day' }}, {{ substr($rule->start_time, 0, 5) }} - {{ substr($rule->end_time, 0, 5) }}
                        </p>
                    </div>
                    <div class="flex space-x-2">
                        <button wire:click="startEditRule({{ $rule->id }})"
                            class="text-[var(--court)] hover:underline text-sm min-h-11">Edit</button>
                        <button wire:click="deleteRule({{ $rule->id }})"
                            class="text-[var(--court-dark)] hover:underline text-sm min-h-11">Delete</button>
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
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Court</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Day</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Time</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Priority</th>
                    <th class="text-[var(--ink)] text-left py-2 text-[var(--ink-soft)] font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules->sortBy('priority') as $rule)
                    <tr class="border-b-[var(--line)] hover:bg-[var(--paper)]">
                        <td class="py-2 text-[var(--ink)]">{{ $rule->name }}</td>
                        <td class="py-2 text-[var(--ink)]">
                            {{ $rule->court ? $rule->court->name : 'All courts' }}
                        </td>
                        <td class="py-2 text-[var(--ink)]">
                            {{ $rule->day_of_week !== null ? ($dayNames[$rule->day_of_week] ?? 'Any') : 'Any' }}
                        </td>
                        <td class="py-2 text-[var(--ink)]">
                            {{ substr($rule->start_time, 0, 5) }} - {{ substr($rule->end_time, 0, 5) }}
                        </td>
                        <td class="py-2 text-[var(--ink)]">{{ $rule->priority }}</td>
                        <td class="py-2 text-[var(--ink)]">
                            <div class="flex space-x-2">
                                <button wire:click="startEditRule({{ $rule->id }})"
                                    class="text-[var(--court)] text-sm hover:underline min-h-11">Edit</button>
                                <button wire:click="deleteRule({{ $rule->id }})"
                                    class="text-[var(--court-dark)] text-sm hover:underline min-h-11">Delete</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>