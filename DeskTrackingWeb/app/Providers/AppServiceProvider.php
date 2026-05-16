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
        // Log slow queries in debug mode
        if (config('app.debug')) {
            \Illuminate\Support\Facades\DB::listen(function ($query) {
                if ($query->time > 1000) { // Log queries taking more than 1 second
                    \Log::warning('Slow Query (' . $query->time . 'ms): ' . $query->sql, $query->bindings);
                }
            });
        }
    }
}
