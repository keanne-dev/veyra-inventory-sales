<?php

use App\Http\Middleware\EnsureCurrentBusiness;
use App\Http\Middleware\SetCurrentBusiness;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Resolve the tenant once per web request. Appended (not prepended) so
         * it runs after StartSession — the session guard gives us the user, and
         * our resolution is remembered in the session for the next request.
         */
        $middleware->web(append: [
            SetCurrentBusiness::class,
        ]);

        // Route alias for screens that need a business to exist.
        $middleware->alias([
            'business' => EnsureCurrentBusiness::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
