<?php

namespace App\Enums;

/**
 * Why a stock movement exists.
 *
 * Direction is not stored on the type: the movement's `quantity` is signed
 * (+ received, − removed), so the ledger's sum is always the true on-hand
 * quantity. The type explains intent, which is what reports and history need.
 */
enum StockMovementType: string
{
    /** Stock arriving from a supplier. */
    case Receipt = 'receipt';

    /** A correction: damage, shrinkage, recount, stock-take. */
    case Adjustment = 'adjustment';

    /** Stock leaving because it was sold. */
    case Sale = 'sale';

    /** Stock returning because a sale was voided. */
    case SaleVoid = 'sale_void';

    /** Stock leaving because a purchase was voided. */
    case PurchaseVoid = 'purchase_void';

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Received',
            self::Adjustment => 'Adjustment',
            self::Sale => 'Sale',
            self::SaleVoid => 'Sale voided',
            self::PurchaseVoid => 'Purchase voided',
        };
    }
}
