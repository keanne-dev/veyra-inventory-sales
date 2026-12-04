<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Authorization for suppliers.
 *
 * Everyone in the business can see who supplies them; adding, editing and
 * removing suppliers is manager work and above, matching the catalogue.
 * Another business's supplier never reaches this policy because route model
 * binding runs through the BusinessScope and returns 404 first.
 */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $this->role($user) !== null;
    }

    public function create(User $user): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    private function role(User $user): ?Role
    {
        $business = app(CurrentBusiness::class)->get();

        return $business === null ? null : $user->roleIn($business);
    }
}
