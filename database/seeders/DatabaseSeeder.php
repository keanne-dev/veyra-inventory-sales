<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed one explorable workspace: a demo account that owns a demo business.
     *
     * Everything is `updateOrCreate` / `syncWithoutDetaching`, so running the
     * seeder twice resets the demo password and ensures membership without
     * failing on duplicate keys or detaching other members.
     *
     * Credentials: demo@veyra.app / password
     */
    public function run(): void
    {
        $owner = User::updateOrCreate(
            ['email' => 'demo@veyra.app'],
            [
                'name' => 'Demo Owner',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $business = Business::updateOrCreate(
            ['slug' => 'demo-store'],
            [
                'name' => 'Demo Store',
                'currency' => 'PHP',
                'timezone' => 'Asia/Manila',
            ],
        );

        /*
         * The demo account is the owner, so every future screen (team, settings,
         * destructive actions) is reachable when exploring the app.
         */
        $business->members()->syncWithoutDetaching([
            $owner->getKey() => ['role' => Role::Owner->value],
        ]);

        // A believable catalogue, so every screen has something real in it.
        $this->call(DemoCatalogueSeeder::class);

        // The businesses the demo store buys from.
        $this->call(DemoSuppliersSeeder::class);

        // Deliveries from those suppliers, written through the real receipt path.
        $this->call(DemoPurchasesSeeder::class);

        // A day of trading, written through the real sale path.
        $this->call(DemoSalesSeeder::class);
    }
}
