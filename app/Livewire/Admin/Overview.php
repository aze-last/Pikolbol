<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Closure;
use App\Models\Court;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Overview extends Component
{
    public int $courtsCount = 0;

    public int $rulesCount = 0;

    public int $closuresCount = 0;

    public int $rentalsCount = 0;

    public int $staffCount = 0;

    public function render(): View
    {
        return view('livewire.admin.overview', [
            'courtsCount' => Court::query()->count(),
            'rulesCount' => PriceRule::query()->count(),
            'closuresCount' => Closure::query()->count(),
            'rentalsCount' => RentalItem::query()->count(),
            'staffCount' => User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->count(),
        ]);
    }
}
