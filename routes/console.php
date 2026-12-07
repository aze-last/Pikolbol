<?php

use App\Jobs\ExpirePendingHoldsJob;
use App\Jobs\MarkLateRentalsJob;
use App\Jobs\ReleaseNoShowsJob;
use App\Jobs\SendBookingNotificationsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ExpirePendingHoldsJob)->everyMinute();
Schedule::job(new ReleaseNoShowsJob)->everyMinute();
Schedule::job(new MarkLateRentalsJob)->everyFiveMinutes();
Schedule::job(new SendBookingNotificationsJob)->everyFiveMinutes();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
