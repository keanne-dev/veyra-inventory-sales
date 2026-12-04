<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A business that supplies products.
 *
 * Suppliers are intentionally simple for now: contact details and an active
 * flag. Purchase orders will reference this table later, which is why deleting
 * one is a soft delete rather than a hard delete.
 */
class Supplier extends Model
{
    use BelongsToBusiness, HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'contact_name',
        'email',
        'phone',
        'address',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Search the fields someone would actually type at the supplier list.
     *
     * Kept as a scope so the controller stays free of query details and the
     * same search can be reused by a picker later.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $like = '%'.$term.'%';

            $query->where('suppliers.name', 'like', $like)
                ->orWhere('suppliers.contact_name', 'like', $like)
                ->orWhere('suppliers.email', 'like', $like)
                ->orWhere('suppliers.phone', 'like', $like);
        });
    }

    /**
     * A one-line summary of how to reach this supplier, used on receipts.
     * Returns null when nothing is known, so callers can omit the line.
     */
    public function contactSummary(): ?string
    {
        $parts = array_filter([
            $this->contact_name,
            $this->email,
            $this->phone,
        ], fn (?string $value) => filled($value));

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
