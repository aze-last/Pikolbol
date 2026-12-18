<div
    class="max-w-xl mx-auto space-y-5 min-w-0"
    wire:poll.15s
    x-data="{
        copied: false,
        secondsLeft: {{ $secondsLeft }},
        totalSeconds: {{ $holdTotalSeconds }},
        expiresAtMs: {{ $holdExpiresIso ? 'Date.parse(\''.$holdExpiresIso.'\')' : '0' }},
        init() {
            if (!this.expiresAtMs) return;
            const update = () => {
                this.secondsLeft = Math.max(0, Math.floor((this.expiresAtMs - Date.now()) / 1000));
            };
            update();
            setInterval(update, 1000);
        },
        formattedCountdown() {
            const m = String(Math.floor(this.secondsLeft / 60)).padStart(2, '0');
            const s = String(this.secondsLeft % 60).padStart(2, '0');
            return m + ':' + s;
        },
        ringDashOffset() {
            const c = 113.1;
            if (!this.totalSeconds) return 0;
            const ratio = Math.min(1, Math.max(0, this.secondsLeft / this.totalSeconds));
            return (c * (1 - ratio)).toFixed(2);
        },
        async copyAmount(text) {
            try {
                await navigator.clipboard.writeText(text);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            } catch (e) {}
        }
    }"
>
    @php
        $startManila = $booking->start_at->toImmutable()->setTimezone('Asia/Manila');
        $endManila = $booking->end_at->toImmutable()->setTimezone('Asia/Manila');
    @endphp

    @if ($isExpiredOrClosed)
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-6 text-center space-y-4">
            <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-[var(--clay)]/15 text-[var(--clay-ink)] text-xs font-bold uppercase tracking-wide">
                {{ $booking->status->label() }}
            </span>
            <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold text-[var(--ink)]">
                This hold is no longer active
            </h1>
            <p class="text-sm text-[var(--ink-soft)]">
                The payment window ended or this booking was cancelled. Pick a new play time in two taps.
            </p>
            <a
                href="{{ route('customer.book') }}"
                class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-6 text-base font-bold text-white sm:hover:bg-[var(--court-dark)]"
            >
                Book another court
            </a>
        </section>
    @else
        {{-- Countdown Ring & Hold Banner --}}
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--court)] text-white p-5 flex items-center justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <p class="text-xs font-bold uppercase tracking-wide text-[var(--ball)]">
                    {{ $booking->status === \App\Enums\BookingStatus::PendingVerification ? 'Proof submitted' : 'Court held for you' }}
                </p>
                <h1 class="font-[family-name:var(--font-display)] text-2xl font-extrabold tracking-tight tabular-nums">
                    @if ($booking->status === \App\Enums\BookingStatus::PendingPayment && $holdExpiresIso)
                        Pay within <span x-text="formattedCountdown()">{{ gmdate('i:s', min(3599, $secondsLeft)) }}</span>
                    @elseif ($booking->status === \App\Enums\BookingStatus::PendingVerification)
                        Verifying your payment
                    @else
                        Payment complete
                    @endif
                </h1>
                <p class="text-sm text-white/85 truncate">
                    {{ $startManila->format('D, M j \a\t g:i A') }} &ndash; {{ $endManila->format('g:i A') }} &bull; {{ $booking->court?->name }}
                </p>
            </div>

            @if ($booking->status === \App\Enums\BookingStatus::PendingPayment && $holdExpiresIso)
                <svg class="h-14 w-14 shrink-0 -rotate-90" viewBox="0 0 44 44" aria-hidden="true">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="4" />
                    <circle
                        cx="22"
                        cy="22"
                        r="18"
                        fill="none"
                        stroke="#D6F23A"
                        stroke-width="4"
                        stroke-linecap="round"
                        stroke-dasharray="113.1"
                        :stroke-dashoffset="ringDashOffset()"
                    />
                </svg>
            @endif
        </section>

        @if ($booking->status === \App\Enums\BookingStatus::PendingVerification)
            <section class="rounded-2xl border border-[var(--amber)] bg-[var(--amber)]/15 p-4 space-y-3">
                <p class="text-sm font-bold text-[var(--ink)]">
                    We received your proof! Staff will verify it shortly.
                </p>
                <a
                    href="{{ route('customer.pass', ['token' => $booking->public_token]) }}"
                    class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white"
                >
                    Open my booking pass
                </a>
            </section>
        @elseif ($booking->status->value === 'confirmed' || $booking->status->value === 'checked_in')
            <section class="rounded-2xl border border-[var(--court)] bg-[var(--court)]/10 p-4 space-y-3">
                <p class="text-sm font-bold text-[var(--court-dark)]">Your court booking is confirmed!</p>
                <a
                    href="{{ route('customer.pass', ['token' => $booking->public_token]) }}"
                    class="min-h-12 inline-flex items-center justify-center rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white"
                >
                    View booking pass
                </a>
            </section>
        @endif

        {{-- Amount + Venue Payment Instructions + QR --}}
        <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-4">
            <div class="flex items-center justify-between gap-3 rounded-2xl bg-[var(--mist)] border border-[var(--line)] p-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--ink-soft)]">Amount to send</p>
                    <p class="text-2xl font-extrabold text-[var(--ink)] tabular-nums">
                        &#8369;{{ number_format((int) round($amountDueCentavos / 100)) }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="copyAmount('{{ $amountCopyText }}')"
                    class="min-h-12 rounded-full border border-[var(--line)] bg-[var(--card)] px-4 text-sm font-bold text-[var(--ink)] sm:hover:border-[var(--court)] active:scale-95 transition"
                >
                    <span x-show="!copied">Copy amount</span>
                    <span x-show="copied" x-cloak class="text-[var(--court)]">Copied!</span>
                </button>
            </div>
            <span class="sr-only" aria-live="polite" x-text="copied ? 'Amount copied to clipboard' : ''"></span>

            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-[var(--ink-soft)]">Where to send payment</h2>
                    <span class="inline-flex items-center rounded-full bg-[var(--sky-tint)] px-3 py-1 text-xs font-bold text-[var(--sky-ink)]">GCash / Maya</span>
                </div>
                <p class="text-sm text-[var(--ink)] whitespace-pre-line">{{ $paymentInstructions }}</p>

                @if ($venueQrUrl !== null)
                    @php $qrDownloadUrl = route('customer.payment-qr', ['download' => 1]); @endphp
                    <div class="pt-2 flex flex-col items-center gap-3">
                        <a
                            href="{{ $qrDownloadUrl }}"
                            download="{{ \Illuminate\Support\Str::slug(app(\App\Services\SiteSettingService::class)->venueName()) ?: 'venue' }}-payment-qr"
                            aria-label="Download venue payment QR code"
                            class="group inline-flex rounded-2xl border border-[var(--line)] bg-[var(--paper)] p-2 transition-[transform,border-color] duration-150 sm:hover:border-[var(--court)] active:scale-[0.98]"
                        >
                            <img src="{{ $venueQrUrl }}" alt="Venue payment QR code" class="max-h-56 rounded-xl object-contain">
                        </a>
                        <a
                            href="{{ $qrDownloadUrl }}"
                            download="{{ \Illuminate\Support\Str::slug(app(\App\Services\SiteSettingService::class)->venueName()) ?: 'venue' }}-payment-qr"
                            class="min-h-12 inline-flex items-center justify-center gap-2 rounded-full border border-[var(--line)] bg-[var(--paper)] px-5 text-sm font-bold text-[var(--ink)] transition-[transform,border-color] duration-150 sm:hover:border-[var(--court)] active:scale-[0.97]"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                            </svg>
                            <span>Save QR</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>

        {{-- Upload Form --}}
        @if ($booking->status === \App\Enums\BookingStatus::PendingPayment || $booking->status === \App\Enums\BookingStatus::PendingVerification)
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-5 space-y-4">
                <h2 class="font-[family-name:var(--font-display)] text-lg font-extrabold text-[var(--ink)]">
                    Submit payment proof
                </h2>

                @if ($paymentError !== '')
                    <div role="alert" class="rounded-xl border border-[var(--clay)] bg-[var(--clay)]/10 p-3 text-sm font-medium text-[var(--ink)]">
                        {{ $paymentError }}
                    </div>
                @endif

                <form wire:submit="submit" class="space-y-4">
                    <div>
                        <p class="text-sm font-semibold text-[var(--ink)] mb-2">Payment channel</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['gcash' => 'GCash', 'maya' => 'Maya', 'bank' => 'Bank'] as $key => $label)
                                <button
                                    type="button"
                                    wire:click="setMethod('{{ $key }}')"
                                    aria-pressed="{{ $method === $key ? 'true' : 'false' }}"
                                    class="min-h-12 rounded-full px-3 text-sm font-bold transition {{ $method === $key ? 'bg-[var(--court)] text-white' : 'border border-[var(--line)] bg-[var(--paper)] text-[var(--ink)]' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="referenceNo" class="block text-sm font-semibold text-[var(--ink)]">Reference number (optional)</label>
                        <input
                            id="referenceNo"
                            type="text"
                            wire:model="referenceNo"
                            placeholder="e.g., 801234567"
                            class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3.5 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                        >
                        @error('referenceNo')
                            <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="proofFile" class="block text-sm font-semibold text-[var(--ink)]">Upload screenshot or PDF (max 5 MB)</label>
                        <input
                            id="proofFile"
                            type="file"
                            accept="image/jpeg,image/png,application/pdf"
                            wire:model="proof"
                            class="mt-1 min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2.5 text-base text-[var(--ink)]"
                        >
                        @error('proof')
                            <p class="mt-1 text-xs font-medium text-[var(--clay-ink)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="text-xs text-[var(--ink-soft)]">{{ $cancelPolicyText }}</p>

                    <button
                        type="submit"
                        class="min-h-12 w-full rounded-full bg-[var(--court)] px-6 text-base font-bold text-white shadow-sm sm:hover:bg-[var(--court-dark)] active:scale-[0.97] transition-[transform,background-color] duration-150"
                    >
                        I've paid
                    </button>
                </form>
            </section>
        @endif
    @endif
</div>
