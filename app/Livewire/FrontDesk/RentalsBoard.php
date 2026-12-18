<?php

namespace App\Livewire\FrontDesk;

use App\Enums\BookingRentalStatus;
use App\Exceptions\RentalRuleException;
use App\Models\BookingRental;
use App\Models\RentalItem;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class RentalsBoard extends Component
{
    public string $search = '';

    public int|string $itemFilter = 'all';

    public string $mobileLane = 'reserved';

    public bool $showHistory = false;

    public ?string $boardError = null;

    public bool $showWalkInModal = false;

    public int|string|null $walkInItemId = null;

    public int $walkInQty = 1;

    public string $walkInCustomerName = '';

    public string $walkInCustomerPhone = '';

    public int $walkInDurationMinutes = 60;

    public ?string $walkInError = null;

    public ?int $waivingRentalId = null;

    public string $waiveReason = '';

    public ?int $damagingRentalId = null;

    public string $damageStatus = 'damaged';

    public string $damageChargePesos = '0.00';

    public string $damageNote = '';

    public function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaff();
        $this->walkInItemId = RentalItem::where('is_active', true)->orderBy('name')->value('id');
    }

    public function openWalkInModal(): void
    {
        $this->authorizeStaff();
        $this->showWalkInModal = true;
        $this->walkInItemId ??= RentalItem::where('is_active', true)->orderBy('name')->value('id');
        $this->walkInQty = 1;
        $this->walkInCustomerName = '';
        $this->walkInCustomerPhone = '';
        $this->walkInDurationMinutes = 60;
        $this->walkInError = null;
    }

    public function closeWalkInModal(): void
    {
        $this->showWalkInModal = false;
        $this->walkInError = null;
    }

    public function createWalkInRental(RentalService $rentals): void
    {
        $this->authorizeStaff();

        $this->validate([
            'walkInItemId' => 'required|integer|exists:rental_items,id',
            'walkInQty' => 'required|integer|min:1|max:50',
            'walkInCustomerName' => 'required|string|max:120',
            'walkInCustomerPhone' => 'required|string|max:30',
            'walkInDurationMinutes' => 'required|integer|min:30|max:480',
        ]);

        $item = RentalItem::findOrFail((int) $this->walkInItemId);
        $dueUtc = CarbonImmutable::now('UTC')->addMinutes((int) $this->walkInDurationMinutes);

        try {
            $rentals->createWalkInRental(
                $item,
                (int) $this->walkInQty,
                $this->walkInCustomerName,
                $this->walkInCustomerPhone,
                $dueUtc,
                auth()->user(),
                true
            );
        } catch (RentalRuleException $e) {
            $this->walkInError = $e->getMessage();

            return;
        }

        $this->closeWalkInModal();
        session()->flash('status', 'Walk-in rental issued.');
    }

    public function issueRental(int $rentalId, RentalService $rentals): void
    {
        $this->authorizeStaff();
        $rental = BookingRental::findOrFail($rentalId);
        Gate::authorize('manage', $rental);

        try {
            $rentals->issue($rental, auth()->user());
        } catch (RentalRuleException $e) {
            $this->boardError = $e->getMessage();

            return;
        }

        $this->boardError = null;
        session()->flash('status', 'Rental issued.');
    }

    public function returnRental(int $rentalId, bool $refundDeposit = false): void
    {
        $this->authorizeStaff();
        $rental = BookingRental::findOrFail($rentalId);
        Gate::authorize('manage', $rental);

        try {
            app(RentalService::class)->returnRental($rental, auth()->user(), $refundDeposit);
        } catch (RentalRuleException $e) {
            $this->boardError = $e->getMessage();

            return;
        }

        $this->boardError = null;
        session()->flash('status', 'Rental returned.');
    }

    public function openWaiveModal(int $rentalId): void
    {
        $this->authorizeStaff();
        BookingRental::findOrFail($rentalId);
        $this->waivingRentalId = $rentalId;
        $this->waiveReason = '';
        $this->resetValidation('waiveReason');
    }

    public function closeWaiveModal(): void
    {
        $this->waivingRentalId = null;
        $this->waiveReason = '';
        $this->resetValidation('waiveReason');
    }

    public function confirmWaiveFee(RentalService $rentals): void
    {
        $this->authorizeStaff();
        $this->validate([
            'waiveReason' => 'required|string|max:255',
        ]);

        abort_if($this->waivingRentalId === null, 404);
        $rental = BookingRental::findOrFail((int) $this->waivingRentalId);
        Gate::authorize('manage', $rental);

        try {
            $rentals->waiveLateFee($rental, auth()->user(), $this->waiveReason);
        } catch (RentalRuleException $e) {
            $this->boardError = $e->getMessage();

            return;
        }

        $this->closeWaiveModal();
        session()->flash('status', 'Late fee waived.');
    }

    public function openDamageModal(int $rentalId): void
    {
        $this->authorizeStaff();
        $rental = BookingRental::with('rentalItem')->findOrFail($rentalId);

        $this->damagingRentalId = $rental->id;
        $this->damageStatus = BookingRentalStatus::Damaged->value;
        $defaultCharge = $rental->rentalItem?->deposit_centavos ?? $rental->price_centavos;
        $this->damageChargePesos = number_format($defaultCharge / 100, 2, '.', '');
        $this->damageNote = '';
        $this->resetValidation(['damageStatus', 'damageChargePesos', 'damageNote']);
    }

    public function closeDamageModal(): void
    {
        $this->damagingRentalId = null;
        $this->damageNote = '';
        $this->resetValidation(['damageStatus', 'damageChargePesos', 'damageNote']);
    }

    public function confirmLostOrDamaged(RentalService $rentals): void
    {
        $this->authorizeStaff();
        $this->validate([
            'damageStatus' => 'required|in:lost,damaged',
            'damageChargePesos' => 'required|numeric|min:0|max:500000',
            'damageNote' => 'required|string|max:255',
        ]);

        abort_if($this->damagingRentalId === null, 404);
        $rental = BookingRental::findOrFail((int) $this->damagingRentalId);
        Gate::authorize('manage', $rental);

        $chargeCentavos = (int) round(((float) $this->damageChargePesos) * 100);

        try {
            $rentals->markLostOrDamaged(
                $rental,
                BookingRentalStatus::from($this->damageStatus),
                $chargeCentavos,
                $this->damageNote,
                auth()->user()
            );
        } catch (RentalRuleException $e) {
            $this->boardError = $e->getMessage();

            return;
        }

        $this->closeDamageModal();
        session()->flash('status', 'Rental status updated.');
    }

    public function render(RentalService $rentals): View
    {
        $now = CarbonImmutable::now('UTC');
        $dueSoonCutoff = $now->addMinutes(15);

        $items = RentalItem::where('is_active', true)->orderBy('name')->get();
        $stockSummary = $items->map(fn (RentalItem $item): array => [
            'item' => $item,
            'available' => $rentals->availableStockForWindow($item, $now, $now->addHour()),
        ]);

        $query = BookingRental::query()
            ->with(['rentalItem', 'booking.court'])
            ->when($this->itemFilter !== 'all', fn ($q) => $q->where('rental_item_id', (int) $this->itemFilter))
            ->when($this->search !== '', function ($q): void {
                $term = trim($this->search);
                $q->where(function ($sub) use ($term): void {
                    $sub->where('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_phone', 'like', "%{$term}%")
                        ->orWhereHas('rentalItem', fn ($iq) => $iq->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('due_at');

        $allRentals = $query->get();

        $lanes = [
            'reserved' => $allRentals->where('status', BookingRentalStatus::Reserved)->values(),
            'out' => $allRentals->filter(fn (BookingRental $r): bool => $r->status === BookingRentalStatus::Out && $r->due_at->gt($dueSoonCutoff))->values(),
            'due_soon' => $allRentals->filter(fn (BookingRental $r): bool => $r->status === BookingRentalStatus::Out && $r->due_at->lte($dueSoonCutoff))->values(),
            'late' => $allRentals->where('status', BookingRentalStatus::Late)->values(),
        ];

        $historyRentals = $allRentals->filter(
            fn (BookingRental $r): bool => in_array($r->status, [BookingRentalStatus::Returned, BookingRentalStatus::Lost, BookingRentalStatus::Damaged], true)
        )->values();

        $activeCount = $lanes['reserved']->count() + $lanes['out']->count() + $lanes['due_soon']->count() + $lanes['late']->count();
        $pendingAddonCount = $lanes['reserved']->whereNotNull('added_at')->count();

        return view('livewire.front-desk.rentals-board', [
            'items' => $items,
            'stockSummary' => $stockSummary,
            'lanes' => $lanes,
            'historyRentals' => $historyRentals,
            'activeCount' => $activeCount,
            'pendingAddonCount' => $pendingAddonCount,
            'rentalService' => $rentals,
        ]);
    }
}
