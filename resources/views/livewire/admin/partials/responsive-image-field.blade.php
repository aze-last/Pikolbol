<div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2.5">
    <div class="flex items-center justify-between gap-2">
        <span class="text-sm font-semibold text-[var(--ink)]">{{ $title }}</span>
        @if (!empty($variants))
            <button type="button" wire:click="{{ $removeAction }}" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">
                Remove
            </button>
        @endif
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        @if (!empty($variants[800]))
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($variants[800]) }}"
                alt="{{ $draft[str_replace('draft.', '', $altModel)] ?? '' }}"
                class="h-16 w-28 rounded-lg object-cover border border-[var(--line)] shrink-0"
                style="object-position: {{ $draft[str_replace('draft.', '', $focalModel)] ?? '50% 50%' }}"
            >
        @endif
        <input
            type="file"
            wire:model="{{ $fileModel }}"
            @error($errorKey) aria-invalid="true" aria-describedby="err-{{ $errorKey }}" @enderror
            class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-sm text-[var(--ink)]"
        >
    </div>
    @error($errorKey)
        <p id="err-{{ $errorKey }}" class="text-xs text-[var(--clay-ink)]">{{ $message }}</p>
    @enderror

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <div>
            <label class="block text-xs font-medium text-[var(--ink-soft)]">Alt text</label>
            <input type="text" wire:model.live="{{ $altModel }}" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
        </div>
        <div>
            <label class="block text-xs font-medium text-[var(--ink-soft)]">Focal point</label>
            <select wire:model.live="{{ $focalModel }}" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                <option value="50% 50%">Center (50% 50%)</option>
                <option value="50% 20%">Top (50% 20%)</option>
                <option value="50% 80%">Bottom (50% 80%)</option>
                <option value="20% 50%">Left (20% 50%)</option>
                <option value="80% 50%">Right (80% 50%)</option>
            </select>
        </div>
    </div>
</div>
