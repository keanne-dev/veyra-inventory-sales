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
         * `scoped`, not `singleton`: one instance per request, but flushed
         * between requests by long-lived workers (Octane). A plain singleton
         * would let one tenant leak into the next request in that setup.
         */
        $this->app->scoped(CurrentBusiness::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
