<?php

namespace App\Support;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The business the current request is acting on.
 *
 * Registered as a singleton, so there is a single, unambiguous answer to
 * "whose data is this?" for the whole request. Global tenant scopes read it.
 *
 * Resolution is **lazy and idempotent**. That matters because route model
 * binding (SubstituteBindings middleware) runs inside Laravel's `web` group,
 * before any middleware appended to that group. If resolution only happened in
 * middleware, a `DELETE /products/5` would bind the product with no tenant
 * context — and the fail-closed scope would turn a valid product into a 404.
 * Resolving on first read avoids depending on middleware order entirely.
 */
final class CurrentBusiness
{
    private ?Business $business = null;

    /** Whether a resolution has happened, even if the answer was "none". */
    private bool $resolved = false;

    public function set(?Business $business): void
    {
        $this->business = $business;
        $this->resolved = true;
    }

    public function get(): ?Business
    {
        $this->ensureResolved();

        return $this->business;
    }

    public function id(): ?int
    {
        $this->ensureResolved();

        return $this->business?->getKey();
    }

    public function has(): bool
    {
        return $this->get() !== null;
    }

    /**
     * For code paths that cannot work without a tenant (writing a product,
     * for example). Failing loudly beats writing rows with a null business.
     */
    public function getOrFail(): Business
    {
        return $this->get() ?? throw new \LogicException(
            'No current business. Resolve one with SetCurrentBusiness before using tenant-scoped data.'
        );
    }

    public function clear(): void
    {
        $this->set(null);
    }

    /**
     * Decide which business this request belongs to.
     *
     * Order:
     *   1. `business_id` in the session — validated against real memberships,
     *      so a tampered session cannot reach another tenant.
     *   2. The user's first membership, alphabetically.
     *   3. None — the user has not created or joined a business yet.
     *
     * The result is remembered in the singleton and written back to the
     * session so step 1 takes over on the next request.
     */
    public function resolveFromRequest(Request $request): ?Business
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $this->set(null);

            return null;
        }

        $memberships = $user->businesses();
        $selectedId = $request->hasSession() ? $request->session()->get('business_id') : null;

        if ($selectedId !== null) {
            $selected = (clone $memberships)->whereKey($selectedId)->first();

            if ($selected !== null) {
                $this->set($selected);

                return $selected;
            }

            // Stale or forged value: drop it rather than trusting it.
            $request->session()->forget('business_id');
        }

        $business = (clone $memberships)->orderBy('businesses.name')->first();

        if ($business !== null && $request->hasSession()) {
            $request->session()->put('business_id', $business->getKey());
        }

        $this->set($business);

        return $business;
    }

    /**
     * Resolve once, from the current request, if nobody has set a business yet.
     *
     * Console commands have a request object but no user or session, so this
     * resolves to null there — commands must use `forBusiness()` or
     * `withoutTenancy()`, which is intentional.
     */
    private function ensureResolved(): void
    {
        if ($this->resolved) {
            return;
        }

        $request = app()->bound('request') ? app('request') : null;

        if ($request instanceof Request) {
            $this->resolveFromRequest($request);

            return;
        }

        $this->set(null);
    }
}
