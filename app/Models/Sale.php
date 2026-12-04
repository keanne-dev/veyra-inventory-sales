<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A sale: money in, with its stock already deducted through the ledger.
 *
 * Totals are stored rather than recalculated from items on every read. That is
 * deliberate here (unlike stock): the price shown on a receipt is the price
 * charged at the time, even after a product is repriced. Voiding is a state
 * change with a reversing ledger entry, never a deletion.
 */
class Sale extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'user_id',
        'sold_at',
        'subtotal_minor',
        'discount_minor',
        'total_minor',
        'note',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'voided_at' => 'datetime',
            'subtotal_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
        ];
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Human-readable reference derived from the primary key.
     *
     * No extra column, no sequence to keep in sync, and no chance of two
     * businesses colliding: ids are unique across the database.
     */
    public function reference(): string
    {
        return 'S-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Timestamps are stored in UTC; a shop reads them in its own timezone.
     * Falls back to the app timezone before a business is attached.
     */
    public function soldAtLocal(): CarbonInterface
    {
        return $this->sold_at->copy()->timezone($this->business?->timezone ?? config('app.timezone'));
    }

    public function voidedAtLocal(): ?CarbonInterface
    {
        return $this->voided_at?->copy()->timezone($this->business?->timezone ?? config('app.timezone'));
    }

    public function totalLabel(): string
    {
        return Money::format($this->total_minor, $this->business?->currency ?? 'PHP');
    }

    public function subtotalLabel(): string
    {
        return Money::format($this->subtotal_minor, $this->business?->currency ?? 'PHP');
    }

    public function discountLabel(): string
    {
        return Money::format($this->discount_minor, $this->business?->currency ?? 'PHP');
    }
}
