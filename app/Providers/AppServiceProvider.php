<?php

namespace App\Providers;

use App\Contracts\Notifier;
use App\Contracts\PaymentGateway;
use App\Models\BookingRental;
use App\Models\OpenPlaySession;
use App\Models\PageSection;
use App\Models\User;
use App\Policies\AdminAccessPolicy;
use App\Policies\OpenPlayPolicy;
use App\Policies\PageSectionPolicy;
use App\Policies\RentalPolicy;
use App\Policies\UserProfilePolicy;
use App\Services\EmailNotifier;
use App\Services\ManualPaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, ManualPaymentGateway::class);
        $this->app->bind(Notifier::class, EmailNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('admin-access', [AdminAccessPolicy::class, 'access']);
        Gate::policy(BookingRental::class, RentalPolicy::class);
        Gate::policy(OpenPlaySession::class, OpenPlayPolicy::class);
        Gate::policy(User::class, UserProfilePolicy::class);
        Gate::policy(PageSection::class, PageSectionPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip().'|'.strtolower((string) $request->input('identifier', '')));
        });

        RateLimiter::for('public-read', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('public-hold', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('public-payment', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('public-cancel', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });
    }
}
