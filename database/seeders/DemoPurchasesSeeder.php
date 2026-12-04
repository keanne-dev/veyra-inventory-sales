<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\PurchaseRecorder;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/**
 * A few deliveries for the demo store.
 *
 * Written through PurchaseRecorder, so stock and product costs move exactly as
 * they would in the app. One purchase is voided immediately, which gives the
 * list both statuses and the ledger a reversing movement to show.
 *
 * Idempotent: if the demo business already has any purchase, the seeder is a
 * no-op. Re-running `db:seed` never receives the same delivery twice.
 */
class DemoPurchasesSeeder extends Seeder
{
    /**
     * Each line is [SKU, quantity]. The unit cost is the product's current
     * cost, which keeps the demo totals consistent with the catalogue.
     *
     * @var list<array{supplier: string, days_ago: int, note: string, voided: bool, lines: array<string, int>}>
     */
    private const PURCHASES = [
        [
            'supplier' => 'Metro Grocery Supply',
            'days_ago' => 4,
            'note' => 'Weekly grocery restock',
            'voided' => false,
            'lines' => ['RICE-JAS-5K' => 10, 'OIL-COO-1L' => 12],
        ],
        [
            'supplier' => 'Highland Beverage Trading',
            'days_ago' => 3,
            'note' => 'Beverage delivery',
            'voided' => false,
            'lines' => ['BEV-WAT-500' => 24, 'BEV-WAT-1L' => 12, 'SUG-REF-1K' => 8],
        ],
        [
            'supplier' => 'Sunrise Snack Distributors',
            'days_ago' => 2,
            'note' => 'Snack restock',
            'voided' => false,
            'lines' => ['SNK-CAN-50P' => 20, 'NOO-INS-CHK' => 10],
        ],
        [
            'supplier' => 'Prime Household Goods',
            'days_ago' => 1,
            'note' => 'Household restock',
            'voided' => false,
            'lines' => ['HOU-SOA-110' => 8, 'PER-ALC-500' => 6],
        ],
        [
            'supplier' => 'Greenfield Rice Mills',
            'days_ago' => 1,
            'note' => 'Delivered to the wrong branch — returned',
            'voided' => true,
            'lines' => ['SUG-BRN-1K' => 4],
        ],
    ];

    public function run(): void
    {
        $business = Business::query()->where('slug', 'demo-store')->first();

        if ($business === null) {
            $this->command?->warn('DemoPurchasesSeeder: no demo-store business found; run DatabaseSeeder first.');

            return;
        }

        $alreadySeeded = Purchase::withoutTenancy()
            ->where('business_id', $business->getKey())
            ->exists();

        if ($alreadySeeded) {
            $this->command?->info('DemoPurchasesSeeder: demo purchases already exist; skipping.');

            return;
        }

        app(CurrentBusiness::class)->set($business);

        $actor = $business->members()->first();

        if (! $actor instanceof User) {
            $this->command?->warn('DemoPurchasesSeeder: demo business has no owner to receive purchases as.');

            app(CurrentBusiness::class)->clear();

            return;
        }

        $suppliers = Supplier::query()->get()->keyBy('name');
        $skus = collect(self::PURCHASES)->flatMap(fn (array $purchase) => array_keys($purchase['lines']))->unique();
        $products = Product::query()->whereIn('sku', $skus)->get()->keyBy('sku');
        $recorder = app(PurchaseRecorder::class);

        foreach (self::PURCHASES as $purchase) {
            $supplier = $suppliers->get($purchase['supplier']);

            if ($supplier === null) {
                continue;
            }

            $lines = [];

            foreach ($purchase['lines'] as $sku => $quantity) {
                $product = $products->get($sku);

                if ($product !== null) {
                    $lines[$product->getKey()] = [
                        'quantity' => $quantity,
                        'unit_cost_minor' => $product->cost_minor,
                    ];
                }
            }

            if ($lines === []) {
                continue;
            }

            $recorded = $recorder->record(
                actor: $actor,
                supplier: $supplier,
                lines: $lines,
                note: $purchase['note'],
                receivedAt: now()->subDays($purchase['days_ago'])->setTime(9, 30),
            );

            if (! $purchase['voided']) {
                continue;
            }

            /*
             * If this seeder is run on its own after the sales seeder, some of
             * the received units may already be sold. The void is then refused
             * by design; leave the purchase recorded rather than failing the
             * whole seed run.
             */
            try {
                $recorder->void($recorded, $actor);
            } catch (ValidationException) {
                $this->command?->warn('DemoPurchasesSeeder: could not void a demo purchase because its stock is already sold.');
            }
        }

        app(CurrentBusiness::class)->clear();

        $this->command?->info(sprintf(
            'DemoPurchasesSeeder: %d purchases received (%d voided).',
            Purchase::withoutTenancy()->where('business_id', $business->getKey())->count(),
            Purchase::withoutTenancy()->where('business_id', $business->getKey())->whereNotNull('voided_at')->count(),
        ));
    }
}
