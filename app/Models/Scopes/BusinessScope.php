<?php

namespace App\Models\Scopes;

use App\Support\CurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts every query on a tenant table to the current business.
 *
 * This is the backstop for multi-tenancy: even if a controller forgets to add
 * `where('business_id', ...)`, the query cannot return another tenant's rows.
 * Application code should never rely on remembering.
 *
 * The scope fails *closed*. With no current business it matches nothing,
 * rather than matching everything — a forgotten context produces an empty
 * page, not a data breach.
 */
final class BusinessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $businessId = app(CurrentBusiness::class)->id();

        if ($businessId === null) {
            // `1 = 0` is portable across MySQL, Postgres and SQLite, unlike
            // vendor-specific tricks, and still lets the query be prepared.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where(
            $model->getTable().'.business_id',
            $businessId,
        );
    }
}
