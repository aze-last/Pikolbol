<?php

use App\Http\Controllers\PaymentProofController;
use App\Livewire\Admin\AuditLogIndex;
use App\Livewire\Admin\CourtsIndex;
use App\Livewire\Admin\HoursIndex;
use App\Livewire\Admin\Overview;
use App\Livewire\Admin\PricingIndex;
use App\Livewire\Admin\RentalsIndex;
use App\Livewire\Admin\ReportsIndex;
use App\Livewire\Admin\SettingsIndex;
use App\Livewire\Admin\SiteBrandingIndex;
use App\Livewire\Admin\StaffIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\FrontDesk\Calendar;
use App\Livewire\FrontDesk\CustomersIndex;
use App\Livewire\FrontDesk\PaymentsQueue;
use App\Livewire\FrontDesk\RentalsBoard;
use App\Livewire\FrontDesk\Today;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::post('/logout', function (Request $request): RedirectResponse {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::get('/payments/{payment}/proof', PaymentProofController::class)
    ->middleware('auth')
    ->name('payments.proof');

Route::get('/front-desk', Today::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk');

Route::get('/front-desk/calendar', Calendar::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk.calendar');

Route::get('/front-desk/payments', PaymentsQueue::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk.payments');

Route::get('/front-desk/rentals', RentalsBoard::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk.rentals');

Route::get('/front-desk/customers', CustomersIndex::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk.customers');

Route::middleware(['auth', 'role:admin', 'can:admin-access'])->group(function (): void {
    Route::get('/admin/staff', StaffIndex::class)->name('admin.staff');
    Route::get('/admin/reports', ReportsIndex::class)->name('admin.reports');
    Route::get('/admin/audit-log', AuditLogIndex::class)->name('admin.audit-log');
    Route::get('/admin/branding', SiteBrandingIndex::class)->name('admin.branding');
    Route::get('/admin/courts', CourtsIndex::class)->name('admin.courts');
    Route::get('/admin/hours', HoursIndex::class)->name('admin.hours');
    Route::get('/admin/pricing', PricingIndex::class)->name('admin.pricing');
    Route::get('/admin/rentals', RentalsIndex::class)->name('admin.rentals');
    Route::get('/admin/settings', SettingsIndex::class)->name('admin.settings');
    Route::get('/admin', Overview::class)->name('admin.dashboard');
});
