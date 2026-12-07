<?php

use App\Jobs\ExpirePendingHoldsJob;
use App\Jobs\ReleaseNoShowsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ExpirePendingHoldsJob)->everyMinute();
Schedule::job(new ReleaseNoShowsJob)->everyMinute();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
