@php
    $logoUrl = null;
    $logoAlt = $venueName.' logo';
    $holdMinutes = 30;
    $cancelCutoffHours = 2;
    $baseRatePesos = 300;

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
            $siteSvc = app(\App\Services\SiteSettingService::class);
            $logoPath = trim((string) $siteSvc->get('logo_path', ''));
            if ($logoPath !== '') {
                $logoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath);
            }
            $alt = trim((string) $siteSvc->get('logo_alt', ''));
            if ($alt !== '') {
                $logoAlt = $alt;
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $settingSvc = app(\App\Services\SettingService::class);
            $holdMinutes = max(5, $settingSvc->getInt('payment_hold_minutes', 30));
            $cancelCutoffHours = max(0, $settingSvc->getInt('cancel_cutoff_hours', 2));
            $baseRatePesos = max(1, (int) round($settingSvc->getInt('default_price_per_hour_centavos', 30000) / 100));
        }
    } catch (\Throwable) {
        // Fallback when running view-only smoke checks
    }
@endphp

<div class="min-h-[100dvh] grid grid-cols-1 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] bg-[#FAFAF7] text-[var(--ink)] overflow-x-clip">
    {{-- Left Club Visual Panel (Desktop) --}}
    <aside class="hidden lg:flex relative overflow-hidden bg-[var(--court-dark)] text-white p-10 xl:p-12 flex-col justify-between" aria-label="{{ $venueName }} highlights">
        <img
            src="{{ asset('images/landing/hero-courts.webp') }}"
            alt=""
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center opacity-45"
        >
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[var(--court-dark)]/92 via-[var(--court)]/72 to-[var(--court-dark)]/94"
            aria-hidden="true"
        ></div>
        <svg
            class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.12] mix-blend-screen"
            viewBox="0 0 800 900"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
        >
            <rect x="48" y="48" width="704" height="804" stroke="white" stroke-width="2" />
            <line x1="400" y1="48" x2="400" y2="852" stroke="white" stroke-width="2.5" stroke-dasharray="10 8" />
            <line x1="48" y1="290" x2="752" y2="290" stroke="white" stroke-width="2" />
            <line x1="48" y1="610" x2="752" y2="610" stroke="white" stroke-width="2" />
        </svg>

        <div class="relative z-10">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex items-center gap-2.5 font-[family-name:var(--font-display)] text-xl font-extrabold tracking-tight text-white">
                @if ($logoUrl !== null)
                    <img src="{{ $logoUrl }}" alt="{{ $logoAlt }}" class="h-9 w-9 rounded-full object-cover border border-white/20 shrink-0">
                @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[var(--ball)] text-[var(--ink)] text-sm font-extrabold shrink-0">{{ mb_strtoupper(mb_substr($venueName, 0, 1)) }}</span>
                @endif
                <span>{{ $venueName }}</span>
            </a>
        </div>

        <div class="relative z-10 space-y-5 max-w-md">
            <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3.5 py-1 font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ball)]">
                Member Access
            </span>
            <h2 class="font-[family-name:var(--font-display)] text-4xl xl:text-5xl font-extrabold leading-[1.02] tracking-[-0.035em] text-white text-balance">
                Back on the court in <span class="text-[var(--ball)]">seconds</span>.
            </h2>
            <p class="text-sm xl:text-base leading-relaxed text-white/80">
                Pick up where you left off &mdash; confirm holds faster, view your digital QR passes, and manage upcoming Open Play sessions.
            </p>

            {{-- Perforated Mini Pass Preview --}}
            <div class="max-w-sm rounded-2xl border border-white/20 bg-[var(--court)]/85 backdrop-blur-md shadow-xl overflow-hidden" aria-hidden="true">
                <div class="px-5 pt-4 pb-3.5">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="font-mono text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--ball)]">Court Pass</span>
                        <span class="font-mono text-[10px] font-semibold text-white/70">INSTANT QR</span>
                    </div>
                    <p class="font-[family-name:var(--font-display)] text-xl font-extrabold text-white">From &#8369;{{ number_format($baseRatePesos) }}/hr</p>
                    <p class="text-xs text-white/75 mt-0.5">Indoor &amp; Outdoor &bull; Zero surprise fees</p>
                </div>
                <div class="relative h-4 flex items-center px-4">
                    <span class="flex-1 border-t border-dashed border-white/25"></span>
                    <span class="absolute -left-2 top-1/2 -translate-y-1/2 h-4 w-4 rounded-full bg-[var(--court-dark)]"></span>
                    <span class="absolute -right-2 top-1/2 -translate-y-1/2 h-4 w-4 rounded-full bg-[var(--court-dark)]"></span>
                </div>
                <div class="px-5 pt-2.5 pb-4 flex items-center justify-between text-xs text-white/75">
                    <span class="font-mono font-semibold">GCASH &amp; MAYA READY</span>
                    <span class="font-mono font-bold text-[var(--ball)] tabular-nums">{{ $holdMinutes }}m hold</span>
                </div>
            </div>
        </div>

        <div class="relative z-10 flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-white/75">
            <span class="inline-flex items-center gap-1.5">
                <svg class="h-4 w-4 text-[var(--ball)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                Saved player details
            </span>
            <span class="inline-flex items-center gap-1.5">
                <svg class="h-4 w-4 text-[var(--ball)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                Instant QR passes
            </span>
            <span class="inline-flex items-center gap-1.5">
                <svg class="h-4 w-4 text-[var(--ball)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                Free cancel up to {{ $cancelCutoffHours }} {{ $cancelCutoffHours === 1 ? 'hr' : 'hrs' }}
            </span>
        </div>
    </aside>

    {{-- Right Auth Panel --}}
    <section class="flex flex-col justify-between px-4 py-6 sm:px-10 sm:py-8">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="min-h-12 inline-flex lg:invisible lg:pointer-events-none items-center gap-2 font-[family-name:var(--font-display)] text-lg font-extrabold tracking-tight text-[var(--ink)]">
                @if ($logoUrl !== null)
                    <img src="{{ $logoUrl }}" alt="{{ $logoAlt }}" class="h-8 w-8 rounded-full object-cover border border-[var(--line)] shrink-0">
                @else
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-xs font-extrabold shrink-0">{{ mb_strtoupper(mb_substr($venueName, 0, 1)) }}</span>
                @endif
                <span class="truncate">{{ $venueName }}</span>
            </a>

            <a href="{{ route('customer.book') }}" class="min-h-11 inline-flex items-center rounded-full border border-[var(--line-strong)] bg-[var(--card)] px-4 text-xs font-bold text-[var(--ink)] sm:hover:border-[var(--court)] transition-[border-color,transform] duration-150 active:scale-[0.97] shrink-0">
                Book a court &rarr;
            </a>
        </div>

        <div class="w-full max-w-md mx-auto my-8 space-y-4">
            <div class="rounded-3xl bg-[var(--card)] border border-[var(--line)] p-6 sm:p-8 shadow-[0_18px_44px_-26px_rgba(11,25,44,0.22)] space-y-5">
                <div class="space-y-1.5">
                    <span class="inline-flex items-center rounded-full bg-[var(--mist)] px-2.5 py-1 font-mono text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--court)]">
                        Sign In
                    </span>
                    <h1 class="font-[family-name:var(--font-display)] text-2xl sm:text-3xl font-extrabold tracking-[-0.03em] text-[var(--ink)] leading-tight">
                        Sign in to {{ $venueName }}
                    </h1>
                    <p class="text-[var(--ink-soft)] text-sm">Use your PH mobile number or email address.</p>
                </div>

                @if (session('status'))
                    <div class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-2.5 text-[var(--court-dark)] text-sm font-medium" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form wire:submit="authenticate" class="space-y-4">
                    <div>
                        <label for="identifier" class="block text-[var(--ink)] text-sm font-bold mb-1.5">Mobile number or email</label>
                        <input
                            wire:model="identifier"
                            id="identifier"
                            type="text"
                            autocomplete="username"
                            placeholder="09171234567 or you@example.com"
                            class="w-full min-h-12 text-base rounded-xl border border-[var(--line-strong)] bg-[#FAFAF7] px-3.5 text-[var(--ink)] focus:bg-white focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/15 focus:outline-none transition-colors duration-150"
                        >
                        @error('identifier')
                            <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <label for="password" class="block text-[var(--ink)] text-sm font-bold mb-1.5">Password</label>
                        <div class="relative flex items-center">
                            <input
                                wire:model="password"
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                class="w-full min-h-12 text-base rounded-xl border border-[var(--line-strong)] bg-[#FAFAF7] pl-3.5 pr-12 text-[var(--ink)] focus:bg-white focus:border-[var(--court)] focus:ring-2 focus:ring-[var(--court)]/15 focus:outline-none transition-colors duration-150"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute right-1 inline-flex h-11 w-11 items-center justify-center rounded-full text-[var(--ink-soft)] sm:hover:bg-[var(--mist)] sm:hover:text-[var(--ink)]"
                            >
                                <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.2 12s3.6-6.5 9.8-6.5S21.8 12 21.8 12s-3.6 6.5-9.8 6.5S2.2 12 2.2 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.4 10.4 0 0 1 12 5c6.2 0 9.8 7 9.8 7a16.5 16.5 0 0 1-3.3 4.2M6.2 6.8C3.6 8.7 2.2 12 2.2 12s3.6 6.5 9.8 6.5c1.5 0 2.8-.3 4-.8" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-[var(--clay-ink)] text-xs font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <label class="min-h-12 inline-flex items-center gap-2.5 cursor-pointer pr-2">
                            <input type="checkbox" wire:model="remember" class="h-5 w-5 rounded border-[var(--line-strong)] accent-[var(--court)] shrink-0">
                            <span class="text-[var(--ink-soft)] text-sm font-medium">Remember me</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="min-h-12 inline-flex items-center text-[var(--court)] text-sm font-semibold underline underline-offset-3 sm:hover:opacity-80">
                            Forgot password?
                        </a>
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="authenticate"
                        class="min-h-12 w-full rounded-full bg-[var(--court)] text-white text-base font-bold shadow-[0_12px_26px_-14px_rgba(11,25,44,0.55)] sm:hover:opacity-95 disabled:opacity-60 active:scale-[0.98] transition-[transform,opacity] duration-150"
                    >
                        <span wire:loading.remove wire:target="authenticate">Sign in</span>
                        <span wire:loading wire:target="authenticate">Signing in...</span>
                    </button>

                    <p class="text-center text-xs leading-relaxed text-[var(--ink-soft)]">
                        By signing in, you agree to our
                        <a href="{{ route('legal.terms') }}" class="font-semibold text-[var(--court)] underline underline-offset-2 sm:hover:opacity-80">Terms &amp; House Rules</a>
                        and acknowledge how we process your data in our
                        <a href="{{ route('legal.privacy') }}" class="font-semibold text-[var(--court)] underline underline-offset-2 sm:hover:opacity-80">Privacy Policy</a>.
                    </p>
                </form>

                @if (\Illuminate\Support\Facades\Route::has('register'))
                    <div class="flex items-center gap-3 text-xs font-mono text-[var(--ink-soft)]">
                        <span class="flex-1 h-px bg-[var(--line)]"></span>
                        <span>NEW PLAYER?</span>
                        <span class="flex-1 h-px bg-[var(--line)]"></span>
                    </div>
                    <a
                        href="{{ route('register') }}"
                        class="min-h-12 w-full inline-flex items-center justify-center rounded-full border border-[var(--line-strong)] bg-[#FAFAF7] text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)] sm:hover:bg-[var(--mist)] transition-colors duration-150"
                    >
                        Create an account
                    </a>
                @endif
            </div>

            <p class="text-center text-xs text-[var(--ink-soft)]">
                Just checking court times? You never need an account to browse live availability.
            </p>
        </div>

        <footer class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-center text-xs text-[var(--ink-soft)]">
            <span>&copy; {{ date('Y') }} {{ $venueName }}</span>
            <a href="{{ route('legal.terms') }}" class="underline underline-offset-2 sm:hover:text-[var(--court)]">Terms &amp; Agreement</a>
            <a href="{{ route('legal.privacy') }}" class="underline underline-offset-2 sm:hover:text-[var(--court)]">Privacy Policy</a>
        </footer>
    </section>
</div>
