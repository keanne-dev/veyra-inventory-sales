<?php

namespace App\Providers;

use App\Support\CurrentBusiness;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /*
         * One instance per request, resolved by the SetCurrentBusiness
         * middleware and read by the tenant global scope. A singleton is the
         * whole point: if each caller got its own copy, the scope could read a
         * different business than the controller just set.
         */
        $this->app->singleton(CurrentBusiness::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
