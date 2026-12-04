<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Support\CurrentBusiness;
use App\Support\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A catalogue item.
 *
 * Quantities are deliberately absent: stock lives in the stock ledger, so a
 * product's on-hand count can always be derived and can never drift from its
 * movement history.
 */
class Product extends Model
{
    use BelongsToBusiness, HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'barcode',
        'description',
        'price_minor',
        'cost_minor',
        'reorder_level',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'cost_minor' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Every quantity change for this product, oldest first.
     *
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * On-hand quantity, derived from the ledger — never stored.
     *
     * When a query used `withStock()`, the aggregate is already loaded as the
     * `on_hand` attribute and no extra query runs. Otherwise this asks the
     * ledger directly.
     */
    public function onHand(): int
    {
        $loaded = $this->getAttribute('on_hand');

        return (int) ($loaded ?? $this->stockMovements()->sum('quantity'));
    }

    /**
     * Low stock means "at or below the reorder level", but only when a reorder
     * level was actually set. Otherwise every product with a level of 0 would
     * be perpetually low.
     */
    public function isLowStock(): bool
    {
        return $this->reorder_level > 0 && $this->onHand() <= $this->reorder_level;
    }

    /**
     * Eager-load on-hand quantity as a single correlated aggregate instead of
     * one query per row.
     */
    public function scopeWithStock(Builder $query): Builder
    {
        return $query->addSelect([
            'on_hand' => StockMovement::query()
                ->selectRaw('coalesce(sum(stock_movements.quantity), 0)')
                ->whereColumn('stock_movements.product_id', 'products.id'),
        ]);
    }

    /**
     * Products at or below their reorder level.
     *
     * The correlated subquery is written out rather than reusing withStock()
     * because HAVING on an alias is not portable across MySQL and SQLite.
     * Tenant safety comes from the outer query's scope, and the subquery is
     * tied to the same business as the product it counts.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query
            ->where('products.reorder_level', '>', 0)
            ->whereRaw(
                '(select coalesce(sum(stock_movements.quantity), 0)
                    from stock_movements
                   where stock_movements.product_id = products.id
                     and stock_movements.business_id = products.business_id) <= products.reorder_level'
            );
    }

    /**
     * Case-insensitive-ish search over the fields a human would type.
     * Kept as a scope so the controller stays free of query details.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $like = '%'.$term.'%';

            $query->where('products.name', 'like', $like)
                ->orWhere('products.sku', 'like', $like)
                ->orWhere('products.barcode', 'like', $like);
        });
    }

    /**
     * Selling price for display, in the current business's currency.
     */
    public function priceLabel(): string
    {
        return Money::format($this->price_minor, $this->currency());
    }

    public function costLabel(): string
    {
        return Money::format($this->cost_minor, $this->currency());
    }

    /**
     * Margin per unit, in minor units. Negative margin is possible and is
     * worth showing rather than hiding.
     */
    public function marginMinor(): int
    {
        return $this->price_minor - $this->cost_minor;
    }

    private function currency(): string
    {
        return $this->business?->currency
            ?? app(CurrentBusiness::class)->get()?->currency
            ?? 'PHP';
    }
}
