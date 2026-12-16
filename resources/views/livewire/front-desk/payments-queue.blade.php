<div class="space-y-4 min-w-0" wire:poll.15s>
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court)]">
            {{ session('status') }}
        </div>
    @endif

    @if ($queueError)
        <div role="alert" class="rounded-xl border border-[var(--clay)]/30 bg-[var(--clay)]/10 px-4 py-3 text-sm font-medium text-[var(--clay-ink)]">
            {{ $queueError }}
        </div>
    @endif

    <div class="flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)]">Payments Queue</h1>
            <p class="text-sm text-[var(--ink-soft)] tabular-nums">
                {{ $pendingCount }} pending verification
            </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <select
                wire:model.live="statusFilter"
                aria-label="Filter payment status"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--court)]"
            >
                <option value="pending">Pending Verification</option>
                <option value="verified">Verified</option>
                <option value="rejected">Rejected</option>
                <option value="refunded">Refunded</option>
                <option value="all">All Payments</option>
            </select>

            <input
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="Search customer, phone, ref..."
                aria-label="Search payments"
                class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--court)] sm:w-64"
            >
        </div>
    </div>

    @if ($payments->isEmpty())
        <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--card)] p-8 text-center">
            <p class="text-base font-semibold text-[var(--ink)]">
                {{ $statusFilter === 'pending' && $search === '' ? 'No pending payments' : 'No matching payments' }}
            </p>
            <p class="max-w-md text-sm text-[var(--ink-soft)]">
                Uploaded GCash, Maya, and bank transfer proofs awaiting review will appear here automatically.
            </p>
            <a
                href="{{ route('front-desk.calendar') }}"
                class="min-h-11 inline-flex items-center justify-center rounded-xl bg-[var(--court)] px-4 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]"
            >
                Open Calendar
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($payments as $payment)
                @php
                    $booking = $payment->booking;
                    $statusStyles = [
                        'pending' => 'bg-[var(--amber-tint)] text-[var(--amber-ink)] border-[var(--amber)]/40',
                        'verified' => 'bg-[var(--ball)] text-[var(--ink)] border-[var(--court)]',
                        'rejected' => 'bg-[var(--clay-tint)] text-[var(--clay-ink)] border-[var(--clay)]/30',
                        'refunded' => 'bg-[var(--sky-tint)] text-[var(--sky-ink)] border-[var(--sky)]/30',
                    ];
                    $badgeClass = $statusStyles[$payment->status->value] ?? 'bg-[var(--paper)] text-[var(--ink)] border-[var(--line)]';
                @endphp
                <article class="flex min-w-0 flex-col justify-between gap-4 rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
                    <div class="space-y-3 min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-bold text-[var(--ink)]">
                                    {{ $booking?->customer_name ?? 'Guest Player' }}
                                </h2>
                                <p class="truncate text-sm text-[var(--ink-soft)] tabular-nums">
                                    {{ $booking?->customer_phone }}
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide {{ $badgeClass }}">
                                {{ $payment->status->label() }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 rounded-xl border border-[var(--line)] bg-[var(--mist)] p-3 text-sm">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-soft)]">Amount</p>
                                <p class="mt-0.5 font-bold text-[var(--court)] tabular-nums">
                                    ₱{{ number_format($payment->amount_centavos / 100, 2) }}
                                </p>
                                <p class="text-xs text-[var(--ink-soft)]">{{ $payment->method->label() }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-soft)]">Reference</p>
                                <p class="mt-0.5 break-all font-mono text-xs font-semibold text-[var(--ink)]">
                                    {{ $payment->reference_no ?? '—' }}
                                </p>
                            </div>
                        </div>

                        @if ($booking)
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--ink-soft)]">
                                <span class="font-medium text-[var(--ink)]">
                                    {{ $booking->court?->name ?? 'Court' }}
                                    · {{ $booking->start_at->setTimezone('Asia/Manila')->format('M j, g:i A') }}–{{ $booking->end_at->setTimezone('Asia/Manila')->format('g:i A') }}
                                </span>
                                @if ($booking->hold_expires_at)
                                    @if ($booking->hold_expires_at->isFuture())
                                        <span class="shrink-0 rounded-full bg-[var(--amber)]/15 px-2.5 py-0.5 font-semibold text-[var(--amber-ink)] tabular-nums">
                                            Hold {{ (int) now('UTC')->diffInMinutes($booking->hold_expires_at) }}m left
                                        </span>
                                    @else
                                        <span class="shrink-0 rounded-full bg-[var(--clay)]/15 px-2.5 py-0.5 font-semibold text-[var(--clay-ink)]">
                                            Hold expired
                                        </span>
                                    @endif
                                @endif
                            </div>
                        @endif

                        @if ($payment->note)
                            <p class="rounded-xl bg-[var(--paper)] px-3 py-2 text-xs text-[var(--ink-soft)] break-words">
                                Note: {{ $payment->note }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 border-t border-[var(--line)] pt-3">
                        @if ($payment->proof_path)
                            <button
                                type="button"
                                wire:click="openProofModal({{ $payment->id }})"
                                class="min-h-11 inline-flex items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--card)] active:scale-[0.97] transition-[transform,background-color] duration-150"
                            >
                                View Proof
                            </button>
                        @endif

                        @if ($booking)
                            <a
                                href="{{ route('front-desk.calendar', ['booking' => $booking->id]) }}"
                                class="min-h-11 inline-flex items-center justify-center rounded-xl border border-[var(--line)] px-3 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)] active:scale-[0.97] transition-[transform,background-color] duration-150"
                            >
                                Open Booking
                            </a>
                        @endif

                        @if ($payment->status->value === 'pending')
                            <button
                                type="button"
                                wire:click="verifyPayment({{ $payment->id }})"
                                wire:loading.attr="disabled"
                                wire:target="verifyPayment({{ $payment->id }})"
                                class="min-h-11 inline-flex flex-1 items-center justify-center rounded-xl bg-[var(--court)] px-4 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] active:scale-[0.97] disabled:opacity-60 transition-[transform,background-color,opacity] duration-150"
                            >
                                <span wire:loading.remove wire:target="verifyPayment({{ $payment->id }})">Verify</span>
                                <span wire:loading wire:target="verifyPayment({{ $payment->id }})">Verifying…</span>
                            </button>
                            <button
                                type="button"
                                wire:click="startReject({{ $payment->id }})"
                                class="min-h-11 inline-flex items-center justify-center rounded-xl border border-[var(--clay)] px-4 text-sm font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10 active:scale-[0.97] transition-[transform,background-color] duration-150"
                            >
                                Reject
                            </button>
                        @elseif ($payment->status->value === 'verified')
                            <button
                                type="button"
                                wire:click="startRefund({{ $payment->id }})"
                                class="min-h-11 inline-flex items-center justify-center rounded-xl border border-[var(--sky)] px-4 text-sm font-semibold text-[var(--sky-ink)] sm:hover:bg-[var(--sky)]/10 active:scale-[0.97] transition-[transform,background-color] duration-150"
                            >
                                Mark Refunded
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if ($payments->hasPages())
            <div class="pt-2">
                {{ $payments->links() }}
            </div>
        @endif
    @endif

    @if ($previewPayment)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-0 sm:p-4 motion-safe-fade"
            role="dialog"
            aria-modal="true"
            aria-label="Payment proof preview"
            x-data
            x-init="$nextTick(() => $refs.proofPanel?.focus())"
            @keydown.escape.window="$wire.closeProofModal()"
        >
            <div class="absolute inset-0 bg-black/60 backdrop-blur-[2px]" wire:click="closeProofModal" aria-hidden="true"></div>
            <div x-ref="proofPanel" tabindex="-1" class="relative flex h-[100dvh] w-full max-w-2xl flex-col overflow-hidden bg-[var(--card)] pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:max-h-[90dvh] sm:rounded-2xl focus:outline-none">
                <div class="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-bold text-[var(--ink)]">Payment Proof</h2>
                        <p class="truncate text-xs text-[var(--ink-soft)]">
                            {{ $previewPayment->booking?->customer_name }} · Ref: {{ $previewPayment->reference_no ?? '—' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeProofModal" class="min-h-11 min-w-11 rounded-xl text-lg text-[var(--ink)] active:scale-95 transition-transform duration-150 sm:hover:bg-[var(--paper)]" aria-label="Close proof preview">
                        &times;
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto bg-[var(--paper)] p-4">
                    @php
                        $proofUrl = route('payments.proof', $previewPayment);
                        $isPdf = str_ends_with(strtolower((string) $previewPayment->proof_path), '.pdf');
                    @endphp
                    @if ($isPdf)
                        <iframe src="{{ $proofUrl }}" title="Payment proof PDF" class="h-[65dvh] w-full rounded-xl border border-[var(--line)] bg-white"></iframe>
                    @else
                        <img src="{{ $proofUrl }}" alt="Payment proof uploaded by {{ $previewPayment->booking?->customer_name ?? 'player' }}" class="mx-auto max-h-[65dvh] w-auto rounded-xl border border-[var(--line)] object-contain">
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-[var(--line)] px-4 py-3">
                    <a
                        href="{{ $proofUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="min-h-11 inline-flex items-center justify-center rounded-xl border border-[var(--line)] px-4 text-sm font-medium text-[var(--ink)] sm:hover:bg-[var(--paper)]"
                    >
                        Open File
                    </a>
                    <button
                        type="button"
                        wire:click="closeProofModal"
                        class="min-h-11 inline-flex items-center justify-center rounded-xl bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($rejectingPaymentId !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="Reject payment">
            <div class="absolute inset-0 bg-black/60" wire:click="cancelReject" aria-hidden="true"></div>
            <form wire:submit="confirmReject" class="relative flex h-[100dvh] w-full max-w-md flex-col justify-between bg-[var(--card)] p-4 pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:rounded-2xl">
                <div class="space-y-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Reject Payment</h2>
                    <p class="text-sm text-[var(--ink-soft)]">
                        If the hold timer is still active, the booking returns to pending payment; otherwise the hold expires and slots are released.
                    </p>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Reason
                        <input
                            type="text"
                            wire:model="rejectReason"
                            placeholder="e.g., Blurry receipt or wrong reference"
                            class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                        >
                        @error('rejectReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="cancelReject" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                        Cancel
                    </button>
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--clay-ink)] text-sm font-semibold text-white">
                        Confirm Reject
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($refundingPaymentId !== null)
        <div class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-label="Refund payment">
            <div class="absolute inset-0 bg-black/60" wire:click="cancelRefund" aria-hidden="true"></div>
            <form wire:submit="confirmRefund" class="relative flex h-[100dvh] w-full max-w-md flex-col justify-between bg-[var(--card)] p-4 pb-[env(safe-area-inset-bottom)] shadow-xl sm:h-auto sm:rounded-2xl">
                <div class="space-y-3">
                    <h2 class="text-lg font-bold text-[var(--ink)]">Mark Payment Refunded</h2>
                    <p class="text-sm text-[var(--ink-soft)]">
                        Provide a reason for recording this manual refund in the audit log.
                    </p>
                    <label class="flex flex-col gap-1 text-sm font-medium text-[var(--ink)]">
                        Refund reason
                        <input
                            type="text"
                            wire:model="refundReason"
                            placeholder="e.g., Rainout refund or duplicate transfer"
                            class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)] focus:border-[var(--court)] focus:outline-none"
                        >
                        @error('refundReason') <span class="text-xs text-[var(--clay-ink)]">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="cancelRefund" class="min-h-11 flex-1 rounded-xl border border-[var(--line)] text-sm font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]">
                        Cancel
                    </button>
                    <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[var(--sky)] text-sm font-semibold text-[var(--ink)]">
                        Confirm Refund
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
