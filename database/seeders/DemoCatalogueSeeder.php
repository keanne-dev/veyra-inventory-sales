<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\CurrentBusiness;
use App\Support\Money;
use Illuminate\Database\Seeder;

/**
 * Fills the demo business with a believable catalogue.
 *
 * The data is hand-written rather than faker-generated on purpose:
 *
 *   - a portfolio screenshot full of "Lorem ipsum dolor" products looks fake
 *   - realistic prices make the dashboard's revenue and margin numbers honest
 *   - a stable dataset means screenshots and fixtures can be compared over time
 *
 * Idempotent: products are keyed by (business, SKU), so re-seeding updates
 * prices and reorder levels instead of duplicating rows. Because SKUs are
 * unique per business and fixed here, running this twice is harmless.
 */
class DemoCatalogueSeeder extends Seeder
{
    /**
     * category => list of [name, sku, cost, price, reorder level]
     *
     * Prices are written the way a shopkeeper says them (pesos and centavos);
     * Money::toMinor converts to the integer centavos the database stores.
     *
     * @var array<string, list<array{0: string, 1: string, 2: string, 3: string, 4: int}>>
     */
    private const CATALOGUE = [
        'Rice & Staples' => [
            ['Jasmine Rice 5kg', 'RICE-JAS-5K', '215.00', '279.00', 12],
            ['Jasmine Rice 25kg', 'RICE-JAS-25K', '1020.00', '1299.00', 4],
            ['Well-milled Rice 10kg', 'RICE-WEL-10K', '420.00', '529.00', 8],
            ['Glutinous Rice 1kg', 'RICE-GLU-1K', '58.00', '75.00', 15],
            ['Refined Sugar 1kg', 'SUG-REF-1K', '62.00', '79.00', 20],
            ['Brown Sugar 1kg', 'SUG-BRN-1K', '58.00', '74.00', 20],
            ['Iodised Salt 500g', 'SAL-IOD-500', '18.00', '27.00', 25],
            ['Cooking Oil 1L', 'OIL-COO-1L', '72.00', '95.00', 18],
            ['Cooking Oil 2L', 'OIL-COO-2L', '138.00', '178.00', 10],
            ['All-purpose Flour 1kg', 'FLO-ALL-1K', '52.00', '68.00', 15],
        ],
        'Canned & Packaged' => [
            ['Sardines in Tomato Sauce 155g', 'CAN-SAR-155', '22.00', '32.00', 40],
            ['Corned Beef 150g', 'CAN-COR-150', '46.00', '62.00', 30],
            ['Tuna Flakes 155g', 'CAN-TUN-155', '38.00', '54.00', 30],
            ['Beef Loaf 170g', 'CAN-BEE-170', '32.00', '45.00', 25],
            ['Condensed Milk 300ml', 'CAN-CON-300', '46.00', '59.00', 20],
            ['Evaporated Milk 370ml', 'CAN-EVA-370', '38.00', '49.00', 20],
            ['Instant Noodles Chicken', 'NOO-INS-CHK', '11.00', '17.00', 60],
            ['Instant Noodles Beef', 'NOO-INS-BEF', '11.00', '17.00', 60],
            ['Pancit Canton Original', 'NOO-PAN-ORG', '15.00', '22.00', 40],
            ['Tomato Paste 250g', 'CAN-TOM-250', '26.00', '38.00', 15],
        ],
        'Beverages' => [
            ['Bottled Water 500ml', 'BEV-WAT-500', '9.00', '15.00', 60],
            ['Bottled Water 1L', 'BEV-WAT-1L', '14.00', '22.00', 40],
            ['Cola 1.5L', 'BEV-COL-15L', '58.00', '79.00', 18],
            ['Cola 330ml Can', 'BEV-COL-330', '28.00', '40.00', 30],
            ['Orange Soda 1.5L', 'BEV-ORA-15L', '55.00', '75.00', 15],
            ['Iced Tea Powder 25g', 'BEV-ICT-25G', '12.00', '19.00', 40],
            ['Instant Coffee 50g', 'BEV-COF-50G', '68.00', '89.00', 20],
            ['Coffee Refill 3-in-1', 'BEV-COF-3N1', '8.00', '12.00', 80],
            ['Milk Tea Powder Pack', 'BEV-MLK-PCK', '18.00', '28.00', 30],
            ['Energy Drink 330ml', 'BEV-ENE-330', '42.00', '58.00', 20],
        ],
        'Snacks & Sweets' => [
            ['Potato Chips Salted 60g', 'SNK-CHP-SAL', '22.00', '33.00', 35],
            ['Potato Chips Cheese 60g', 'SNK-CHP-CHE', '22.00', '33.00', 35],
            ['Corn Chips Barbecue 70g', 'SNK-CRN-BBQ', '20.00', '30.00', 30],
            ['Peanut Brittle 100g', 'SNK-PEA-BRT', '35.00', '52.00', 20],
            ['Chocolate Bar 40g', 'SNK-CHO-40G', '28.00', '42.00', 30],
            ['Wafer Sticks 45g', 'SNK-WAF-45G', '14.00', '22.00', 40],
            ['Crackers 10-pack', 'SNK-CRK-10P', '42.00', '60.00', 18],
            ['Biscuit Sandwich 8-pack', 'SNK-BIS-8PK', '48.00', '69.00', 15],
            ['Assorted Candies 50pcs', 'SNK-CAN-50P', '38.00', '55.00', 20],
            ['Instant Gelatin Mix', 'SNK-GEL-MIX', '18.00', '28.00', 25],
        ],
        'Household' => [
            ['Laundry Powder 1kg', 'HOU-LAU-1K', '118.00', '152.00', 15],
            ['Laundry Powder 500g', 'HOU-LAU-500', '64.00', '85.00', 20],
            ['Dishwashing Liquid 500ml', 'HOU-DIS-500', '58.00', '78.00', 20],
            ['Bleach 1L', 'HOU-BLE-1L', '42.00', '58.00', 15],
            ['Fabric Conditioner 1L', 'HOU-FAB-1L', '132.00', '169.00', 12],
            ['Bath Soap 110g', 'HOU-SOA-110', '32.00', '46.00', 30],
            ['Shampoo Sachet 12-pack', 'HOU-SHA-12P', '48.00', '69.00', 20],
            ['Toothpaste 100g', 'HOU-TOO-100', '68.00', '92.00', 15],
            ['Toilet Paper 4-roll', 'HOU-TOI-4RL', '72.00', '98.00', 18],
            ['Trash Bags 10pcs', 'HOU-TRA-10P', '45.00', '65.00', 15],
        ],
        'Personal Care' => [
            ['Face Powder 10g', 'PER-FAC-10G', '58.00', '85.00', 12],
            ['Shampoo Bottle 200ml', 'PER-SHA-200', '98.00', '135.00', 10],
            ['Body Lotion 100ml', 'PER-LOT-100', '112.00', '149.00', 10],
            ['Deodorant Roll-on 50ml', 'PER-DEO-50M', '88.00', '118.00', 12],
            ['Cotton Buds 100pcs', 'PER-COT-100', '22.00', '34.00', 20],
            ['Alcohol 500ml', 'PER-ALC-500', '68.00', '95.00', 15],
            ['Hand Sanitiser 250ml', 'PER-SAN-250', '78.00', '108.00', 12],
            ['Disposable Face Masks 10pcs', 'PER-MAS-10P', '45.00', '68.00', 15],
        ],
        'School & Office' => [
            ['Ballpen Blue 3-pack', 'SCH-BAL-BLU', '18.00', '28.00', 30],
            ['Ballpen Black 3-pack', 'SCH-BAL-BLK', '18.00', '28.00', 30],
            ['Pencil No. 2 3-pack', 'SCH-PEN-3PK', '22.00', '34.00', 25],
            ['Notebook 80 leaves', 'SCH-NOT-80L', '26.00', '39.00', 25],
            ['Pad Paper Intermediate', 'SCH-PAD-INT', '32.00', '46.00', 20],
            ['Correction Tape', 'SCH-COR-TAP', '28.00', '42.00', 15],
            ['Glue Stick 8g', 'SCH-GLU-8G', '18.00', '28.00', 20],
            ['Scissors 6-inch', 'SCH-SCI-6IN', '38.00', '58.00', 10],
            ['Stapler with Staples', 'SCH-STA-SET', '58.00', '85.00', 8],
            ['Brown Envelope Long', 'SCH-ENV-LNG', '8.00', '13.00', 50],
        ],
        'Home & Kitchen' => [
            ['Plastic Food Container 1L', 'HOM-CON-1L', '68.00', '98.00', 10],
            ['Glass Water Tumbler', 'HOM-TUM-GLS', '42.00', '65.00', 12],
            ['Dish Towel', 'HOM-TOW-DIS', '35.00', '55.00', 12],
            ['Scrub Sponge 3-pack', 'HOM-SCR-3PK', '25.00', '38.00', 20],
            ['Candle 6-inch', 'HOM-CAN-6IN', '18.00', '28.00', 25],
            ['Matches 10-box pack', 'HOM-MAT-10B', '22.00', '34.00', 20],
            ['Broom Soft Bristle', 'HOM-BRO-SFT', '78.00', '115.00', 8],
            ['Dustpan', 'HOM-DUS-PAN', '48.00', '72.00', 8],
        ],
    ];

    public function run(): void
    {
        $business = Business::query()->where('slug', 'demo-store')->first();

        if ($business === null) {
            $this->command?->warn('DemoCatalogueSeeder: no demo-store business found; run DatabaseSeeder first.');

            return;
        }

        /*
         * The seeder is cross-tenant work, so it sets the tenant context
         * explicitly. Every model below then behaves exactly as it would in a
         * request — same scope, same auto-filled business_id.
         */
        app(CurrentBusiness::class)->set($business);

        $position = 0;

        foreach (self::CATALOGUE as $categoryName => $items) {
            $category = Category::updateOrCreate(
                ['name' => $categoryName],
                ['description' => $this->descriptionFor($categoryName)],
            );

            foreach ($items as [$name, $sku, $cost, $price, $reorder]) {
                $product = Product::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'category_id' => $category->getKey(),
                        'name' => $name,
                        'cost_minor' => Money::toMinor($cost),
                        'price_minor' => Money::toMinor($price),
                        'reorder_level' => $reorder,

                        /*
                         * Every tenth product is made inactive so the catalogue
                         * exercises that state in the UI — a filter that only
                         * ever sees active products is an untested filter.
                         */
                        'is_active' => $position % 10 !== 9,
                    ],
                );

                /*
                 * Opening stock is a single ledger receipt, written only when
                 * the product has no history yet. That keeps the seeder
                 * idempotent without ever updating or deleting a movement.
                 *
                 * Roughly one product in six deliberately starts below its
                 * reorder level, so the low-stock view has something real to
                 * show instead of a permanently empty state.
                 */
                if ($product->stockMovements()->doesntExist()) {
                    $opening = $position % 6 === 4
                        ? max(1, intdiv($reorder, 3))
                        : $reorder * 3 + 5;

                    StockMovement::create([
                        'business_id' => $business->getKey(),
                        'product_id' => $product->getKey(),
                        'user_id' => null, // Opening balances have no human actor.
                        'type' => StockMovementType::Receipt,
                        'quantity' => $opening,
                        'note' => 'Opening stock',
                    ]);
                }

                $position++;
            }
        }

        app(CurrentBusiness::class)->clear();

        $this->command?->info(sprintf(
            'DemoCatalogueSeeder: %d products across %d categories.',
            Product::withoutTenancy()->where('business_id', $business->getKey())->count(),
            count(self::CATALOGUE),
        ));
    }

    private function descriptionFor(string $category): string
    {
        return match ($category) {
            'Rice & Staples' => 'Everyday cooking essentials sold by the kilo and sack.',
            'Canned & Packaged' => 'Shelf-stable goods for quick meals.',
            'Beverages' => 'Water, soft drinks, coffee and tea.',
            'Snacks & Sweets' => 'Chips, biscuits and confectionery.',
            'Household' => 'Cleaning and household consumables.',
            'Personal Care' => 'Hygiene and grooming products.',
            'School & Office' => 'Writing materials and office supplies.',
            'Home & Kitchen' => 'Reusable kitchen and home items.',
            default => '',
        };
    }
}
