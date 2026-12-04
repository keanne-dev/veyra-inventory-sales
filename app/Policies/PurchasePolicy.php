<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Purchase;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Authorization for purchases.
 *
 * Everyone can see what was received; creating or voiding a purchase changes
 * stock, spend and product costs, so it is manager work and above. Another
 * business's purchase never reaches this policy because route model binding
 * runs through the BusinessScope and returns 404 first.
 */
class PurchasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function view(User $user, Purchase $purchase): bool
    {
        return $this->role($user) !== null;
    }

    public function create(User $user): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    public function void(User $user, Purchase $purchase): bool
    {
        return $this->role($user)?->canManageCatalogue() ?? false;
    }

    private function role(User $user): ?Role
    {
        $business = app(CurrentBusiness::class)->get();

        return $business === null ? null : $user->roleIn($business);
    }
}
