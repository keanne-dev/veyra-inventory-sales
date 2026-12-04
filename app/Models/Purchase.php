<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A purchase: stock received from a supplier.
 *
 * Like a sale, this is a snapshot of a moment. The supplier name and every
 * line's cost are copied in, so renaming a supplier or repricing a product
 * later does not rewrite history.
 *
 * A purchase is never edited. Voiding stamps `voided_at` and writes reversing
 * ledger movements, which keeps both the mistake and the correction visible.
 */
class Purchase extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id',
        'supplier_id',
        'user_id',
        'supplier_name',
        'received_at',
        'total_minor',
        'note',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'voided_at' => 'datetime',
            'total_minor' => 'integer',
        ];
    }

    /**
     * @return HasMany<PurchaseItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /**
     * The supplier at the time of purchase. `withTrashed()` keeps the link
     * working after a supplier is removed from the directory.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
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
     * Human-readable reference derived from the primary key: P-000012.
     * No extra column and no sequence to keep in sync.
     */
    public function reference(): string
    {
        return 'P-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * Timestamps are stored in UTC; a shop reads them in its own timezone.
     */
    public function receivedAtLocal(): CarbonInterface
    {
        return $this->received_at->copy()->timezone($this->business?->timezone ?? config('app.timezone'));
    }

    public function voidedAtLocal(): ?CarbonInterface
    {
        return $this->voided_at?->copy()->timezone($this->business?->timezone ?? config('app.timezone'));
    }

    public function totalLabel(): string
    {
        return Money::format($this->total_minor, $this->business?->currency ?? 'PHP');
    }
}
