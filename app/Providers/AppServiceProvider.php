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
        $this->app->bind(
            \App\Services\Products\EntitlementProvider::class,
            \App\Services\Products\DatabaseEntitlementProvider::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('remote_admin.enabled') && \Illuminate\Support\Facades\Schema::hasTable('remote_admin_settings')) {
            app(\App\Services\Administration\Settings::class)->applyMail();
        }
    }
}
