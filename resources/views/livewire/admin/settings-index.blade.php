<div class="space-y-6 min-w-0">

    @if (session('status'))
        <div class="rounded-md bg-green-100 p-4 text-green-800 text-sm mb-4 animate-bounce">
            {{ session('status') }}
        </div>
    @endif

    <fieldset>
        <legend class="sr-only">Settings</legend>

        <!-- Slot minutes -->
        <div>
            <label for="slot_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Slot minutes
            </label>
            <select name="slot_minutes" id="slot_minutes" wire:model="slot_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="15" {{ $slot_minutes == 15 ? 'selected' : '' }}>15</option>
                <option value="30" {{ $slot_minutes == 30 ? 'selected' : '' }}>30</option>
                <option value="60" {{ $slot_minutes == 60 ? 'selected' : '' }}>60</option>
            </select>
            @error('slot_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Min booking minutes -->
        <div>
            <label for="min_booking_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Min booking minutes
            </label>
            <select name="min_booking_minutes" id="min_booking_minutes" wire:model="min_booking_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="15">15</option>
                <option value="30">30</option>
                <option value="60">60</option>
            </select>
            @error('min_booking_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Max booking minutes -->
        <div>
            <label for="max_booking_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Max booking minutes
            </label>
            <select name="max_booking_minutes" id="max_booking_minutes" wire:model="max_booking_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="120">120</option>
                <option value="180">180</option>
            </select>
            @error('max_booking_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Max active bookings per player -->
        <div>
            <label for="max_active_bookings_per_player" class="block text-sm font-medium var(--ink) mb-1.5">
                Max active bookings per player
            </label>
            <select name="max_active_bookings_per_player" id="max_active_bookings_per_player" wire:model="max_active_bookings_per_player" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="1">1</option>
                <option value="3">3</option>
                <option value="5">5</option>
                <option value="50">50</option>
            </select>
            @error('max_active_bookings_per_player')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Max advance days -->
        <div>
            <label for="max_advance_days" class="block text-sm font-medium var(--ink) mb-1.5">
                Max advance days
            </label>
            <select name="max_advance_days" id="max_advance_days" wire:model="max_advance_days" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="7">7</option>
                <option value="14">14</option>
                <option value="90">90</option>
            </select>
            @error('max_advance_days')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Buffer minutes -->
        <div>
            <label for="buffer_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Buffer minutes
            </label>
            <select name="buffer_minutes" id="buffer_minutes" wire:model="buffer_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="0">0</option>
                <option value="10">10</option>
                <option value="30">30</option>
                <option value="60">60</option>
            </select>
            @error('buffer_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Payment hold minutes -->
        <div>
            <label for="payment_hold_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Payment hold minutes
            </label>
            <select name="payment_hold_minutes" id="payment_hold_minutes" wire:model="payment_hold_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="5">5</option>
                <option value="30">30</option>
                <option value="60">60</option>
                <option value="1440">1440</option>
            </select>
            @error('payment_hold_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Cancel cutoff hours -->
        <div>
            <label for="cancel_cutoff_hours" class="block text-sm font-medium var(--ink) mb-1.5">
                Cancel cutoff hours
            </label>
            <select name="cancel_cutoff_hours" id="cancel_cutoff_hours" wire:model="cancel_cutoff_hours" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="0">0</option>
                <option value="2">2</option>
                <option value="4">4</option>
                <option value="168">168</option>
            </select>
            @error('cancel_cutoff_hours')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Checkin grace minutes -->
        <div>
            <label for="checkin_grace_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Check-in grace minutes
            </label>
            <select name="checkin_grace_minutes" id="checkin_grace_minutes" wire:model="checkin_grace_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="0">0</option>
                <option value="15">15</option>
                <option value="30">30</option>
                <option value="120">120</option>
            </select>
            @error('checkin_grace_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Extension allowed -->
        <div>
            <label for="extension_allowed" class="block text-sm font-medium var(--ink) mb-1.5 flex items-center">
                <input type="checkbox" name="extension_allowed" id="extension_allowed" wire:model="extension_allowed" class="peer block h-4 w-4 rounded var(--line) var(--court) var(--paper) border-0 cursor-pointer rounded-md focus:ring-2 peer-focus:ring-primary transition-colors bg-white checked:var(--court-dark)">
                <span class="ml-2 flex-1 text-base min-h-11">{{ $this->extension_allowed ? 'Allowed' : 'Not allowed' }}</span>
            </label>
            @error('extension_allowed')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Overtime policy -->
        <div>
            <label for="overtime_policy" class="block text-sm font-medium var(--ink) mb-1.5">
                Overtime policy
            </label>
            <select name="overtime_policy" id="overtime_policy" wire:model="overtime_policy" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="charge">Charge</option>
                <option value="block">Block</option>
            </select>
            @error('overtime_policy')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Rental grace minutes -->
        <div>
            <label for="rental_grace_minutes" class="block text-sm font-medium var(--ink) mb-1.5">
                Rental grace minutes
            </label>
            <select name="rental_grace_minutes" id="rental_grace_minutes" wire:model="rental_grace_minutes" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors">
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="30">30</option>
                <option value="120">120</option>
            </select>
            @error('rental_grace_minutes')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Venue name -->
        <div>
            <label for="venue_name" class="block text-sm font-medium var(--ink) mb-1.5">
                Venue name
            </label>
            <input type="text" name="venue_name" id="venue_name" wire:model="venue_name" autocomplete="name" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors" maxlength="120" value="{{ $venue_name }}">
            @error('venue_name')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Venue address -->
        <div>
            <label for="venue_address" class="block text-sm font-medium var(--ink) mb-1.5">
                Venue address
            </label>
            <input type="text" name="venue_address" id="venue_address" wire:model="venue_address" autocomplete="street-address" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors" maxlength="255" value="{{ $venue_address }}">
            @error('venue_address')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Venue contact -->
        <div>
            <label for="venue_contact" class="block text-sm font-medium var(--ink) mb-1.5">
                Venue contact
            </label>
            <input type="text" name="venue_contact" id="venue_contact" wire:model="venue_contact" autocomplete="tel" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors" maxlength="60" value="{{ $venue_contact }}">
            @error('venue_contact')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Payment instructions -->
        <div>
            <label for="payment_instructions" class="block text-sm font-medium var(--ink) mb-1.5">
                Payment instructions
            </label>
            <textarea name="payment_instructions" id="payment_instructions" wire:model="payment_instructions" rows="3" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors" maxlength="2000">{{ $payment_instructions }}</textarea>
            @error('payment_instructions')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Cancellation policy text -->
        <div>
            <label for="cancellation_policy_text" class="block text-sm font-medium var(--ink) mb-1.5">
                Cancellation policy text
            </label>
            <textarea name="cancellation_policy_text" id="cancellation_policy_text" wire:model="cancellation_policy_text" rows="3" class="mt-1.5 block w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary transition-colors" maxlength="500">{{ $cancellation_policy_text }}</textarea>
            @error('cancellation_policy_text')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Payment QR -->
        <div>
            <label for="paymentQr" class="block text-sm font-medium var(--ink) mb-1.5 flex items-center">
                <input type="file" name="paymentQr" id="paymentQr" wire:model="paymentQr" accept="image/*" class="peer block h-10 w-full rounded-md border var(--line) var(--court) var(--paper) bg-transparent py-2 px-3 text-base min-h-11 cursor-pointer rounded-md hover:var(--court-dark) transition-colors hidden">
                @if($currentQrPath)
                    <span class="ml-2 text-sm var(--ink-soft)">{{ $currentQrPath }}</span>
                @endif
            </label>
            @error('paymentQr')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Save button -->
        <div>
            <button type="submit" wire:submit.prevent="save" class="inline-flex rounded-md bg-primary px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                Save Settings
            </button>
        </div>
    </fieldset>
</div>