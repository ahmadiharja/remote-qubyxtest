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
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $account = hash('sha256', mb_strtolower(trim((string) $request->input('email'))));
            return [Limit::perMinute(30)->by('ip:'.$request->ip()), Limit::perMinute(5)->by($account.'|'.$request->ip())];
        });
        RateLimiter::for('recovery', fn (Request $request) => [
            Limit::perMinute(6)->by('recovery-ip:'.$request->ip()),
            Limit::perHour(6)->by('recovery-account:'.hash('sha256', mb_strtolower(trim((string) $request->input('email'))))),
        ]);
        RateLimiter::for('build', fn (Request $request) => Limit::perMinute(1)->by((string) $request->session()->get('id')));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/mobile.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
