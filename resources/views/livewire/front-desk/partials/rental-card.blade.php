@php
    $projectedFee = $rental->fee_waived
        ? 0
        : max($rental->late_fee_centavos, $rentalService->computeLateFeeCentavos($rental));
@endphp
<article class="space-y-3 rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-sm min-w-0">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="truncate font-bold text-[var(--ink)]">
                {{ $rental->rentalItem?->name }} &times; {{ $rental->qty }}
            </p>
            <p class="truncate text-xs text-[var(--ink-soft)]">
                {{ $rental->customer_name ?? $rental->booking?->customer_name ?? 'Guest' }}
                @if ($rental->booking?->court)
                    · {{ $rental->booking->court->name }}
                @endif
            </p>
        </div>
        <span class="shrink-0 rounded-full border border-[var(--line)] bg-[var(--card)] px-2 py-0.5 text-xs font-semibold uppercase">
            {{ $rental->status->label() }}
        </span>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--ink-soft)] tabular-nums">
        <span>Due {{ $rental->due_at->setTimezone('Asia/Manila')->format('g:i A') }}</span>
        <span class="font-semibold text-[var(--court)]">₱{{ number_format($rental->price_centavos / 100, 2) }}</span>
    </div>

    @if ($rental->deposit_centavos > 0)
        <p class="text-xs text-[var(--ink-soft)] tabular-nums">
            Deposit ₱{{ number_format($rental->deposit_centavos / 100, 2) }}
            @if ($rental->deposit_refunded_at)
                · Refunded
            @endif
        </p>
    @endif

    @if ($projectedFee > 0 && ! $rental->fee_waived)
        <p class="rounded-lg bg-[var(--clay)]/10 px-2 py-1 text-xs font-semibold text-[var(--clay-ink)] tabular-nums">
            Late fee: ₱{{ number_format($projectedFee / 100, 2) }}
        </p>
    @elseif ($rental->fee_waived)
        <p class="text-xs font-medium text-[var(--ink-soft)]">Late fee waived</p>
    @endif

    @if ($rental->charge_centavos !== null)
        <p class="text-xs font-semibold text-[var(--clay-ink)] tabular-nums">
            Incident charge: ₱{{ number_format($rental->charge_centavos / 100, 2) }}
        </p>
    @endif

    <div class="flex flex-wrap gap-2 pt-1">
        @if ($rental->status->value === 'reserved')
            <button
                type="button"
                wire:click="issueRental({{ $rental->id }})"
                class="min-h-11 flex-1 rounded-xl bg-[var(--court)] px-3 text-xs font-semibold text-white sm:hover:bg-[var(--court-dark)]"
            >
                Issue
            </button>
        @elseif (in_array($rental->status->value, ['out', 'late'], true))
            <button
                type="button"
                wire:click="returnRental({{ $rental->id }}, {{ $rental->deposit_centavos > 0 ? 'true' : 'false' }})"
                class="min-h-11 flex-1 rounded-xl bg-[var(--court)] px-3 text-xs font-semibold text-white sm:hover:bg-[var(--court-dark)]"
            >
                {{ $rental->deposit_centavos > 0 ? 'Return + Refund Deposit' : 'Return' }}
            </button>
        @endif

        @if (($projectedFee > 0 || $rental->status->value === 'late') && ! $rental->fee_waived)
            <button
                type="button"
                wire:click="openWaiveModal({{ $rental->id }})"
                class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 text-xs font-semibold text-[var(--ink)] sm:hover:bg-[var(--paper)]"
            >
                Waive Fee
            </button>
        @endif

        @if ($rental->status->holdsStock())
            <button
                type="button"
                wire:click="openDamageModal({{ $rental->id }})"
                class="min-h-11 rounded-xl border border-[var(--clay)]/40 bg-[var(--card)] px-3 text-xs font-semibold text-[var(--clay-ink)] sm:hover:bg-[var(--clay)]/10"
            >
                Lost/Damaged
            </button>
        @endif
    </div>
</article>
