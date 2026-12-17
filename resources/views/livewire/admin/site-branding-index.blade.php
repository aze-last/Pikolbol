<div class="space-y-4 min-w-0">
    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Site &amp; Branding</h1>
        <p class="text-sm text-[var(--ink-soft)]">Configure public venue copy, announcement banner, house rules, brand accents, and visual assets.</p>
    </div>

    @if (session('branding_saved'))
        <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('branding_saved') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-4">
                <h2 class="text-base font-semibold text-[var(--ink)]">Club Copy &amp; Rules</h2>

                <div>
                    <label for="venueName" class="block text-sm font-medium text-[var(--ink)]">Venue name</label>
                    <input
                        id="venueName"
                        type="text"
                        wire:model="venueName"
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    >
                    @error('venueName')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="heroHeadline" class="block text-sm font-medium text-[var(--ink)]">Hero headline</label>
                    <input
                        id="heroHeadline"
                        type="text"
                        wire:model="heroHeadline"
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    >
                    @error('heroHeadline')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="heroSubtitle" class="block text-sm font-medium text-[var(--ink)]">Hero subtitle</label>
                    <textarea
                        id="heroSubtitle"
                        wire:model="heroSubtitle"
                        rows="2"
                        class="mt-1 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    ></textarea>
                    @error('heroSubtitle')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="announcementBanner" class="block text-sm font-medium text-[var(--ink)]">Announcement banner</label>
                    <input
                        id="announcementBanner"
                        type="text"
                        wire:model="announcementBanner"
                        placeholder="Optional club notice shown on the home page"
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    >
                    @error('announcementBanner')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="faqText" class="block text-sm font-medium text-[var(--ink)]">Booking FAQ</label>
                    <textarea
                        id="faqText"
                        wire:model="faqText"
                        rows="3"
                        class="mt-1 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    ></textarea>
                    @error('faqText')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="houseRules" class="block text-sm font-medium text-[var(--ink)]">House rules</label>
                    <textarea
                        id="houseRules"
                        wire:model="houseRules"
                        rows="3"
                        class="mt-1 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                    ></textarea>
                    @error('houseRules')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-4">
                <h2 class="text-base font-semibold text-[var(--ink)]">Brand Colors &amp; Media</h2>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="primaryColor" class="block text-sm font-medium text-[var(--ink)]">Primary color (#RRGGBB)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="h-11 w-11 shrink-0 rounded-xl border border-[var(--line)]" style="background-color: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryColor) ? $primaryColor : '#0B192C' }}"></span>
                            <input
                                id="primaryColor"
                                type="text"
                                wire:model.live="primaryColor"
                                maxlength="7"
                                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 font-mono text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                            >
                        </div>
                        @error('primaryColor')
                            <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="accentColor" class="block text-sm font-medium text-[var(--ink)]">Accent color (#RRGGBB)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="h-11 w-11 shrink-0 rounded-xl border border-[var(--line)]" style="background-color: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor) ? $accentColor : '#D6F23A' }}"></span>
                            <input
                                id="accentColor"
                                type="text"
                                wire:model.live="accentColor"
                                maxlength="7"
                                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 font-mono text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                            >
                        </div>
                        @error('accentColor')
                            <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="logoUpload" class="block text-sm font-medium text-[var(--ink)]">Club logo (PNG, JPG, WEBP up to 2 MB)</label>
                    <input
                        id="logoUpload"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        wire:model="logo"
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-base text-[var(--ink)]"
                    >
                    @error('logo')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                    @if ($currentLogoPath !== '')
                        <p class="mt-1 text-xs text-[var(--ink-soft)] truncate">Current file: {{ $currentLogoPath }}</p>
                    @endif
                </div>

                <div>
                    <label for="heroUpload" class="block text-sm font-medium text-[var(--ink)]">Hero banner image (PNG, JPG, WEBP up to 2 MB)</label>
                    <input
                        id="heroUpload"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        wire:model="heroImage"
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-base text-[var(--ink)]"
                    >
                    @error('heroImage')
                        <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                    @if ($currentHeroImagePath !== '')
                        <p class="mt-1 text-xs text-[var(--ink-soft)] truncate">Current file: {{ $currentHeroImagePath }}</p>
                    @endif
                </div>
            </section>
        </div>

        <div class="flex justify-end">
            <button
                type="submit"
                class="min-h-11 w-full sm:w-auto rounded-full bg-[var(--court)] px-6 text-sm font-semibold text-white transition sm:hover:bg-[var(--court-dark)]"
            >
                Save branding settings
            </button>
        </div>
    </form>
</div>
