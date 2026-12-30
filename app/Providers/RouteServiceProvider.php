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
                'auth/google/redirect',
                'auth/google/callback',
                'auth/gmail-sender/callback',
                'forgot-password',
                'forgot-password/*',
                'staff/station/camera-frame',
                'staff/station/status',
                'clinic/vitals/latest',
                'patient/appointments/*/queue/progress',
                'patient/appointments/*/queue/live',
                'admin/dashboard/flow'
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

        // Login attempts need a tighter limit than ordinary page views (per IP and per target email).
        RateLimiter::for('clinic-login', function (Request $request) {
            $email = \Illuminate\Support\Str::lower(trim((string) $request->input('email')));

            return array_values(array_filter([
                Limit::perMinute(5)->by('login-ip:'.($request->ip() ?: 'unknown')),
                $email !== '' ? Limit::perMinute(5)->by('login-email:'.$email) : null,
            ]));
        });

        // Password reset limiter: scoped per session+email so shared clinic Wi-Fi users never collide,
        // and returns a friendly inline error instead of a raw 429 crash page.
        RateLimiter::for('clinic-password-reset', function (Request $request) {
            $email = \Illuminate\Support\Str::lower(trim((string) ($request->input('email') ?: $request->session()->get('password_reset_email'))));
            $sessionKey = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?: 'unknown');
            $friendly = fn (Request $req) => redirect()->route('password.request')
                ->withErrors(['email' => 'Too many password reset attempts. Please wait 1 minute and try again.'])
                ->withInput($req->only('email'));

            return [
                Limit::perMinute(10)->by('pw-reset:'.$sessionKey.':'.$email)->response($friendly),
                Limit::perMinute(40)->by('pw-reset-ip:'.($request->ip() ?: 'unknown'))->response($friendly),
            ];
        });
        RateLimiter::for('clinic-google-oauth', function (Request $request) {
            $sessionKey = $request->hasSession() ? $request->session()->getId() : ($request->ip() ?: 'unknown');
            $friendly = fn (Request $req) => redirect()->route('login')
                ->withErrors(['google' => 'Too many Google sign-in attempts. Please wait a moment and try again.']);

            return [
                Limit::perMinute(30)->by('google-oauth-session:'.$sessionKey)->response($friendly),
                Limit::perMinute(120)->by('google-oauth-ip:'.($request->ip() ?: 'unknown'))->response($friendly),
            ];
        });
        RateLimiter::for('clinic-camera-stream', function (Request $request) {
            return Limit::perMinute(1200)->by('cam-stream:'.($request->user()?->id ?: $request->ip()));
        });
        RateLimiter::for('clinic-station-status', function (Request $request) {
            return Limit::perMinute(180)->by('station-status:'.($request->user()?->id ?: $request->ip()));
        });
        RateLimiter::for('api', function (Request $request) {
            if ($request->is(
                'api/clinic/station/preview-frame',
                'api/clinic/station/heartbeat',
                'api/clinic/station/status',
                'api/clinic/check-in'
            )) {
                return Limit::none();
            }

            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
