<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Sale;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Authorization for sales.
 *
 * Staff exist to sell, so anyone in the business may record a sale. Undoing one
 * changes stock and reported revenue, so that is manager work and above.
 */
class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function view(User $user, Sale $sale): bool
    {
        return $this->role($user) !== null;
    }

    public function create(User $user): bool
    {
        return $this->role($user) !== null;
    }

    public function void(User $user, Sale $sale): bool
    {
        return $this->role($user)?->isAtLeast(Role::Manager) ?? false;
    }

    private function role(User $user): ?Role
    {
        $business = app(CurrentBusiness::class)->get();

        return $business === null ? null : $user->roleIn($business);
    }
}
