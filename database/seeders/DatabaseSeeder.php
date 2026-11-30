<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a single demo account so the app is immediately explorable.
     *
     * `updateOrCreate` makes the seeder idempotent: running it twice resets
     * the demo password instead of failing on a duplicate email.
     *
     * Credentials: demo@veyra.app / password
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'demo@veyra.app'],
            [
                'name' => 'Demo Owner',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
    }
}
