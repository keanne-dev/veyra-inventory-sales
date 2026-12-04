<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One line in the stock ledger. Never updated, never deleted.
 *
 * Corrections are made by recording the opposite movement, so the audit trail
 * keeps both the mistake and the fix. The model enforces that even if a
 * controller or tinker session tries otherwise.
 */
class StockMovement extends Model
{
    use BelongsToBusiness;

    /** Only a creation timestamp exists; there is nothing to update. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'business_id',
        'product_id',
        'user_id',
        'type',
        'quantity',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Stock movements are append-only. Record a correcting movement instead.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Stock movements cannot be deleted. Record a correcting movement instead.'
            );
        });
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Signed quantity for display: +12, −3 (with a real minus sign).
     */
    public function signedQuantity(): string
    {
        $sign = $this->quantity > 0 ? '+' : '−';

        return $sign.number_format(abs($this->quantity));
    }
}
