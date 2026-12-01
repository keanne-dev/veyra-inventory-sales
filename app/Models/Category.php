<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A grouping for products, owned by one business.
 *
 * Tenant safety comes from the BelongsToBusiness trait: every query is scoped
 * to the current business, and business_id is filled in automatically on
 * create.
 */
class Category extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * The products in this category. Deleting a category nulls their
     * category_id rather than deleting the products (see the migration).
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
