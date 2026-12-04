<?php

namespace App\Support;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The only supported way to change stock.
 *
 * Keeping writes here means the two invariants that matter are enforced in one
 * place rather than in every controller:
 *
 *   1. every change is a ledger row (never a direct quantity write)
 *   2. stock can never go below zero
 *
 * Concurrent movements for the same product are serialised with a row lock, so
 * two simultaneous removals cannot both pass the "enough stock?" check.
 */
final class StockLedger
{
    /**
     * Record a movement. `$delta` is signed: positive adds, negative removes.
     *
     * @throws ValidationException when a removal would take stock below zero
     */
    public function record(
        Product $product,
        StockMovementType $type,
        int $delta,
        ?User $actor = null,
        ?string $note = null,
    ): StockMovement {
        if ($delta === 0) {
            throw new InvalidArgumentException('A stock movement must change the quantity.');
        }

        return DB::transaction(function () use ($product, $type, $delta, $actor, $note): StockMovement {
            /*
             * Lock the product row, not the movements: it is a stable row to
             * serialise on, whereas the movement set grows and has no single row
             * to lock.
             */
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($delta < 0) {
                $onHand = (int) StockMovement::query()
                    ->where('product_id', $locked->getKey())
                    ->sum('quantity');

                if ($onHand + $delta < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => sprintf(
                            'Only %s in stock. You cannot remove %s.',
                            number_format($onHand),
                            number_format(abs($delta)),
                        ),
                    ]);
                }
            }

            return StockMovement::create([
                // Set explicitly from the product so the ledger row can never
                // land in a different business than the product it describes.
                'business_id' => $locked->business_id,
                'product_id' => $locked->getKey(),
                'user_id' => $actor?->getKey(),
                'type' => $type,
                'quantity' => $delta,
                'note' => $note,
            ]);
        });
    }
}
