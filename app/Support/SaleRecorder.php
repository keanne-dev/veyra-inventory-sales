<?php

namespace App\Support;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and voids sales.
 *
 * A sale is three writes that must succeed or fail together:
 *
 *   1. the sale and its item snapshots
 *   2. one stock movement per item
 *   3. nothing else — no cached quantity to update
 *
 * The outer transaction guarantees that a sale with insufficient stock leaves
 * no money rows behind, and the ledger's own locking guarantees that two tills
 * cannot both sell the last unit.
 */
final class SaleRecorder
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @param  array<int|string, int|string>  $quantities  product id => quantity sold
     *
     * @throws ValidationException when a product is unavailable or short of stock
     */
    public function record(
        User $actor,
        array $quantities,
        ?string $note = null,
        ?CarbonInterface $soldAt = null,
    ): Sale {
        $business = app(CurrentBusiness::class)->getOrFail();

        return DB::transaction(function () use ($actor, $quantities, $note, $soldAt, $business): Sale {
            // Normalise keys and drop anything that is not a positive integer.
            $quantities = collect($quantities)
                ->mapWithKeys(fn ($quantity, $productId) => [(int) $productId => (int) $quantity])
                ->filter(fn (int $quantity, int $productId) => $productId > 0 && $quantity > 0)
                ->all();

            if ($quantities === []) {
                throw ValidationException::withMessages([
                    'items' => 'Add at least one product to the sale.',
                ]);
            }

            /*
             * Lock every product row for the duration of the sale. StockLedger
             * locks too, but doing it here keeps the "is there enough?" checks
             * and the writes in one consistent window.
             */
            $products = Product::query()
                ->whereIn('id', array_keys($quantities))
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null) {
                    throw ValidationException::withMessages([
                        "items.{$productId}" => 'This product is no longer available for sale.',
                    ]);
                }

                $onHand = $product->onHand();

                if ($quantity > $onHand) {
                    throw ValidationException::withMessages([
                        "items.{$productId}" => sprintf(
                            'Only %s in stock for %s.',
                            number_format($onHand),
                            $product->name,
                        ),
                    ]);
                }
            }

            $sale = Sale::create([
                'business_id' => $business->getKey(),
                'user_id' => $actor->getKey(),
                'sold_at' => $soldAt ?? now(),
                'subtotal_minor' => 0,
                'discount_minor' => 0,
                'total_minor' => 0,
                'note' => $note,
            ]);

            $subtotal = 0;

            foreach ($quantities as $productId => $quantity) {
                /** @var Product $product */
                $product = $products->get($productId);
                $lineTotal = $product->price_minor * $quantity;
                $subtotal += $lineTotal;

                /*
                 * Snapshot the details. Reading them back from the product
                 * later would silently rewrite history after a price change.
                 */
                $sale->items()->create([
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'unit_price_minor' => $product->price_minor,
                    'unit_cost_minor' => $product->cost_minor,
                    'line_total_minor' => $lineTotal,
                ]);

                $this->ledger->record(
                    product: $product,
                    type: StockMovementType::Sale,
                    delta: -$quantity,
                    actor: $actor,
                    note: 'Sale '.$sale->reference(),
                );
            }

            // No discounts yet, so total equals subtotal; the columns exist so
            // adding them later is not a migration of historical money.
            $sale->update([
                'subtotal_minor' => $subtotal,
                'total_minor' => $subtotal - $sale->discount_minor,
            ]);

            return $sale;
        });
    }

    /**
     * Void a sale: restore its stock and mark it voided, in one transaction.
     *
     * The sale row stays. Its items stay. The ledger gains a reversing movement
     * per line, so "why is stock back?" always has an answer.
     */
    public function void(Sale $sale, User $actor): Sale
    {
        return DB::transaction(function () use ($sale, $actor): Sale {
            $locked = Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVoided()) {
                throw ValidationException::withMessages([
                    'sale' => 'This sale has already been voided.',
                ]);
            }

            foreach ($locked->items()->with('product')->get() as $item) {
                /*
                 * A soft-deleted product has no catalogue entry to restock, so
                 * its line is not reversed. Its sale history remains intact.
                 */
                if ($item->product === null) {
                    continue;
                }

                $this->ledger->record(
                    product: $item->product,
                    type: StockMovementType::SaleVoid,
                    delta: $item->quantity,
                    actor: $actor,
                    note: 'Void '.$locked->reference(),
                );
            }

            $locked->update(['voided_at' => Carbon::now()]);

            return $locked;
        });
    }
}
