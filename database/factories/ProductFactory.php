<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $cost = fake()->numberBetween(1000, 500000);

        return [
            // Factory-created categories inherit the product's business through
            // the current tenant context, so tests never leak across tenants.
            'category_id' => Category::factory(),
            'name' => Str::title(fake()->unique()->words(3, true)),
            'sku' => Str::upper(fake()->unique()->bothify('SKU-####-???')),
            'barcode' => fake()->optional()->ean13(),
            'description' => fake()->optional()->sentence(),
            'cost_minor' => $cost,
            // Most products are sold above cost; some are deliberately not,
            // because a margin report that only ever sees profit is untested.
            'price_minor' => fake()->boolean(85)
                ? $cost + fake()->numberBetween(500, 200000)
                : $cost - fake()->numberBetween(100, (int) min($cost, 1000)),
            'reorder_level' => fake()->numberBetween(0, 25),
            'is_active' => true,
        ];
    }

    /** A product with a known price, for assertions that should not guess. */
    public function priced(int $priceMinor, int $costMinor): static
    {
        return $this->state(fn () => [
            'price_minor' => $priceMinor,
            'cost_minor' => $costMinor,
        ]);
    }

    /** Assertable decimal helper used when writing test fixtures. */
    public function price(string $amount): static
    {
        return $this->state(fn () => ['price_minor' => Money::toMinor($amount)]);
    }
}
