<?php

namespace App\Jobs;

use App\Services\RentalService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MarkLateRentalsJob implements ShouldQueue
{
    use Queueable;

    public function handle(RentalService $rentals): void
    {
        $rentals->markOverdueRentalsAsLate();
    }
}
