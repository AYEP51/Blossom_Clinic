<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/patient/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // Limit bursts per account, plus sustained traffic across all web pages.
        // Payment and OAuth callbacks come from external services, not browsers.
        RateLimiter::for('clinic-browser', function (Request $request) {
            if ($request->is(
                'payment-gateway/billplz/callback',
                'auth/google/callback',
                'auth/gmail-sender/callback'
            )) {
                return Limit::none();
            }

            $user = $request->user();
            $identity = $user
                ? 'user:'.$user->getAuthIdentifier()
                : 'ip:'.($request->ip() ?: 'unknown');

            return [
                Limit::perSecond(5)->by('burst:'.$identity),
                Limit::perMinute($user ? 60 : 120)->by('minute:'.$identity),
            ];
        });

        // Login attempts need a tighter limit than ordinary page views.
        RateLimiter::for('clinic-login', function (Request $request) {
            return Limit::perMinute(5)->by('login-ip:'.($request->ip() ?: 'unknown'));
        });
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
