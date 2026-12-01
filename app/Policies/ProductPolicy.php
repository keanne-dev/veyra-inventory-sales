<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Product;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Authorization for the catalogue.
 *
 * Two questions are answered for every action:
 *   1. Is the user a member of the current business at all?
 *   2. Does their role allow this kind of change?
 *
 * A third check — "does this product belong to my business?" — is implicit:
 * route model binding goes through the BusinessScope, so another business's
 * product resolves to a 404 before a policy is ever consulted.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function view(User $user, Product $product): bool
    {
        return $this->role($user) !== null;
    }

    /**
     * Staff record sales; reshaping the catalogue is manager work and above.
     */
    public function create(User $user): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function update(User $user, Product $product): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    private function role(User $user): ?Role
    {
        $business = app(CurrentBusiness::class)->get();

        return $business === null ? null : $user->roleIn($business);
    }
}
