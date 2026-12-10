<?php

namespace App\Livewire\Admin;

use App\Models\RentalItem;
use App\Services\AuditLogger;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class RentalsIndex extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public int|string $stock_total = 0;

    public string $pricePesos = '50.00';

    public int|string $block_minutes = 60;

    public string $lateFeePesos = '25.00';

    public ?string $depositPesos = '';

    public bool $is_active = true;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function startCreate(): void
    {
        $this->authorizeAdmin();

        $this->editingId = null;
        $this->name = '';
        $this->stock_total = 0;
        $this->pricePesos = '50.00';
        $this->block_minutes = 60;
        $this->lateFeePesos = '25.00';
        $this->depositPesos = '';
        $this->is_active = true;
    }

    public function startEdit(int $itemId): void
    {
        $this->authorizeAdmin();

        $item = RentalItem::findOrFail($itemId);
        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->stock_total = $item->stock_total;
        $this->pricePesos = $item->price_per_block_centavos !== null ? $this->centavosToPesos($item->price_per_block_centavos) : '50.00';
        $this->block_minutes = $item->block_minutes;
        $this->lateFeePesos = $item->late_fee_per_block_centavos !== null ? $this->centavosToPesos($item->late_fee_per_block_centavos) : '25.00';
        $this->depositPesos = $item->deposit_centavos !== null ? $this->centavosToPesos($item->deposit_centavos) : '';
        $this->is_active = $item->is_active;
    }

    public function pesosToCentavos(string $value): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            return 0;
        }
        $parts = explode('.', $value);
        $dollars = (int) $parts[0];
        $cents = isset($parts[1]) ? (int) $parts[1] : 0;
        // If more than 2 decimal places, truncate
        if (isset($parts[1]) && strlen($parts[1]) > 2) {
            $cents = (int) $parts[1][0].$parts[1][1] ?? 0;
        }

        return $dollars * 100 + $cents;
    }

    public function centavosToPesos(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }

    public function save(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'name' => 'required|string|max:100',
            'stock_total' => 'required|integer|min:0',
            'block_minutes' => 'required|integer|min:15',
            'is_active' => 'boolean',
        ]);

        $priceCents = $this->pesosToCentavos($this->pricePesos);
        $lateFeeCents = $this->pesosToCentavos($this->lateFeePesos);
        $depositCents = trim((string) $this->depositPesos) === '' ? null : $this->pesosToCentavos($this->depositPesos);

        $before = null;
        $isUpdate = $this->editingId !== null;

        if ($isUpdate) {
            $before = RentalItem::findOrFail($this->editingId)->only([
                'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active',
            ]);
        }

        $data = [
            'name' => $this->name,
            'stock_total' => $this->stock_total,
            'price_per_block_centavos' => $priceCents,
            'block_minutes' => $this->block_minutes,
            'late_fee_per_block_centavos' => $lateFeeCents,
            'deposit_centavos' => $depositCents,
            'is_active' => $this->is_active,
        ];

        if ($isUpdate) {
            $item = RentalItem::findOrFail($this->editingId);
            $item->update($data);

            $after = $item->fresh()->only([
                'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active',
            ]);

            $auditLogger->log(auth()->user(), 'rental_item.updated', $item, $before, $after);
        } else {
            $item = RentalItem::create($data);

            $after = $item->only([
                'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active',
            ]);

            $auditLogger->log(auth()->user(), 'rental_item.created', $item, [], $after);
        }

        $this->editingId = null;
        $this->name = '';
        $this->stock_total = 0;
        $this->pricePesos = '50.00';
        $this->block_minutes = 60;
        $this->lateFeePesos = '25.00';
        $this->depositPesos = '';
        $this->is_active = true;

        session()->flash('status', $isUpdate ? 'Rental item updated successfully.' : 'Rental item created successfully.');
    }

    public function toggleActive(int $itemId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $before = RentalItem::findOrFail($itemId)->only([
            'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active',
        ]);

        $item = RentalItem::findOrFail($itemId);
        $item->is_active = ! $item->is_active;
        $item->save();

        $after = $item->fresh()->only([
            'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active',
        ]);

        $auditLogger->log(auth()->user(), 'rental_item.toggled', $item, $before, $after);
    }

    public function render(): View
    {
        return view('livewire.admin.rentals-index', [
            'rentalItems' => RentalItem::query()->orderBy('name')->get(),
        ]);
    }
}
