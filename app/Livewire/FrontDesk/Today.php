<?php

namespace App\Livewire\FrontDesk;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Today extends Component
{
    public function render(): View
    {
        return view('livewire.front-desk.today');
    }
}
