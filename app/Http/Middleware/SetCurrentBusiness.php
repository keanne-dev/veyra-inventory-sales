<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\User;
use App\Support\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides which business the request is acting on, once, before any controller
 * or view runs.
 *
 * Resolution order:
 *   1. `business_id` in the session — the business the user last switched to.
 *      Validated against their memberships, so a tampered session can't reach
 *      someone else's data.
 *   2. Their first membership, alphabetically. Predictable, and keeps the app
 *      usable for the common one-business case.
 *   3. Nothing — the user is not in any business yet (registration).
 *
 * Whenever resolution happens, it is written back to the session so step 1
 * takes over on the next request. Step 3 is not an error here: the dashboard
 * shows a "create your business" state instead of pretending there is data.
 */
final class SetCurrentBusiness
{
    public function __construct(private readonly CurrentBusiness $currentBusiness) {}

    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->user() instanceof User
            ? $this->resolve($request, $request->user())
            : null;

        $this->currentBusiness->set($business);

        return $next($request);
    }

    private function resolve(Request $request, User $user): ?Business
    {
        $memberships = $user->businesses();

        $selectedId = $request->session()->get('business_id');

        if ($selectedId !== null) {
            $selected = (clone $memberships)->whereKey($selectedId)->first();

            if ($selected !== null) {
                return $selected;
            }

            // Stale or forged value: drop it rather than trusting it.
            $request->session()->forget('business_id');
        }

        $business = (clone $memberships)->orderBy('businesses.name')->first();

        if ($business !== null) {
            $request->session()->put('business_id', $business->getKey());
        }

        return $business;
    }
}
