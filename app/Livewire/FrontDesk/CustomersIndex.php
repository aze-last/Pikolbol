<?php

namespace App\Livewire\FrontDesk;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use App\Services\CustomerService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class CustomersIndex extends Component
{
    public string $search = '';

    public ?int $selectedCustomerId = null;

    public string $staffNotes = '';

    public string $blockReason = '';

    public function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaff();
    }

    public function selectCustomer(int $customerId): void
    {
        $this->authorizeStaff();

        $customer = User::query()
            ->where('role', UserRole::Player)
            ->findOrFail($customerId);

        $this->selectedCustomerId = $customer->id;
        $this->staffNotes = (string) ($customer->staff_notes ?? '');
        $this->blockReason = '';
        $this->resetValidation(['staffNotes', 'blockReason']);
    }

    public function closeDrawer(): void
    {
        $this->selectedCustomerId = null;
        $this->blockReason = '';
        $this->resetValidation(['staffNotes', 'blockReason']);
    }

    public function saveNotes(CustomerService $customers): void
    {
        $this->authorizeStaff();

        $this->validate([
            'staffNotes' => 'nullable|string|max:1000',
        ]);

        abort_if($this->selectedCustomerId === null, 404);
        $customer = User::query()->where('role', UserRole::Player)->findOrFail($this->selectedCustomerId);

        $customers->updateNotes($customer, $this->staffNotes, auth()->user());
        session()->flash('status', 'Customer notes updated.');
    }

    public function blockCustomer(CustomerService $customers): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'blockReason' => 'required|string|max:255',
        ]);

        abort_if($this->selectedCustomerId === null, 404);
        $customer = User::query()->where('role', UserRole::Player)->findOrFail($this->selectedCustomerId);

        $customers->block($customer, $this->blockReason, auth()->user());
        $this->blockReason = '';
        session()->flash('status', 'Customer blocked from online booking.');
    }

    public function unblockCustomer(CustomerService $customers): void
    {
        $this->authorizeAdmin();

        abort_if($this->selectedCustomerId === null, 404);
        $customer = User::query()->where('role', UserRole::Player)->findOrFail($this->selectedCustomerId);

        $customers->unblock($customer, auth()->user());
        session()->flash('status', 'Customer unblocked.');
    }

    public function anonymizeCustomer(CustomerService $customers): void
    {
        $this->authorizeAdmin();

        abort_if($this->selectedCustomerId === null, 404);
        $customer = User::query()->where('role', UserRole::Player)->findOrFail($this->selectedCustomerId);

        $customers->anonymize($customer, auth()->user());
        session()->flash('status', 'Customer PII anonymized.');
    }

    public function render(): View
    {
        $query = User::query()
            ->where('role', UserRole::Player)
            ->withCount('bookings')
            ->withCount(['bookings as no_shows_count' => fn ($q) => $q->where('status', BookingStatus::NoShow)]);

        if ($this->search !== '') {
            $term = trim($this->search);
            $query->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            });
        }

        $customers = $query->orderBy('name')->get();

        $selectedCustomer = null;
        $selectedBookings = collect();

        if ($this->selectedCustomerId !== null) {
            $selectedCustomer = User::query()
                ->where('role', UserRole::Player)
                ->withCount('bookings')
                ->withCount(['bookings as no_shows_count' => fn ($q) => $q->where('status', BookingStatus::NoShow)])
                ->find($this->selectedCustomerId);

            if ($selectedCustomer !== null) {
                $selectedBookings = Booking::query()
                    ->with('court')
                    ->where('user_id', $selectedCustomer->id)
                    ->latest('start_at')
                    ->limit(25)
                    ->get();
            }
        }

        return view('livewire.front-desk.customers-index', [
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'selectedBookings' => $selectedBookings,
        ]);
    }
}
