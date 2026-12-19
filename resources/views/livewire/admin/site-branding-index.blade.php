<div
    class="space-y-4 min-w-0"
    x-data="{ dirty: false }"
    @input.capture="dirty = true"
    @change.capture="dirty = true"
    @branding-saved.window="dirty = false"
    x-on:beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = ''; }"
>
    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Site &amp; Branding</h1>
            <p class="text-sm text-[var(--ink-soft)]">Configure club identity, logos, accessible brand colors, contact info, and social links.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.pages') }}" class="min-h-11 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)] hover:border-[var(--court)]">
                Edit Page Sections &rarr;
            </a>
            <button
                type="submit"
                form="site-branding-form"
                wire:loading.attr="disabled"
                class="min-h-11 rounded-full bg-[var(--court)] px-6 text-sm font-semibold text-white transition-colors hover:bg-[var(--court-dark)] disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="save">Save Identity Settings</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </div>

    <div x-show="dirty" x-cloak role="status" class="rounded-xl border border-[var(--amber)] bg-[var(--amber-tint)] px-4 py-2.5 text-xs font-semibold text-[var(--amber-ink)]">
        You have unsaved branding changes.
    </div>

    @if (session('branding_saved'))
        <div role="status" class="rounded-xl border border-[var(--court)] bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('branding_saved') }}
        </div>
    @endif

    <form id="site-branding-form" wire:submit="save" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            {{-- Club Identity & Contact --}}
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-4">
                <h2 class="text-base font-semibold text-[var(--ink)]">Identity &amp; Contact</h2>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="venueName" class="block text-sm font-medium text-[var(--ink)]">Venue name</label>
                        <input
                            id="venueName"
                            type="text"
                            wire:model="venueName"
                            @error('venueName') aria-invalid="true" aria-describedby="err-venueName" @enderror
                            class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                        >
                        @error('venueName')
                            <p id="err-venueName" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="productName" class="block text-sm font-medium text-[var(--ink)]">Product name (Powered by / Login)</label>
                        <input
                            id="productName"
                            type="text"
                            wire:model="productName"
                            @error('productName') aria-invalid="true" aria-describedby="err-productName" @enderror
                            class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                        >
                        @error('productName')
                            <p id="err-productName" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="brandPhone" class="block text-sm font-medium text-[var(--ink)]">Phone</label>
                        <input
                            id="brandPhone"
                            type="text"
                            wire:model="phone"
                            @error('phone') aria-invalid="true" aria-describedby="err-brandPhone" @enderror
                            class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]"
                        >
                        @error('phone')
                            <p id="err-brandPhone" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="brandAddress" class="block text-sm font-medium text-[var(--ink)]">Address</label>
                        <input
                            id="brandAddress"
                            type="text"
                            wire:model="address"
                            @error('address') aria-invalid="true" aria-describedby="err-brandAddress" @enderror
                            class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]"
                        >
                        @error('address')
                            <p id="err-brandAddress" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="socialIg" class="block text-sm font-medium text-[var(--ink)]">Instagram URL</label>
                        <input id="socialIg" type="url" wire:model="socialInstagram" @error('socialInstagram') aria-invalid="true" aria-describedby="err-socialIg" @enderror class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" placeholder="https://instagram.com/...">
                        @error('socialInstagram')
                            <p id="err-socialIg" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="socialFb" class="block text-sm font-medium text-[var(--ink)]">Facebook URL</label>
                        <input id="socialFb" type="url" wire:model="socialFacebook" @error('socialFacebook') aria-invalid="true" aria-describedby="err-socialFb" @enderror class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" placeholder="https://facebook.com/...">
                        @error('socialFacebook')
                            <p id="err-socialFb" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="socialX" class="block text-sm font-medium text-[var(--ink)]">X / Twitter URL</label>
                        <input id="socialX" type="url" wire:model="socialX" @error('socialX') aria-invalid="true" aria-describedby="err-socialX" @enderror class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" placeholder="https://x.com/...">
                        @error('socialX')
                            <p id="err-socialX" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="footerText" class="block text-sm font-medium text-[var(--ink)]">Footer tagline</label>
                    <input
                        id="footerText"
                        type="text"
                        wire:model="footerText"
                        @error('footerText') aria-invalid="true" aria-describedby="err-footerText" @enderror
                        class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]"
                    >
                    @error('footerText')
                        <p id="err-footerText" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- Colors & Media --}}
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[var(--ink)]">Colors &amp; Visual Assets</h2>
                        <p class="text-xs text-[var(--ink-soft)]">Default: <span class="font-mono font-semibold text-[var(--ink)]">#0B192C</span> primary &bull; <span class="font-mono font-semibold text-[var(--ink)]">#D6F23A</span> accent</p>
                    </div>
                    <button
                        type="button"
                        wire:click="resetColorsToDefault"
                        wire:loading.attr="disabled"
                        wire:target="resetColorsToDefault"
                        class="min-h-11 inline-flex items-center justify-center rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)] hover:border-[var(--court)] disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="resetColorsToDefault">Reset to defaults</span>
                        <span wire:loading wire:target="resetColorsToDefault">Resetting...</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="primaryColor" class="block text-sm font-medium text-[var(--ink)]">Primary color (--court)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input
                                type="color"
                                aria-label="Primary color picker"
                                wire:model.live="primaryColor"
                                class="h-11 w-11 shrink-0 cursor-pointer rounded-xl border border-[var(--line)] bg-[var(--paper)] p-1"
                            >
                            <input
                                id="primaryColor"
                                type="text"
                                wire:model.live="primaryColor"
                                maxlength="7"
                                @error('primaryColor') aria-invalid="true" aria-describedby="err-primaryColor" @enderror
                                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 font-mono text-base text-[var(--ink)]"
                            >
                        </div>
                        <p class="mt-1 text-xs font-semibold tabular-nums {{ $primaryRatio >= 4.5 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                            White text contrast: {{ number_format($primaryRatio, 2) }}:1 {{ $primaryRatio >= 4.5 ? '(AA OK)' : '(Below 4.5:1)' }}
                        </p>
                        @error('primaryColor')
                            <p id="err-primaryColor" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="accentColor" class="block text-sm font-medium text-[var(--ink)]">Accent color (--ball)</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input
                                type="color"
                                aria-label="Accent color picker"
                                wire:model.live="accentColor"
                                class="h-11 w-11 shrink-0 cursor-pointer rounded-xl border border-[var(--line)] bg-[var(--paper)] p-1"
                            >
                            <input
                                id="accentColor"
                                type="text"
                                wire:model.live="accentColor"
                                maxlength="7"
                                @error('accentColor') aria-invalid="true" aria-describedby="err-accentColor" @enderror
                                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 font-mono text-base text-[var(--ink)]"
                            >
                        </div>
                        <p class="mt-1 text-xs font-semibold tabular-nums {{ $accentRatio >= 4.5 ? 'text-[var(--court)]' : 'text-[var(--clay-ink)]' }}">
                            Dark ink contrast: {{ number_format($accentRatio, 2) }}:1 {{ $accentRatio >= 4.5 ? '(AA OK)' : '(Below 4.5:1)' }}
                        </p>
                        @error('accentColor')
                            <p id="err-accentColor" class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Logo Upload with Thumbnail, Replace, Remove, Alt --}}
                <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold text-[var(--ink)]">Club Logo (WebP, max 2 MB)</span>
                        @if ($currentLogoPath !== '')
                            <button type="button" wire:click="removeLogo" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">
                                Remove
                            </button>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        @if ($currentLogoPath !== '')
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($currentLogoPath) }}" alt="{{ $logoAlt ?: 'Current club logo' }}" class="h-14 w-14 rounded-xl object-cover border border-[var(--line)] shrink-0">
                        @endif
                        <div class="flex-1 min-w-0">
                            <input
                                id="logoUpload"
                                type="file"
                                wire:model="logo"
                                @error('logo') aria-invalid="true" aria-describedby="err-logo" @enderror
                                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-sm text-[var(--ink)]"
                            >
                        </div>
                    </div>
                    @error('logo')
                        <p id="err-logo" class="text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                    <div>
                        <label for="logoAlt" class="block text-xs font-medium text-[var(--ink-soft)]">Logo alt text</label>
                        <input id="logoAlt" type="text" wire:model="logoAlt" class="mt-1 min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-base text-[var(--ink)]">
                    </div>
                </div>

                {{-- Favicon Upload --}}
                <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 space-y-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-semibold text-[var(--ink)]">Favicon (WebP, max 2 MB)</span>
                        @if ($currentFaviconPath !== '')
                            <button type="button" wire:click="removeFavicon" class="min-h-11 px-3 rounded-lg border border-[var(--clay)] text-xs font-bold text-[var(--clay-ink)]">
                                Remove
                            </button>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        @if ($currentFaviconPath !== '')
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($currentFaviconPath) }}" alt="Current favicon" class="h-11 w-11 rounded-lg object-cover border border-[var(--line)] shrink-0">
                        @endif
                        <input
                            id="faviconUpload"
                            type="file"
                            wire:model="favicon"
                            @error('favicon') aria-invalid="true" aria-describedby="err-favicon" @enderror
                            class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 py-2 text-sm text-[var(--ink)]"
                        >
                    </div>
                    @error('favicon')
                        <p id="err-favicon" class="text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                    @enderror
                </div>
            </section>
        </div>
    </form>
</div>
