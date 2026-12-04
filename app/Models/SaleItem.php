<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line on a sale, holding a snapshot of the product at checkout.
 *
 * The snapshot is the whole point: a receipt must keep showing the name, SKU,
 * price and cost that were true when the customer paid.
 */
class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'product_name',
        'sku',
        'quantity',
        'unit_price_minor',
        'unit_cost_minor',
        'line_total_minor',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_minor' => 'integer',
            'unit_cost_minor' => 'integer',
            'line_total_minor' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Gross margin for this line, in minor units.
     *
     * Kept as a method instead of a column: it is derived from two snapshots, so
     * storing it would add a third value that could drift.
     */
    public function marginMinor(): int
    {
        return ($this->unit_price_minor - $this->unit_cost_minor) * $this->quantity;
    }
}
