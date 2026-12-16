<?php

use App\Http\Controllers\Customer\BookingIcsController;
use App\Http\Controllers\Customer\VenuePaymentQrController;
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
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Customer\Book;
use App\Livewire\Customer\BookingPass;
use App\Livewire\Customer\FindBooking;
use App\Livewire\Customer\OpenPlayBoard;
use App\Livewire\Customer\PayBooking;
use App\Livewire\Customer\Profile;
use App\Livewire\Customer\VenueInfo;
use App\Livewire\FrontDesk\Calendar;
use App\Livewire\FrontDesk\CustomersIndex;
use App\Livewire\FrontDesk\OpenPlayIndex;
use App\Livewire\FrontDesk\PaymentsQueue;
use App\Livewire\FrontDesk\RentalsBoard;
use App\Livewire\FrontDesk\Today;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function (): Response {
    $landingPath = public_path('landing.html');

    abort_unless(is_file($landingPath), 404);

    $html = (string) file_get_contents($landingPath);
    $announcement = null;

    try {
        if (Schema::hasTable('site_settings')) {
            $branding = app(SiteSettingService::class)->all();
            $announcement = trim((string) ($branding['announcement_banner'] ?? ''));
        }
    } catch (Throwable) {
        $announcement = null;
    }

    if ($announcement !== null) {
        $replacement = $announcement !== ''
            ? '<div id="landing-announcement" class="bg-court text-on-court text-center py-2 px-page-margin"><p id="landing-announcement-text" class="font-label text-label-sm">'.e($announcement).'</p></div>'
            : '';
        $html = (string) preg_replace(
            '/<!-- ANNOUNCEMENT_BAR_START -->.*?<!-- ANNOUNCEMENT_BAR_END -->/s',
            $replacement,
            $html
        );
    }

    return response($html, 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->name('home');
Route::get('/book', Book::class)->name('customer.book');
Route::get('/open-play', OpenPlayBoard::class)->name('customer.open-play');
Route::get('/find-booking', FindBooking::class)->name('customer.find');
Route::get('/venue', VenueInfo::class)->name('customer.venue');
Route::get('/venue/payment-qr', VenuePaymentQrController::class)->name('customer.payment-qr');
Route::get('/profile', Profile::class)->middleware('auth')->name('customer.profile');
Route::get('/bookings/{token}/pay', PayBooking::class)->name('customer.pay');
Route::get('/bookings/{token}/calendar.ics', BookingIcsController::class)->name('customer.ics');
Route::get('/bookings/{token}', BookingPass::class)->name('customer.pass');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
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
Route::get('/front-desk/open-play', OpenPlayIndex::class)->middleware(['auth', 'role:staff,admin'])->name('front-desk.open-play');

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
