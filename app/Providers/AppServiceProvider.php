<?php

namespace App\Providers;

use App\View\Composers\PortalComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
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
        Paginator::useBootstrapFive();

        // The master layout serves both portals; this tells it which actor, theme route and menu to use.
        View::composer('layouts.master', PortalComposer::class);

        RateLimiter::for('applicant-login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('applicant-register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        RateLimiter::for('applicant-2fa', fn (Request $request) => Limit::perMinute(5)
            ->by(($request->user('applicant')?->id ?? 'guest') . '|' . $request->ip()));

        RateLimiter::for('applicant-password', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip()));
    }
}
