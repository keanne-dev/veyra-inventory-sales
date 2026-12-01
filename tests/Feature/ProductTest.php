<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Covers the product catalogue end to end: who may write, what validation
 * accepts, and — most importantly — that one business can never touch
 * another's rows.
 */
class ProductTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['name' => 'Corner Shop']);
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($this->owner, ['role' => Role::Owner->value]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Desk lamp',
            'sku' => 'LAMP-001',
            'barcode' => '4801234567890',
            'category_id' => '',
            'description' => 'Warm white, adjustable.',
            'price' => '1250.00',
            'cost' => '800.00',
            'reorder_level' => '5',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_a_manager_can_create_a_product(): void
    {
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($manager, ['role' => Role::Manager->value]);

        $this->actingAs($manager)
            ->post(route('products.store'), $this->validPayload())
            ->assertRedirect(route('products.index'));

        $product = Product::withoutTenancy()->where('sku', 'LAMP-001')->firstOrFail();

        $this->assertSame($this->business->id, $product->business_id);
        $this->assertSame(125000, $product->price_minor);
        // The form said 800.00; the database holds centavos, not pesos.
        $this->assertSame(80000, $product->cost_minor);
        $this->assertTrue($product->is_active);
    }

    public function test_the_skus_are_normalised_before_validation(): void
    {
        $this->actingAs($this->owner)
            ->post(route('products.store'), $this->validPayload(['sku' => '  lamp  001 ']))
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['sku' => 'LAMP 001']);
    }

    public function test_staff_cannot_create_products(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->post(route('products.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_money_must_be_an_amount_with_at_most_two_decimals(): void
    {
        $this->actingAs($this->owner)
            ->post(route('products.store'), $this->validPayload([
                'price' => '12.345',
                'cost' => '-5',
            ]))
            ->assertSessionHasErrors(['price', 'cost']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_skus_are_rejected_within_a_business(): void
    {
        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload());

        $this->actingAs($this->owner)
            ->post(route('products.store'), $this->validPayload(['name' => 'Second lamp']))
            ->assertSessionHasErrors('sku');
    }

    public function test_the_same_sku_is_allowed_in_a_different_business(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload());

        // Same SKU, different tenant — must not collide on the unique index.
        $this->actingAs($otherOwner)
            ->post(route('products.store'), $this->validPayload())
            ->assertRedirect(route('products.index'));

        $this->assertSame(2, Product::withoutTenancy()->where('sku', 'LAMP-001')->count());
    }

    public function test_an_owner_can_open_the_edit_screen_for_their_own_product(): void
    {
        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload());

        $product = Product::query()->firstOrFail();

        /*
         * Regression: route model binding runs before middleware appended to
         * the web group, so tenant resolution must not depend on that order.
         * If it did, this returned 404 while the list showed the row.
         *
         * Flushing scoped instances emulates a fresh request (as a real PHP
         * process or Octane would have), so the test cannot pass just because
         * the previous request left a tenant in memory.
         */
        $this->app->forgetScopedInstances();

        $this->actingAs($this->owner)
            ->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Desk lamp');
    }

    public function test_another_businesses_product_cannot_be_edited(): void
    {
        $theirs = $this->makeProductIn(Business::factory()->create(), 'THEIR-001');

        $this->actingAs($this->owner)
            ->get(route('products.edit', $theirs))
            ->assertNotFound();
    }

    public function test_the_list_search_matches_name_and_sku_within_the_tenant(): void
    {
        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload());
        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload([
            'name' => 'Office chair',
            'sku' => 'CHAIR-001',
        ]));

        /*
         * Assert on the paginator rather than the raw HTML: the previous POST's
         * flash message ("Office chair was added…") is still in the session and
         * would make assertDontSee falsely fail.
         */
        $byName = $this->actingAs($this->owner)
            ->get(route('products.index', ['q' => 'lamp']))
            ->assertOk()
            ->assertSee('Desk lamp');

        $this->assertSame(['Desk lamp'], $byName->viewData('products')->pluck('name')->all());

        $bySku = $this->actingAs($this->owner)
            ->get(route('products.index', ['q' => 'CHAIR']))
            ->assertOk();

        $this->assertSame(['Office chair'], $bySku->viewData('products')->pluck('name')->all());
    }

    public function test_deleting_a_product_soft_deletes_it(): void
    {
        $this->actingAs($this->owner)->post(route('products.store'), $this->validPayload());

        $product = Product::query()->firstOrFail();

        $this->actingAs($this->owner)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        /*
         * The SKU stays reserved: it is an identifier that past receipts may
         * reference, so validation must agree with the database's unique index
         * rather than silently allowing a collision.
         */
        $this->actingAs($this->owner)
            ->post(route('products.store'), $this->validPayload(['name' => 'Replacement lamp']))
            ->assertSessionHasErrors('sku');
    }

    public function test_a_user_without_a_business_is_redirected_with_help(): void
    {
        $lone = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($lone)
            ->get(route('products.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');
    }

    /** Creates a product for an arbitrary business by setting tenant context. */
    private function makeProductIn(Business $business, string $sku): Product
    {
        app(CurrentBusiness::class)->set($business);

        $product = Product::create([
            'name' => 'Their product',
            'sku' => $sku,
            'price_minor' => 1000,
            'cost_minor' => 500,
            'reorder_level' => 0,
        ]);

        app(CurrentBusiness::class)->clear();

        return $product;
    }
}
