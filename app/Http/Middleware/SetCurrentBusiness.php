<?php

namespace App\Http\Middleware;

use App\Support\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the tenant for the request before any controller runs.
 *
 * The resolution itself lives in CurrentBusiness, because the tenant scope can
 * also trigger it lazily during route model binding (which happens before
 * middleware appended to the web group). This middleware exists to make the
 * resolution deterministic and to keep the session fallback in one place.
 */
final class SetCurrentBusiness
{
    public function __construct(private readonly CurrentBusiness $currentBusiness) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->currentBusiness->resolveFromRequest($request);

        return $next($request);
    }
}
