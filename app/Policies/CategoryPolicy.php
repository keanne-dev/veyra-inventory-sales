<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Categories follow the same rules as products: any member can see them,
 * manager and owner can change them. Kept as its own policy (rather than
 * sharing) because the two can diverge later.
 */
class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function create(User $user): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function update(User $user, Category $category): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    private function role(User $user): ?Role
    {
        $business = app(CurrentBusiness::class)->get();

        return $business === null ? null : $user->roleIn($business);
    }
}
