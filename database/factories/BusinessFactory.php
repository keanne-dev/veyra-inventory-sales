<?php

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            // Set explicitly so tests are deterministic; the model would
            // otherwise derive it, which is fine but harder to assert on.
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'currency' => 'PHP',
            'timezone' => 'Asia/Manila',
        ];
    }
}
