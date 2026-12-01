<?php

namespace App\Support;

use App\Models\Business;

/**
 * The business the current request is acting on.
 *
 * Registered as a singleton, and set once per request by the
 * SetCurrentBusiness middleware. Global tenant scopes read it, so there is a
 * single, unambiguous answer to "whose data is this?" for the whole request.
 *
 * Keeping this in one place means the resolution rule (session → first
 * membership) lives in the middleware, not scattered through models.
 */
final class CurrentBusiness
{
    private ?Business $business = null;

    public function set(?Business $business): void
    {
        $this->business = $business;
    }

    public function get(): ?Business
    {
        return $this->business;
    }

    public function id(): ?int
    {
        return $this->business?->getKey();
    }

    public function has(): bool
    {
        return $this->business !== null;
    }

    /**
     * For code paths that cannot work without a tenant (writing a product,
     * for example). Failing loudly beats writing rows with a null business.
     */
    public function getOrFail(): Business
    {
        return $this->business ?? throw new \LogicException(
            'No current business. Resolve one with SetCurrentBusiness before using tenant-scoped data.'
        );
    }

    public function clear(): void
    {
        $this->business = null;
    }
}
