<?php

namespace App\Livewire\Admin;

use App\Services\SettingService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class SettingsIndex extends Component
{
    use WithFileUploads;

    public int|string $slot_minutes = 30;

    public int|string $min_booking_minutes = 60;

    public int|string $max_booking_minutes = 120;

    public int|string $max_active_bookings_per_player = 3;

    public int|string $max_advance_days = 7;

    public int|string $buffer_minutes = 0;

    public int|string $payment_hold_minutes = 30;

    public int|string $cancel_cutoff_hours = 2;

    public int|string $checkin_grace_minutes = 15;

    public bool $extension_allowed = true;

    public string $overtime_policy = 'charge';

    public int|string $rental_grace_minutes = 5;

    public string $venue_name = '';

    public string $venue_address = '';

    public string $venue_contact = '';

    public string $payment_instructions = '';

    public string $cancellation_policy_text = '';

    public ?string $currentQrPath = null;

    public mixed $paymentQr = null;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(SettingService $settings)
    {
        $this->authorizeAdmin();

        $this->slot_minutes = $settings->getInt('slot_minutes');
        $this->min_booking_minutes = $settings->getInt('min_booking_minutes');
        $this->max_booking_minutes = $settings->getInt('max_booking_minutes');
        $this->max_active_bookings_per_player = $settings->getInt('max_active_bookings_per_player');
        $this->max_advance_days = $settings->getInt('max_advance_days');
        $this->buffer_minutes = $settings->getInt('buffer_minutes');
        $this->payment_hold_minutes = $settings->getInt('payment_hold_minutes');
        $this->cancel_cutoff_hours = $settings->getInt('cancel_cutoff_hours');
        $this->checkin_grace_minutes = $settings->getInt('checkin_grace_minutes');
        $this->extension_allowed = $settings->getBool('extension_allowed');
        $this->overtime_policy = $settings->get('overtime_policy');
        $this->rental_grace_minutes = $settings->getInt('rental_grace_minutes');
        $this->venue_name = $settings->get('venue_name');
        $this->venue_address = $settings->get('venue_address');
        $this->venue_contact = $settings->get('venue_contact');
        $this->payment_instructions = $settings->get('payment_instructions');
        $this->cancellation_policy_text = $settings->get('cancellation_policy_text');
        $this->currentQrPath = $settings->get('payment_qr_path');
    }

    public function save(SettingService $settings)
    {
        $this->authorizeAdmin();

        $this->validate([
            'slot_minutes' => 'required|integer|in:15,30,60',
            'min_booking_minutes' => 'required|integer|min:15|gte:slot_minutes',
            'max_booking_minutes' => 'required|integer|gte:min_booking_minutes|max:720',
            'max_active_bookings_per_player' => 'required|integer|min:1|max:50',
            'max_advance_days' => 'required|integer|min:1|max:90',
            'buffer_minutes' => 'required|integer|min:0|max:60',
            'payment_hold_minutes' => 'required|integer|min:5|max:1440',
            'cancel_cutoff_hours' => 'required|integer|min:0|max:168',
            'checkin_grace_minutes' => 'required|integer|min:0|max:120',
            'extension_allowed' => 'boolean',
            'overtime_policy' => 'required|in:charge,block',
            'rental_grace_minutes' => 'required|integer|min:0|max:120',
            'venue_name' => 'required|string|max:120',
            'venue_address' => 'nullable|string|max:255',
            'venue_contact' => 'nullable|string|max:60',
            'payment_instructions' => 'nullable|string|max:2000',
            'cancellation_policy_text' => 'nullable|string|max:500',
            'paymentQr' => 'nullable|image|max:5120',
        ]);

        $settings->set('slot_minutes', $this->slot_minutes, auth()->user());
        $settings->set('min_booking_minutes', $this->min_booking_minutes, auth()->user());
        $settings->set('max_booking_minutes', $this->max_booking_minutes, auth()->user());
        $settings->set('max_active_bookings_per_player', $this->max_active_bookings_per_player, auth()->user());
        $settings->set('max_advance_days', $this->max_advance_days, auth()->user());
        $settings->set('buffer_minutes', $this->buffer_minutes, auth()->user());
        $settings->set('payment_hold_minutes', $this->payment_hold_minutes, auth()->user());
        $settings->set('cancel_cutoff_hours', $this->cancel_cutoff_hours, auth()->user());
        $settings->set('checkin_grace_minutes', $this->checkin_grace_minutes, auth()->user());
        $settings->set('extension_allowed', $this->extension_allowed, auth()->user());
        $settings->set('overtime_policy', $this->overtime_policy, auth()->user());
        $settings->set('rental_grace_minutes', $this->rental_grace_minutes, auth()->user());
        $settings->set('venue_name', $this->venue_name, auth()->user());
        $settings->set('venue_address', $this->venue_address, auth()->user());
        $settings->set('venue_contact', $this->venue_contact, auth()->user());
        $settings->set('payment_instructions', $this->payment_instructions, auth()->user());
        $settings->set('cancellation_policy_text', $this->cancellation_policy_text, auth()->user());

        if ($this->paymentQr) {
            $path = $this->paymentQr->store('payment-qr', 'local');
            $settings->set('payment_qr_path', $path, auth()->user());
            $this->currentQrPath = $path;
            $this->paymentQr = null;
        }

        session()->flash('status', 'Settings saved successfully.');
    }

    public function render(): View
    {
        return view('livewire.admin.settings-index');
    }
}
