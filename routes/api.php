<?php

use App\Http\Controllers\Api\V1\CustomerAvailabilityController;
use App\Http\Controllers\Api\V1\CustomerBookingController;
use App\Http\Controllers\Api\V1\CustomerHoldController;
use App\Http\Controllers\Api\V1\CustomerVenueController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('throttle:public-read')->group(function (): void {
        Route::get('/venue', CustomerVenueController::class)->name('venue');
        Route::get('/availability', CustomerAvailabilityController::class)->name('availability');
        Route::get('/bookings/{token}', [CustomerBookingController::class, 'show'])->name('bookings.show');
    });

    Route::post('/holds', CustomerHoldController::class)
        ->middleware('throttle:public-hold')
        ->name('holds.store');

    Route::post('/bookings/{token}/payment', [CustomerBookingController::class, 'submitPayment'])
        ->middleware('throttle:public-payment')
        ->name('bookings.payment');

    Route::post('/bookings/{token}/cancel', [CustomerBookingController::class, 'cancel'])
        ->middleware('throttle:public-cancel')
        ->name('bookings.cancel');
});
