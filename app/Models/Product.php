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
