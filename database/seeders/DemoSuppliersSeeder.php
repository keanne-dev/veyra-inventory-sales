<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Supplier;
use App\Support\CurrentBusiness;
use Illuminate\Database\Seeder;

/**
 * A believable supplier directory for the demo store.
 *
 * Names are fictional but the details are shaped like a real Philippine small
 * business's suppliers: a contact person, a landline or mobile, and a note
 * about what they deliver. One supplier is deliberately inactive so the status
 * filter has something to show.
 *
 * Idempotent: suppliers are keyed by name within the demo business, so running
 * the seeder again updates the details instead of duplicating rows.
 */
class DemoSuppliersSeeder extends Seeder
{
    /**
     * @var list<array{
     *     name: string,
     *     contact_name: string,
     *     email: string,
     *     phone: string,
     *     address: string,
     *     notes: ?string,
     *     is_active: bool
     * }>
     */
    private const SUPPLIERS = [
        [
            'name' => 'Metro Grocery Supply',
            'contact_name' => 'Ana Reyes',
            'email' => 'orders@metrogrocery.ph',
            'phone' => '+63 2 8123 4567',
            'address' => '14 Mabini St, Quezon City',
            'notes' => 'Rice, canned goods and cooking oil. Delivers Tuesday and Friday mornings.',
            'is_active' => true,
        ],
        [
            'name' => 'Highland Beverage Trading',
            'contact_name' => 'Carlo Mendoza',
            'email' => 'carlo@highlandbeverage.ph',
            'phone' => '+63 917 555 0142',
            'address' => '8 Ortigas Ave, Pasig City',
            'notes' => 'Soft drinks, water and coffee. Minimum order of 20 cases.',
            'is_active' => true,
        ],
        [
            'name' => 'Sunrise Snack Distributors',
            'contact_name' => 'Liza Santos',
            'email' => 'sales@sunrisesnacks.ph',
            'phone' => '+63 918 555 0198',
            'address' => '22 Bonifacio St, Makati City',
            'notes' => 'Chips, biscuits and candies. Free delivery above ₱3,000.',
            'is_active' => true,
        ],
        [
            'name' => 'Prime Household Goods',
            'contact_name' => 'Miguel Torres',
            'email' => 'miguel@primehousehold.ph',
            'phone' => '+63 2 8555 0110',
            'address' => '3 A. Mabini St, Mandaluyong City',
            'notes' => 'Soap, detergent and toiletries. Monthly restock.',
            'is_active' => true,
        ],
        [
            'name' => 'Greenfield Rice Mills',
            'contact_name' => 'Rosa Dela Cruz',
            'email' => 'rosalie@greenfieldrice.ph',
            'phone' => '+63 919 555 0166',
            'address' => 'Km 42, Sta. Rosa, Laguna',
            'notes' => 'Bulk rice and sugar. Pickup discount available.',
            'is_active' => true,
        ],
        [
            'name' => 'Northgate Office Supplies',
            'contact_name' => 'Daniel Lim',
            'email' => 'orders@northgateoffice.ph',
            'phone' => '+63 2 8777 0134',
            'address' => '101 EDSA, Caloocan City',
            'notes' => 'Notebooks, pens and paper. Two-day lead time.',
            'is_active' => true,
        ],
        [
            'name' => 'Valley Fresh Produce',
            'contact_name' => 'Grace Villanueva',
            'email' => 'grace@valleyfresh.ph',
            'phone' => '+63 920 555 0121',
            'address' => 'Public Market, Baguio City',
            'notes' => 'Seasonal vegetables. Paused while we look for a closer supplier.',
            'is_active' => false,
        ],
    ];

    public function run(): void
    {
        $business = Business::query()->where('slug', 'demo-store')->first();

        if ($business === null) {
            $this->command?->warn('DemoSuppliersSeeder: no demo-store business found; run DatabaseSeeder first.');

            return;
        }

        app(CurrentBusiness::class)->set($business);

        foreach (self::SUPPLIERS as $supplier) {
            Supplier::updateOrCreate(
                ['name' => $supplier['name']],
                $supplier,
            );
        }

        app(CurrentBusiness::class)->clear();

        $this->command?->info(sprintf(
            'DemoSuppliersSeeder: %d suppliers in the directory.',
            Supplier::withoutTenancy()->where('business_id', $business->getKey())->count(),
        ));
    }
}
