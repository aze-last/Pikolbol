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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): Response {
    return response()->view('landing', [], 200, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->name('home');
Route::get('/book', Book::class)->name('customer.book');
Route::get('/open-play', OpenPlayBoard::class)->name('customer.open-play');
Route::get('/find-booking', FindBooking::class)->name('customer.find');
Route::get('/venue', VenueInfo::class)->name('customer.venue');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::get('/sitemap.xml', function (): Response {
    $urls = [
        route('home'),
        route('customer.book'),
        route('customer.open-play'),
        route('customer.venue'),
        route('customer.find'),
        route('legal.privacy'),
        route('legal.terms'),
    ];

    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($urls as $url) {
        $xml .= '  <url><loc>'.e($url)."</loc></url>\n";
    }
    $xml .= "</urlset>\n";

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');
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
