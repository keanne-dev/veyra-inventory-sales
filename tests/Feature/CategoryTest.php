<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create();
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($this->owner, ['role' => Role::Owner->value]);
    }

    public function test_an_owner_can_create_a_category(): void
    {
        $this->actingAs($this->owner)
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Beverages',
            'business_id' => $this->business->id,
        ]);
    }

    public function test_names_only_need_to_be_unique_within_a_business(): void
    {
        $this->actingAs($this->owner)
            ->post(route('categories.store'), ['name' => 'Beverages']);

        // Duplicate in the same business: rejected.
        $this->actingAs($this->owner)
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertSessionHasErrors('name');

        // Same name in another business: allowed.
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        $this->actingAs($otherOwner)
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertRedirect(route('categories.index'));

        $this->assertSame(2, Category::withoutTenancy()->where('name', 'Beverages')->count());
    }

    public function test_staff_cannot_create_categories(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertForbidden();
    }

    public function test_deleting_a_category_keeps_its_products_but_uncategorises_them(): void
    {
        app(CurrentBusiness::class)->set($this->business);

        $category = Category::create(['name' => 'Beverages']);
        $product = Product::create([
            'name' => 'Cola',
            'sku' => 'COLA-001',
            'category_id' => $category->id,
            'price_minor' => 1000,
            'cost_minor' => 500,
            'reorder_level' => 0,
        ]);

        $this->actingAs($this->owner)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category_id' => null,
        ]);
    }

    public function test_the_page_shows_product_counts(): void
    {
        app(CurrentBusiness::class)->set($this->business);

        $category = Category::create(['name' => 'Beverages']);

        foreach (['COLA-001', 'COLA-002'] as $sku) {
            Product::create([
                'name' => "Cola {$sku}",
                'sku' => $sku,
                'category_id' => $category->id,
                'price_minor' => 1000,
                'cost_minor' => 500,
                'reorder_level' => 0,
            ]);
        }

        $this->actingAs($this->owner)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Beverages')
            ->assertSeeText('2 products in Beverages');
    }
}
