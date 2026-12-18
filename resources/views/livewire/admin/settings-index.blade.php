<div class="space-y-6 min-w-0">
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight text-[var(--ink)]">Club Rules &amp; Venue Settings</h1>
            <p class="text-sm text-[var(--ink-soft)]">Configure booking durations, hold timers, cancellation cutoffs, and payment QR instructions.</p>
        </div>
        <button type="submit" form="venue-settings-form" class="min-h-11 w-full sm:w-auto rounded-full bg-[var(--court)] px-6 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)] shrink-0">
            Save Settings
        </button>
    </div>

    <form id="venue-settings-form" wire:submit="save" class="space-y-4">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
                <h2 class="text-base font-bold text-[var(--ink)]">Booking &amp; Rental Rules</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="slot_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Slot minutes</label>
                        <select name="slot_minutes" id="slot_minutes" wire:model="slot_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="15">15</option>
                            <option value="30">30</option>
                            <option value="60">60</option>
                        </select>
                        @error('slot_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="min_booking_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Min booking minutes</label>
                        <select name="min_booking_minutes" id="min_booking_minutes" wire:model="min_booking_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="15">15</option>
                            <option value="30">30</option>
                            <option value="60">60</option>
                        </select>
                        @error('min_booking_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="max_booking_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Max booking minutes</label>
                        <select name="max_booking_minutes" id="max_booking_minutes" wire:model="max_booking_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="120">120</option>
                            <option value="180">180</option>
                        </select>
                        @error('max_booking_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="max_active_bookings_per_player" class="block text-sm font-medium text-[var(--ink)] mb-1">Max active bookings per player</label>
                        <select name="max_active_bookings_per_player" id="max_active_bookings_per_player" wire:model="max_active_bookings_per_player" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="1">1</option>
                            <option value="3">3</option>
                            <option value="5">5</option>
                            <option value="50">50</option>
                        </select>
                        @error('max_active_bookings_per_player') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="max_advance_days" class="block text-sm font-medium text-[var(--ink)] mb-1">Max advance days</label>
                        <select name="max_advance_days" id="max_advance_days" wire:model="max_advance_days" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="7">7</option>
                            <option value="14">14</option>
                            <option value="90">90</option>
                        </select>
                        @error('max_advance_days') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="buffer_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Buffer minutes</label>
                        <select name="buffer_minutes" id="buffer_minutes" wire:model="buffer_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="0">0</option>
                            <option value="10">10</option>
                            <option value="30">30</option>
                            <option value="60">60</option>
                        </select>
                        @error('buffer_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="payment_hold_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Payment hold minutes</label>
                        <select name="payment_hold_minutes" id="payment_hold_minutes" wire:model="payment_hold_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="5">5</option>
                            <option value="30">30</option>
                            <option value="60">60</option>
                            <option value="1440">1440</option>
                        </select>
                        @error('payment_hold_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="cancel_cutoff_hours" class="block text-sm font-medium text-[var(--ink)] mb-1">Cancel cutoff hours</label>
                        <select name="cancel_cutoff_hours" id="cancel_cutoff_hours" wire:model="cancel_cutoff_hours" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="0">0</option>
                            <option value="2">2</option>
                            <option value="4">4</option>
                            <option value="168">168</option>
                        </select>
                        @error('cancel_cutoff_hours') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="checkin_grace_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Check-in grace minutes</label>
                        <select name="checkin_grace_minutes" id="checkin_grace_minutes" wire:model="checkin_grace_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="0">0</option>
                            <option value="15">15</option>
                            <option value="30">30</option>
                            <option value="120">120</option>
                        </select>
                        @error('checkin_grace_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="rental_grace_minutes" class="block text-sm font-medium text-[var(--ink)] mb-1">Rental grace minutes</label>
                        <select name="rental_grace_minutes" id="rental_grace_minutes" wire:model="rental_grace_minutes" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="5">5</option>
                            <option value="10">10</option>
                            <option value="30">30</option>
                            <option value="120">120</option>
                        </select>
                        @error('rental_grace_minutes') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="overtime_policy" class="block text-sm font-medium text-[var(--ink)] mb-1">Overtime policy</label>
                        <select name="overtime_policy" id="overtime_policy" wire:model="overtime_policy" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                            <option value="charge">Charge</option>
                            <option value="block">Block</option>
                        </select>
                        @error('overtime_policy') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-end">
                        <label for="extension_allowed" class="min-h-11 w-full inline-flex items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 cursor-pointer text-sm font-medium text-[var(--ink)]">
                            <input type="checkbox" name="extension_allowed" id="extension_allowed" wire:model="extension_allowed" class="h-5 w-5 accent-[var(--court)]">
                            <span>Extensions {{ $this->extension_allowed ? 'allowed' : 'blocked' }}</span>
                        </label>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
                <h2 class="text-base font-bold text-[var(--ink)]">Venue &amp; Payment Details</h2>

                <div>
                    <label for="venue_name" class="block text-sm font-medium text-[var(--ink)] mb-1">Venue name</label>
                    <input type="text" name="venue_name" id="venue_name" wire:model="venue_name" autocomplete="name" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="120">
                    @error('venue_name') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="venue_address" class="block text-sm font-medium text-[var(--ink)] mb-1">Venue address</label>
                    <input type="text" name="venue_address" id="venue_address" wire:model="venue_address" autocomplete="street-address" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="255">
                    @error('venue_address') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="venue_contact" class="block text-sm font-medium text-[var(--ink)] mb-1">Venue contact</label>
                    <input type="text" name="venue_contact" id="venue_contact" wire:model="venue_contact" autocomplete="tel" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="60">
                    @error('venue_contact') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="payment_instructions" class="block text-sm font-medium text-[var(--ink)] mb-1">Payment instructions</label>
                    <textarea name="payment_instructions" id="payment_instructions" wire:model="payment_instructions" rows="3" class="w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)]" maxlength="2000"></textarea>
                    @error('payment_instructions') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="cancellation_policy_text" class="block text-sm font-medium text-[var(--ink)] mb-1">Cancellation policy text</label>
                    <textarea name="cancellation_policy_text" id="cancellation_policy_text" wire:model="cancellation_policy_text" rows="2" class="w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] p-3 text-base text-[var(--ink)]" maxlength="500"></textarea>
                    @error('cancellation_policy_text') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="paymentQr" class="block text-sm font-medium text-[var(--ink)] mb-1">Venue payment QR image</label>
                    <input type="file" name="paymentQr" id="paymentQr" wire:model="paymentQr" accept="image/*" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-base text-[var(--ink)]">
                    @if ($currentQrPath)
                        <p class="mt-1 text-xs text-[var(--ink-soft)] truncate">Current file: {{ $currentQrPath }}</p>
                    @endif
                    @error('paymentQr') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>
    </form>
</div>
