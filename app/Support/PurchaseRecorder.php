<?php

namespace App\Support;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Receives purchases and voids them.
 *
 * A purchase is money and stock written together:
 *
 *   1. the purchase and its line snapshots
 *   2. one positive ledger movement per line
 *   3. the product's cost updated to what was just paid
 *
 * All three happen inside one transaction. A failure halfway through leaves
 * no half-received delivery: no purchase rows, no stock, no cost change.
 */
final class PurchaseRecorder
{
    public function __construct(private readonly StockLedger $ledger) {}

    /**
     * @param  array<int|string, array{quantity: int|string, unit_cost_minor: int|string}>  $lines
     *
     * @throws ValidationException when a product is unavailable or a line is invalid
     */
    public function record(
        User $actor,
        Supplier $supplier,
        array $lines,
        ?string $note = null,
        ?CarbonInterface $receivedAt = null,
    ): Purchase {
        $business = app(CurrentBusiness::class)->getOrFail();

        if ((int) $supplier->business_id !== (int) $business->getKey()) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Choose a supplier from this business.',
            ]);
        }

        return DB::transaction(function () use ($actor, $supplier, $lines, $note, $receivedAt, $business): Purchase {
            // Normalise keys and drop anything that is not a positive line.
            $lines = collect($lines)
                ->mapWithKeys(function ($line, $productId): array {
                    return [(int) $productId => [
                        'quantity' => (int) ($line['quantity'] ?? 0),
                        'unit_cost_minor' => (int) ($line['unit_cost_minor'] ?? 0),
                    ]];
                })
                ->filter(fn (array $line, int $productId) => $productId > 0 && $line['quantity'] > 0)
                ->all();

            if ($lines === []) {
                throw ValidationException::withMessages([
                    'items' => 'Add at least one product to this purchase.',
                ]);
            }

            foreach ($lines as $productId => $line) {
                if ($line['unit_cost_minor'] < 0) {
                    throw ValidationException::withMessages([
                        "items.{$productId}.cost" => 'The unit cost cannot be negative.',
                    ]);
                }
            }

            /*
             * Lock every product for the duration of the receipt, so two
             * simultaneous deliveries cannot both read a stale on-hand count
             * or race on the cost column.
             */
            $products = Product::query()
                ->whereIn('id', array_keys($lines))
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach (array_keys($lines) as $productId) {
                if (! $products->has($productId)) {
                    throw ValidationException::withMessages([
                        "items.{$productId}.quantity" => 'This product is no longer available for receiving.',
                    ]);
                }
            }

            $purchase = Purchase::create([
                'business_id' => $business->getKey(),
                'supplier_id' => $supplier->getKey(),
                'user_id' => $actor->getKey(),
                // Snapshot the name: a later rename or deletion must not
                // rewrite what this receipt says.
                'supplier_name' => $supplier->name,
                'received_at' => $receivedAt ?? now(),
                'total_minor' => 0,
                'note' => $note,
            ]);

            $total = 0;

            foreach ($lines as $productId => $line) {
                /** @var Product $product */
                $product = $products->get($productId);
                $lineTotal = $line['unit_cost_minor'] * $line['quantity'];
                $total += $lineTotal;

                $purchase->items()->create([
                    'product_id' => $product->getKey(),
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $line['quantity'],
                    'unit_cost_minor' => $line['unit_cost_minor'],
                    'line_total_minor' => $lineTotal,
                ]);

                $this->ledger->record(
                    product: $product,
                    type: StockMovementType::Receipt,
                    delta: $line['quantity'],
                    actor: $actor,
                    note: 'Purchase '.$purchase->reference(),
                );

                /*
                 * The latest price paid becomes the product's cost. This is
                 * deliberately "last cost" rather than a weighted average: a
                 * shopkeeper can see the number they just typed reflected on
                 * the product, and there is no hidden rounding to explain.
                 */
                $product->update(['cost_minor' => $line['unit_cost_minor']]);
            }

            $purchase->update(['total_minor' => $total]);

            return $purchase;
        });
    }

    /**
     * Void a purchase: remove its stock and mark it voided, in one transaction.
     *
     * A void is only possible while the received units are still on hand. If
     * some have already been sold, the purchase cannot be undone without
     * taking stock negative, so the whole void is refused with a clear message.
     */
    public function void(Purchase $purchase, User $actor): Purchase
    {
        return DB::transaction(function () use ($purchase, $actor): Purchase {
            $locked = Purchase::query()->whereKey($purchase->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isVoided()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been voided.',
                ]);
            }

            $items = $locked->items()->with('product')->get();

            foreach ($items as $item) {
                // A soft-deleted product has no catalogue row to move stock
                // against; its purchase history remains intact.
                if ($item->product === null) {
                    continue;
                }

                $onHand = $item->product->onHand();

                if ($onHand < $item->quantity) {
                    throw ValidationException::withMessages([
                        'purchase' => sprintf(
                            'Cannot void %s: only %s of %s remain in stock, but %s were received.',
                            $locked->reference(),
                            number_format($onHand),
                            $item->product_name,
                            number_format($item->quantity),
                        ),
                    ]);
                }
            }

            foreach ($items as $item) {
                if ($item->product === null) {
                    continue;
                }

                $this->ledger->record(
                    product: $item->product,
                    type: StockMovementType::PurchaseVoid,
                    delta: -$item->quantity,
                    actor: $actor,
                    note: 'Void '.$locked->reference(),
                );
            }

            /*
             * The product's cost is not rolled back. It means "the latest price
             * paid", and the voided receipt still records what was paid at the
             * time; restoring an older cost would silently change margins.
             */
            $locked->update(['voided_at' => Carbon::now()]);

            return $locked;
        });
    }
}
