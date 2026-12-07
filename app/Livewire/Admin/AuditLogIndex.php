<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class AuditLogIndex extends Component
{
    use WithPagination;

    public string $userFilter = '';

    public string $actionFilter = '';

    public string $dateFilter = '';

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function updatedUserFilter(): void
    {
        $this->resetPage();
    }

    public function updatedActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $query = AuditLog::query()->with('user')->latest();

        if ($this->userFilter !== '') {
            $query->where('user_id', (int) $this->userFilter);
        }

        if ($this->actionFilter !== '') {
            $term = trim($this->actionFilter);
            $query->where('action', 'like', "%{$term}%");
        }

        if ($this->dateFilter !== '') {
            $dayStart = CarbonImmutable::parse($this->dateFilter.' 00:00:00', 'Asia/Manila')->utc();
            $dayEnd = $dayStart->addDay();
            $query->whereBetween('created_at', [$dayStart, $dayEnd]);
        }

        $logs = $query->paginate(25);
        $actors = User::query()->orderBy('name')->get(['id', 'name', 'role']);

        return view('livewire.admin.audit-log-index', [
            'logs' => $logs,
            'actors' => $actors,
        ]);
    }
}
