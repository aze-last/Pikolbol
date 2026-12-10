<?php

namespace App\Livewire\Admin;

use App\Models\Court;
use App\Services\AuditLogger;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class CourtsIndex extends Component
{
    // use WithPagination;  // Removed

    public ?int $editingId = null;

    public string $name = '';

    public string $type = 'indoor';

    public ?string $surface = '';

    public ?string $notes = '';

    public int $sort_order = 1;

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
        $this->type = 'indoor';
        $this->surface = '';
        $this->notes = '';
        $this->sort_order = (int) Court::query()->max('sort_order') + 1;
        $this->is_active = true;
    }

    public function startEdit(int $courtId): void
    {
        $this->authorizeAdmin();

        $court = Court::findOrFail($courtId);
        $this->editingId = $court->id;
        $this->name = $court->name;
        $this->type = $court->type->value;
        $this->surface = $court->surface;
        $this->notes = $court->notes;
        $this->sort_order = $court->sort_order;
        $this->is_active = $court->is_active;
    }

    public function save(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $isUpdate = $this->editingId !== null;

        $this->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:indoor,outdoor',
            'surface' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $data = [
            'name' => $this->name,
            'type' => $this->type,
            'surface' => $this->surface,
            'notes' => $this->notes,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];

        if ($isUpdate) {
            $court = Court::findOrFail($this->editingId);
            $before = $court->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

            $court->update($data);

            $after = $court->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

            $auditLogger->log(auth()->user(), 'court.updated', $court, $before, $after);
        } else {
            $court = Court::create($data);

            $auditLogger->log(auth()->user(), 'court.created', $court, [], $court->only(['name', 'type', 'surface', 'notes', 'sort_order']));
        }

        $this->editingId = null;
        $this->name = '';
        $this->type = 'indoor';
        $this->surface = '';
        $this->notes = '';
        $this->sort_order = (int) Court::query()->max('sort_order') + 1;
        $this->is_active = true;

        session()->flash('status', $isUpdate ? 'Court updated successfully.' : 'Court created successfully.');
    }

    public function toggleActive(int $courtId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $court = Court::findOrFail($courtId);
        $before = $court->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $court->is_active = ! $court->is_active;
        $court->save();

        $after = $court->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $auditLogger->log(auth()->user(), 'court.toggled', $court, $before, $after);
    }

    public function moveUp(int $courtId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $courts = Court::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $courts->search(function ($court) use ($courtId) {
            return $court->id == $courtId;
        });

        if ($index === false || $index <= 0) {
            return;
        }

        $court = $courts[$index];
        $prevCourt = $courts[$index - 1];

        $before1 = $prevCourt->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);
        $before2 = $court->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $swapSortOrder = $prevCourt->sort_order;
        $prevCourt->sort_order = $court->sort_order;
        $prevCourt->save();

        $court->sort_order = $swapSortOrder;
        $court->save();

        $after1 = $prevCourt->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);
        $after2 = $court->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $auditLogger->log(auth()->user(), 'court.reordered', $court, array_merge([$prevCourt->id => $before1], [$court->id => $before2]), array_merge([$prevCourt->id => $after1], [$court->id => $after2]));
    }

    public function moveDown(int $courtId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $courts = Court::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $courts->search(function ($court) use ($courtId) {
            return $court->id == $courtId;
        });

        if ($index === false || $index >= $courts->count() - 1) {
            return;
        }

        $court = $courts[$index];
        $nextCourt = $courts[$index + 1];

        $before1 = $nextCourt->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);
        $before2 = $court->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $swapSortOrder = $nextCourt->sort_order;
        $nextCourt->sort_order = $court->sort_order;
        $nextCourt->save();

        $court->sort_order = $swapSortOrder;
        $court->save();

        $after1 = $nextCourt->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);
        $after2 = $court->fresh()->only(['name', 'type', 'surface', 'notes', 'is_active', 'sort_order']);

        $auditLogger->log(auth()->user(), 'court.reordered', $court, array_merge([$nextCourt->id => $before1], [$court->id => $before2]), array_merge([$nextCourt->id => $after1], [$court->id => $after2]));
    }

    public function render(): View
    {
        return view('livewire.admin.courts-index', [
            'courts' => Court::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
