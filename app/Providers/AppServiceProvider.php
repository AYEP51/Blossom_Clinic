<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\User::updating(function ($user) {
            if ($user->isDirty('email')) { $user->email_verified_at = null; $user->email_second_factor = false; }
        });
    }
}
