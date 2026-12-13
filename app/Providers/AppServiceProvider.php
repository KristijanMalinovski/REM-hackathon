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
        \Illuminate\Support\Facades\View::composer('site.*', fn ($view) => $view->with('settings', \App\Models\Setting::map()));
        // Built from APP_URL, never the request's Host header, which a stranger could forge to steal the token.
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.url'), '/')."/portal/reset-password/{$token}?".http_build_query(['email' => $user->email]));
    }
}
