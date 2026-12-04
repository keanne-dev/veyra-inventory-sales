<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\SaleRecorder;
use Illuminate\Database\Seeder;

/**
 * A believable day of trading for the demo store.
 *
 * Sales make the dashboard, the ledger and the receipts show real numbers
 * instead of zeros. They are written through SaleRecorder, which means stock is
 * deducted exactly as it would be in the app — the demo cannot end up in a
 * state the real app could not produce.
 *
 * Idempotent: if the demo business already has any sale, the whole seeder is a
 * no-op. Re-running `db:seed` therefore never sells the same stock twice.
 */
class DemoSalesSeeder extends Seeder
{
    /**
     * One entry per sale, newest last. Each line is [SKU, quantity].
     *
     * SKUs are chosen from products with generous opening stock, so the demo
     * never runs out and every sale is reproducible.
     *
     * @var list<array{note: ?string, lines: array<string, int>}>
     */
    private const SALES = [
        ['note' => 'Walk-in customer', 'lines' => ['RICE-JAS-5K' => 2, 'OIL-COO-1L' => 1]],
        ['note' => null, 'lines' => ['NOO-INS-CHK' => 5, 'BEV-WAT-500' => 2]],
        ['note' => 'Sari-sari restock', 'lines' => ['CAN-SAR-155' => 6, 'SUG-REF-1K' => 2]],
        ['note' => null, 'lines' => ['PER-ALC-500' => 1, 'HOU-SOA-110' => 1]],
        ['note' => 'Weekly groceries', 'lines' => ['SUG-BRN-1K' => 2, 'RICE-JAS-5K' => 1, 'OIL-COO-1L' => 2]],
        ['note' => null, 'lines' => ['SNK-CAN-50P' => 3, 'BEV-WAT-500' => 4]],
        ['note' => 'Office supplies', 'lines' => ['SCH-NOT-80L' => 4, 'SCH-PEN-3PK' => 2]],
        ['note' => null, 'lines' => ['CAN-SAR-155' => 3, 'NOO-INS-CHK' => 4]],
    ];

    public function run(): void
    {
        $business = Business::query()->where('slug', 'demo-store')->first();

        if ($business === null) {
            $this->command?->warn('DemoSalesSeeder: no demo-store business found; run DatabaseSeeder first.');

            return;
        }

        $alreadySeeded = Sale::withoutTenancy()
            ->where('business_id', $business->getKey())
            ->exists();

        if ($alreadySeeded) {
            $this->command?->info('DemoSalesSeeder: demo sales already exist; skipping.');

            return;
        }

        app(CurrentBusiness::class)->set($business);

        $actor = $business->members()->first();

        if (! $actor instanceof User) {
            $this->command?->warn('DemoSalesSeeder: demo business has no owner to record sales as.');

            app(CurrentBusiness::class)->clear();

            return;
        }

        $skus = collect(self::SALES)->flatMap(fn (array $sale) => array_keys($sale['lines']))->unique();
        $products = Product::query()->whereIn('sku', $skus)->get()->keyBy('sku');

        $position = 0;

        foreach (self::SALES as $sale) {
            $quantities = [];

            foreach ($sale['lines'] as $sku => $quantity) {
                $product = $products->get($sku);

                if ($product !== null) {
                    $quantities[$product->getKey()] = $quantity;
                }
            }

            if ($quantities === []) {
                continue;
            }

            app(SaleRecorder::class)->record(
                actor: $actor,
                quantities: $quantities,
                note: $sale['note'],
                // Spread through the last two hours so ordering is realistic.
                soldAt: now()->subMinutes(110 - $position * 15),
            );

            $position++;
        }

        app(CurrentBusiness::class)->clear();

        /*
         * One deliberately voided sale, so the demo shows both states and the
         * reversing ledger entries that voiding produces. Stock ends where it
         * started, and the voided sale stays visible.
         */
        app(CurrentBusiness::class)->set($business);

        $water = Product::query()->where('sku', 'BEV-WAT-1L')->first();

        if ($water !== null) {
            $voided = app(SaleRecorder::class)->record(
                actor: $actor,
                quantities: [$water->getKey() => 1],
                note: 'Customer changed their mind',
                soldAt: now()->subMinutes(5),
            );

            app(SaleRecorder::class)->void($voided, $actor);
        }

        app(CurrentBusiness::class)->clear();

        $this->command?->info(sprintf(
            'DemoSalesSeeder: %d sales recorded (%d voided).',
            Sale::withoutTenancy()->where('business_id', $business->getKey())->count(),
            Sale::withoutTenancy()->where('business_id', $business->getKey())->whereNotNull('voided_at')->count(),
        ));
    }
}
