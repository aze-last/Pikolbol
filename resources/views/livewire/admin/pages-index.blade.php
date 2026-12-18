<div
    class="space-y-5 min-w-0"
    x-data="{ dirty: false }"
    @input.capture="dirty = true"
    @change.capture="dirty = true"
    @pages-saved.window="dirty = false"
    x-on:beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = ''; }"
>
    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Pages Editor</h1>
            <p class="text-sm text-[var(--ink-soft)]">Edit landing &amp; info page sections, preview desktop/mobile, and publish with version history.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $sectionRecord->status === 'published' ? 'bg-[var(--ball-tint)] text-[var(--ink)]' : 'bg-[var(--amber-tint)] text-[var(--amber-ink)]' }}">
                {{ ucfirst($sectionRecord->status) }}
            </span>
            <button type="submit" form="pages-editor-form" wire:loading.attr="disabled" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-5 text-sm font-bold text-[var(--ink)] hover:border-[var(--court)] disabled:opacity-60">
                <span wire:loading.remove wire:target="saveDraft">Save Draft</span>
                <span wire:loading wire:target="saveDraft">Saving...</span>
            </button>
            <button type="button" wire:click="publish" wire:loading.attr="disabled" class="min-h-11 rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white hover:bg-[var(--court-dark)] disabled:opacity-60">
                <span wire:loading.remove wire:target="publish">Publish</span>
                <span wire:loading wire:target="publish">Publishing...</span>
            </button>
        </div>
    </div>

    <div x-show="dirty" x-cloak role="status" class="rounded-xl border border-[var(--amber)] bg-[var(--amber-tint)] px-4 py-2.5 text-xs font-semibold text-[var(--amber-ink)]">
        You have unsaved draft changes.
    </div>

    @if (session('pages_status'))
        <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('pages_status') }}
        </div>
    @endif

    {{-- Section Tabs --}}
    <div class="flex flex-wrap gap-1.5">
        @foreach ($sectionLabels as $sKey => $sLabel)
            <button
                type="button"
                wire:click="selectSection('{{ $sKey }}')"
                class="min-h-11 rounded-full px-4 text-xs sm:text-sm font-bold transition-colors {{ $activeSection === $sKey ? 'bg-[var(--court)] text-white' : 'border border-[var(--line)] bg-[var(--card)] text-[var(--ink)] hover:border-[var(--court)]' }}"
            >
                {{ $sLabel }}
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12 items-start">
        {{-- Editor Form --}}
        <div class="xl:col-span-7 space-y-4">
            <form id="pages-editor-form" wire:submit="saveDraft" class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
                @if ($activeSection === 'hero')
                    <div>
                        <label for="heroHeadline" class="block text-sm font-medium text-[var(--ink)]">Hero headline</label>
                        <input id="heroHeadline" type="text" wire:model.live="draft.headline" @error('draft.headline') aria-invalid="true" aria-describedby="err-heroHeadline" @enderror class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                        @error('draft.headline') <p id="err-heroHeadline" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="heroSubtitle" class="block text-sm font-medium text-[var(--ink)]">Hero subtitle</label>
                        <textarea id="heroSubtitle" rows="2" wire:model.live="draft.subtitle" @error('draft.subtitle') aria-invalid="true" aria-describedby="err-heroSubtitle" @enderror class="mt-1 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)]"></textarea>
                        @error('draft.subtitle') <p id="err-heroSubtitle" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="heroAnnouncement" class="block text-sm font-medium text-[var(--ink)]">Announcement banner</label>
                        <input id="heroAnnouncement" type="text" wire:model.live="draft.announcement" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" placeholder="Optional club-wide notice">
                    </div>

                    {{-- Desktop Hero Image (800/1600/2400w WebP) --}}
                    @include('livewire.admin.partials.responsive-image-field', [
                        'title' => 'Desktop Hero Image (800/1600/2400w WebP)',
                        'variants' => $draft['image_variants'] ?? [],
                        'fileModel' => 'sectionImage',
                        'altModel' => 'draft.image_alt',
                        'focalModel' => 'draft.focal_point',
                        'removeAction' => 'removeSectionImage',
                        'errorKey' => 'sectionImage',
                    ])

                    {{-- Mobile Hero Crop --}}
                    @include('livewire.admin.partials.responsive-image-field', [
                        'title' => 'Mobile Hero Crop (optional 800/1600/2400w WebP)',
                        'variants' => $draft['mobile_image_variants'] ?? [],
                        'fileModel' => 'mobileHeroImage',
                        'altModel' => 'draft.mobile_image_alt',
                        'focalModel' => 'draft.mobile_focal_point',
                        'removeAction' => 'removeMobileHeroImage',
                        'errorKey' => 'mobileHeroImage',
                    ])
                @elseif (in_array($activeSection, ['features', 'why_choose', 'open_play', 'cta'], true))
                    <div>
                        <label for="secHeading" class="block text-sm font-medium text-[var(--ink)]">Heading</label>
                        <input id="secHeading" type="text" wire:model.live="draft.heading" placeholder="{{ $activeSection === 'why_choose' ? 'Why players choose '.$venueName : '' }}" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    </div>
                    <div>
                        <label for="secSub" class="block text-sm font-medium text-[var(--ink)]">Subtitle</label>
                        <textarea id="secSub" rows="2" wire:model.live="draft.subtitle" class="mt-1 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)]"></textarea>
                    </div>
                    @if (in_array($activeSection, ['features', 'why_choose'], true))
                        <div class="space-y-3 pt-2 border-t border-[var(--line)]">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-[var(--ink)]">Cards</span>
                                <button type="button" wire:click="addCardItem" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)]">+ Add Card</button>
                            </div>
                            @foreach (($draft['items'] ?? []) as $idx => $item)
                                <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[var(--ink-soft)]">#{{ $idx + 1 }}</span>
                                        <div class="flex gap-1">
                                            <button type="button" wire:click="moveItem({{ $idx }}, -1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move up">&uarr;</button>
                                            <button type="button" wire:click="moveItem({{ $idx }}, 1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move down">&darr;</button>
                                            <button type="button" wire:click="removeCardItem({{ $idx }})" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">Delete</button>
                                        </div>
                                    </div>
                                    <input type="text" wire:model.live="draft.items.{{ $idx }}.title" placeholder="Card title" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                                    <textarea rows="2" wire:model.live="draft.items.{{ $idx }}.body" placeholder="Card description" class="w-full rounded-xl border border-[var(--line)] bg-[var(--card)] p-3 text-base text-[var(--ink)]"></textarea>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if ($activeSection === 'cta')
                        <div>
                            <label for="ctaLabel" class="block text-sm font-medium text-[var(--ink)]">Button label</label>
                            <input id="ctaLabel" type="text" wire:model.live="draft.button_label" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                        </div>
                    @endif
                @elseif ($activeSection === 'stories')
                    <div>
                        <label for="storiesHeading" class="block text-sm font-medium text-[var(--ink)]">Player stories heading</label>
                        <input id="storiesHeading" type="text" wire:model.live="draft.heading" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-[var(--ink)]">Player Stories</span>
                            <button type="button" wire:click="addStoryItem" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)]">+ Add Story</button>
                        </div>
                        @foreach (($draft['items'] ?? []) as $idx => $item)
                            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[var(--ink-soft)]">#{{ $idx + 1 }}</span>
                                    <div class="flex gap-1">
                                        <button type="button" wire:click="moveItem({{ $idx }}, -1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move up">&uarr;</button>
                                        <button type="button" wire:click="moveItem({{ $idx }}, 1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move down">&darr;</button>
                                        <button type="button" wire:click="removeStoryItem({{ $idx }})" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">Delete</button>
                                    </div>
                                </div>
                                <textarea rows="2" wire:model.live="draft.items.{{ $idx }}.quote" placeholder="Player quote" class="w-full rounded-xl border border-[var(--line)] bg-[var(--card)] p-3 text-base text-[var(--ink)]"></textarea>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" wire:model.live="draft.items.{{ $idx }}.author" placeholder="Player name" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                                    <input type="text" wire:model.live="draft.items.{{ $idx }}.meta" placeholder="Level / Area (e.g. 3.5 DUPR)" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'gallery')
                    <div>
                        <label for="galHeading" class="block text-sm font-medium text-[var(--ink)]">Gallery heading</label>
                        <input id="galHeading" type="text" wire:model.live="draft.heading" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    </div>
                    @include('livewire.admin.partials.responsive-image-field', [
                        'title' => 'Clubhouse / Gallery Image (800/1600/2400w WebP)',
                        'variants' => $draft['image_variants'] ?? [],
                        'fileModel' => 'sectionImage',
                        'altModel' => 'draft.image_alt',
                        'focalModel' => 'draft.focal_point',
                        'removeAction' => 'removeSectionImage',
                        'errorKey' => 'sectionImage',
                    ])
                @elseif ($activeSection === 'faq')
                    <div>
                        <label for="faqHeading" class="block text-sm font-medium text-[var(--ink)]">FAQ heading</label>
                        <input id="faqHeading" type="text" wire:model.live="draft.heading" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-[var(--ink)]">FAQ Items</span>
                            <button type="button" wire:click="addFaqItem" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)]">+ Add FAQ</button>
                        </div>
                        @foreach (($draft['items'] ?? []) as $idx => $item)
                            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[var(--ink-soft)]">#{{ $idx + 1 }}</span>
                                    <div class="flex gap-1">
                                        <button type="button" wire:click="moveItem({{ $idx }}, -1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move up">&uarr;</button>
                                        <button type="button" wire:click="moveItem({{ $idx }}, 1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move down">&darr;</button>
                                        <button type="button" wire:click="removeFaqItem({{ $idx }})" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">Delete</button>
                                    </div>
                                </div>
                                <input type="text" wire:model.live="draft.items.{{ $idx }}.question" placeholder="Question" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                                <textarea rows="2" wire:model.live="draft.items.{{ $idx }}.answer" placeholder="Answer" class="w-full rounded-xl border border-[var(--line)] bg-[var(--card)] p-3 text-base text-[var(--ink)]"></textarea>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'rules')
                    <div>
                        <label for="rulesHeading" class="block text-sm font-medium text-[var(--ink)]">House Rules heading</label>
                        <input id="rulesHeading" type="text" wire:model.live="draft.heading" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-[var(--ink)]">Rule Items</span>
                            <button type="button" wire:click="addRuleItem" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)]">+ Add Rule</button>
                        </div>
                        @foreach (($draft['items'] ?? []) as $idx => $item)
                            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-[var(--ink-soft)]">#{{ $idx + 1 }}</span>
                                    <div class="flex gap-1">
                                        <button type="button" wire:click="moveItem({{ $idx }}, -1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move up">&uarr;</button>
                                        <button type="button" wire:click="moveItem({{ $idx }}, 1)" class="min-h-11 min-w-11 rounded-lg border border-[var(--line)] text-xs font-bold" aria-label="Move down">&darr;</button>
                                        <button type="button" wire:click="removeRuleItem({{ $idx }})" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">Delete</button>
                                    </div>
                                </div>
                                <input type="text" wire:model.live="draft.items.{{ $idx }}.title" placeholder="Rule title" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                                <textarea rows="2" wire:model.live="draft.items.{{ $idx }}.body" placeholder="Rule details" class="w-full rounded-xl border border-[var(--line)] bg-[var(--card)] p-3 text-base text-[var(--ink)]"></textarea>
                            </div>
                        @endforeach
                    </div>
                @endif
            </form>

            {{-- Last 5 Versions --}}
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
                <h2 class="text-sm font-bold text-[var(--ink)]">Last 5 Published Versions</h2>
                <div class="divide-y divide-[var(--line)]">
                    @forelse ($versions as $ver)
                        <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                            <div>
                                <p class="font-semibold text-[var(--ink)]">Version #{{ $ver->id }}</p>
                                <p class="text-[var(--ink-soft)] tabular-nums">
                                    {{ $ver->creator?->name ?? 'Admin' }} &bull; {{ $ver->created_at?->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}
                                </p>
                            </div>
                            <button type="button" wire:click="restoreVersion({{ $ver->id }})" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-3.5 text-xs font-bold text-[var(--ink)] hover:border-[var(--court)]">
                                Restore
                            </button>
                        </div>
                    @empty
                        <p class="py-3 text-xs text-[var(--ink-soft)]">Publish this section to create your first version snapshot.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Live Preview Pane --}}
        <aside class="xl:col-span-5 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-[var(--ink)]">Live Preview</h2>
                <div class="flex flex-wrap items-center gap-1.5">
                    <div class="inline-flex rounded-xl border border-[var(--line)] bg-[var(--paper)] p-0.5">
                        <button type="button" wire:click="$set('previewScope', 'full')" class="min-h-11 px-3 rounded-lg text-xs font-bold {{ $previewScope === 'full' ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)]' }}">Full Site</button>
                        <button type="button" wire:click="$set('previewScope', 'section')" class="min-h-11 px-3 rounded-lg text-xs font-bold {{ $previewScope === 'section' ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)]' }}">Section</button>
                    </div>
                    <div class="inline-flex rounded-xl border border-[var(--line)] bg-[var(--paper)] p-0.5">
                        <button type="button" wire:click="$set('previewMode', 'desktop')" class="min-h-11 px-3 rounded-lg text-xs font-bold {{ $previewMode === 'desktop' ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)]' }}">Desktop</button>
                        <button type="button" wire:click="$set('previewMode', 'mobile')" class="min-h-11 px-3 rounded-lg text-xs font-bold {{ $previewMode === 'mobile' ? 'bg-[var(--court)] text-white' : 'text-[var(--ink)]' }}">Mobile</button>
                    </div>
                </div>
            </div>

            <div class="mx-auto rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-3 transition-all {{ $previewMode === 'mobile' ? 'max-w-[360px]' : 'w-full' }}">
                @if ($previewScope === 'full')
                    <p class="mb-2 text-[11px] font-semibold text-[var(--ink-soft)]">Click any section below to edit it on the left.</p>
                    <div class="space-y-2.5 max-h-[70dvh] overflow-y-auto pr-1">
                        {{-- Hero --}}
                        <button type="button" wire:click="selectSection('hero')" class="w-full text-left rounded-xl bg-[var(--court-dark)] p-4 text-white space-y-1.5 transition-all {{ $activeSection === 'hero' ? 'ring-2 ring-[var(--ball)]' : 'opacity-90 hover:opacity-100' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--ball)]">Hero</span>
                                <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-bold">{{ $activeSection === 'hero' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            @if (!empty($previewSections['hero']['announcement']))
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[var(--ball)]">{{ $previewSections['hero']['announcement'] }}</p>
                            @endif
                            <p class="font-[family-name:var(--font-display)] text-sm font-extrabold leading-tight">{{ $previewSections['hero']['headline'] ?? '' }}</p>
                            <p class="text-[11px] text-white/85 line-clamp-2">{{ $previewSections['hero']['subtitle'] ?? '' }}</p>
                        </button>

                        {{-- Built for every rally (features) --}}
                        <button type="button" wire:click="selectSection('features')" class="w-full text-left rounded-xl border p-3.5 bg-[var(--card)] space-y-2 transition-all {{ $activeSection === 'features' ? 'border-[var(--court)] ring-2 ring-[var(--court)]' : 'border-[var(--line)] hover:border-[var(--court)]' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--court)]">Facilities</span>
                                <span class="rounded-full bg-[var(--mist)] px-2 py-0.5 text-[10px] font-bold text-[var(--ink)]">{{ $activeSection === 'features' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-sm font-bold text-[var(--ink)]">{{ $previewSections['features']['heading'] ?? 'Built for every rally' }}</p>
                            <p class="text-[11px] text-[var(--ink-soft)]">{{ $previewSections['features']['subtitle'] ?? '' }}</p>
                            <div class="grid {{ $previewMode === 'mobile' ? 'grid-cols-1' : 'grid-cols-2' }} gap-1.5">
                                @foreach (($previewSections['features']['items'] ?? []) as $card)
                                    <div class="rounded-lg bg-[var(--mist)] p-2 text-[11px]">
                                        <p class="font-bold text-[var(--ink)] truncate">{{ $card['title'] ?? '' }}</p>
                                        <p class="text-[var(--ink-soft)] line-clamp-2">{{ $card['body'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </button>

                        {{-- Why players choose --}}
                        <button type="button" wire:click="selectSection('why_choose')" class="w-full text-left rounded-xl bg-[var(--court-dark)] p-3.5 text-white space-y-2 transition-all {{ $activeSection === 'why_choose' ? 'ring-2 ring-[var(--ball)]' : 'opacity-90 hover:opacity-100' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--ball)]">Why Choose Us</span>
                                <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-bold">{{ $activeSection === 'why_choose' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-sm font-bold">{{ ($previewSections['why_choose']['heading'] ?? '') !== '' ? $previewSections['why_choose']['heading'] : 'Why players choose '.$venueName }}</p>
                            <p class="text-[11px] text-white/80">{{ $previewSections['why_choose']['subtitle'] ?? '' }}</p>
                            <div class="grid {{ $previewMode === 'mobile' ? 'grid-cols-1' : 'grid-cols-3' }} gap-1.5">
                                @foreach (($previewSections['why_choose']['items'] ?? []) as $card)
                                    <div class="rounded-lg bg-white/10 p-2 text-[11px]">
                                        <p class="font-bold truncate">{{ $card['title'] ?? '' }}</p>
                                        <p class="text-white/75 line-clamp-2">{{ $card['body'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </button>

                        {{-- Player stories --}}
                        <button type="button" wire:click="selectSection('stories')" class="w-full text-left rounded-xl border p-3.5 bg-[var(--card)] space-y-2 transition-all {{ $activeSection === 'stories' ? 'border-[var(--court)] ring-2 ring-[var(--court)]' : 'border-[var(--line)] hover:border-[var(--court)]' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--court)]">Player Stories</span>
                                <span class="rounded-full bg-[var(--mist)] px-2 py-0.5 text-[10px] font-bold text-[var(--ink)]">{{ $activeSection === 'stories' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-sm font-bold text-[var(--ink)]">{{ $previewSections['stories']['heading'] ?? 'Player stories' }}</p>
                            <div class="grid {{ $previewMode === 'mobile' ? 'grid-cols-1' : 'grid-cols-3' }} gap-1.5">
                                @foreach (($previewSections['stories']['items'] ?? []) as $story)
                                    <div class="rounded-lg bg-[var(--mist)] p-2 text-[11px] space-y-1">
                                        <p class="text-[var(--ink)] line-clamp-2">&ldquo;{{ $story['quote'] ?? '' }}&rdquo;</p>
                                        <p class="font-bold text-[var(--ink)] truncate">{{ $story['author'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </button>

                        {{-- FAQ --}}
                        <button type="button" wire:click="selectSection('faq')" class="w-full text-left rounded-xl border p-3.5 bg-[var(--card)] space-y-1.5 transition-all {{ $activeSection === 'faq' ? 'border-[var(--court)] ring-2 ring-[var(--court)]' : 'border-[var(--line)] hover:border-[var(--court)]' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--court)]">FAQ</span>
                                <span class="rounded-full bg-[var(--mist)] px-2 py-0.5 text-[10px] font-bold text-[var(--ink)]">{{ $activeSection === 'faq' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-sm font-bold text-[var(--ink)]">{{ $previewSections['faq']['heading'] ?? 'FAQ' }}</p>
                            <p class="text-[11px] text-[var(--ink-soft)]">{{ count($previewSections['faq']['items'] ?? []) }} questions</p>
                        </button>

                        {{-- Bottom CTA --}}
                        <button type="button" wire:click="selectSection('cta')" class="w-full text-left rounded-xl border p-3.5 bg-[var(--card)] space-y-1.5 transition-all {{ $activeSection === 'cta' ? 'border-[var(--court)] ring-2 ring-[var(--court)]' : 'border-[var(--line)] hover:border-[var(--court)]' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--court)]">Pre-Footer CTA</span>
                                <span class="rounded-full bg-[var(--mist)] px-2 py-0.5 text-[10px] font-bold text-[var(--ink)]">{{ $activeSection === 'cta' ? 'Editing' : 'Click to edit' }}</span>
                            </div>
                            <p class="font-[family-name:var(--font-display)] text-sm font-bold text-[var(--ink)]">{{ $previewSections['cta']['heading'] ?? '' }}</p>
                            <p class="text-[11px] text-[var(--ink-soft)]">{{ $previewSections['cta']['button_label'] ?? 'Book your session' }}</p>
                        </button>
                    </div>
                @elseif ($activeSection === 'hero')
                    <div class="rounded-xl bg-[var(--court-dark)] p-5 text-white space-y-2">
                        @if (!empty($draft['announcement']))
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ball)]">{{ $draft['announcement'] }}</p>
                        @endif
                        <p class="font-[family-name:var(--font-display)] text-lg font-extrabold leading-tight">{{ $draft['headline'] ?? '' }}</p>
                        <p class="text-xs text-white/90">{{ $draft['subtitle'] ?? '' }}</p>
                    </div>
                @elseif (in_array($activeSection, ['features', 'why_choose', 'open_play', 'cta'], true))
                    <div class="space-y-2">
                        <p class="font-[family-name:var(--font-display)] text-lg font-bold text-[var(--ink)]">{{ ($draft['heading'] ?? '') !== '' ? $draft['heading'] : ($activeSection === 'why_choose' ? 'Why players choose '.$venueName : '') }}</p>
                        <p class="text-sm text-[var(--ink-soft)]">{{ $draft['subtitle'] ?? '' }}</p>
                        @if (in_array($activeSection, ['features', 'why_choose'], true))
                            <div class="grid grid-cols-1 gap-2 pt-1">
                                @foreach (($draft['items'] ?? []) as $card)
                                    <div class="rounded-xl bg-[var(--mist)] p-3 text-xs">
                                        <p class="font-bold text-[var(--ink)]">{{ $card['title'] ?? '' }}</p>
                                        <p class="mt-1 text-[var(--ink-soft)]">{{ $card['body'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @elseif ($activeSection === 'stories')
                    <div class="space-y-2">
                        <p class="font-bold text-[var(--ink)]">{{ $draft['heading'] ?? 'Player stories' }}</p>
                        @foreach (($draft['items'] ?? []) as $item)
                            <div class="rounded-xl bg-[var(--mist)] p-3 text-xs space-y-1">
                                <p class="text-[var(--ink)]">&ldquo;{{ $item['quote'] ?? '' }}&rdquo;</p>
                                <p class="font-bold text-[var(--ink)]">{{ $item['author'] ?? '' }} <span class="font-normal text-[var(--ink-soft)]">{{ $item['meta'] ?? '' }}</span></p>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'faq')
                    <div class="space-y-2">
                        <p class="font-bold text-[var(--ink)]">{{ $draft['heading'] ?? 'FAQ' }}</p>
                        @foreach (($draft['items'] ?? []) as $item)
                            <div class="rounded-xl bg-[var(--mist)] p-3 text-xs">
                                <p class="font-bold text-[var(--ink)]">{{ $item['question'] ?? '' }}</p>
                                <p class="mt-1 text-[var(--ink-soft)]">{{ $item['answer'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                @elseif ($activeSection === 'rules')
                    <div class="space-y-2">
                        <p class="font-bold text-[var(--ink)]">{{ $draft['heading'] ?? 'House Rules' }}</p>
                        @foreach (($draft['items'] ?? []) as $item)
                            <div class="rounded-xl bg-[var(--mist)] p-3 text-xs">
                                <p class="font-bold text-[var(--ink)]">{{ $item['title'] ?? '' }}</p>
                                <p class="mt-1 text-[var(--ink-soft)]">{{ $item['body'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm font-bold text-[var(--ink)]">{{ $draft['heading'] ?? 'Gallery' }}</p>
                @endif
            </div>
        </aside>
    </div>
</div>
