<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Models\Scopes\BusinessScope;
use App\Support\CurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Attach to every model that holds tenant data (products, sales, stock
 * movements…). Gives the model:
 *
 *   - a global scope that only returns the current business's rows
 *   - automatic `business_id` on create, taken from the current context
 *   - a `business()` relation
 *   - explicit escape hatches for the few legitimate cross-tenant reads
 *     (seeders, admin commands, reporting jobs)
 *
 * Usage:
 *
 *   class Product extends Model
 *   {
 *       use BelongsToBusiness;
 *   }
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope(new BusinessScope);

        /*
         * Fill business_id from the request context so callers can write
         * `Product::create([...])` without passing the tenant by hand — and
         * fail loudly if there is no context at all, instead of inserting a
         * row that no business owns and no scope will ever return.
         */
        static::creating(function (Model $model): void {
            if ($model->getAttribute('business_id') === null) {
                $model->setAttribute('business_id', app(CurrentBusiness::class)->id());
            }

            if ($model->getAttribute('business_id') === null) {
                throw new LogicException(sprintf(
                    'Cannot create [%s] without a business. Set business_id or resolve a %s first.',
                    $model::class,
                    CurrentBusiness::class,
                ));
            }
        });
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Deliberately query a specific business, ignoring the request context.
     * For seeders, migrations, console commands and tests — not controllers.
     */
    public function scopeForBusiness(Builder $query, Business|int $business): Builder
    {
        return $query
            ->withoutGlobalScope(BusinessScope::class)
            ->where(
                $this->getTable().'.business_id',
                $business instanceof Business ? $business->getKey() : $business,
            );
    }

    /**
     * Drop tenant scoping entirely. Use sparingly: this is the only way to
     * see every business's rows in one query.
     */
    public static function withoutTenancy(): Builder
    {
        return static::query()->withoutGlobalScope(BusinessScope::class);
    }
}
