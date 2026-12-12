<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        if (! $this->app->runningInConsole()) {
            $request = request();
            $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto'));
            $cfVisitor = strtolower((string) $request->header('CF-Visitor'));

            if ($request->isSecure() || $forwardedProto === 'https' || str_contains($cfVisitor, '"https"')) {
                URL::forceScheme('https');
            }
        }
    }
}
