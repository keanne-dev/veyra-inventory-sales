<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * The stock ledger is the one place quantity changes. These tests cover the
 * invariants that make it trustworthy: signed movements, no negative stock,
 * immutability, and strict tenant separation.
 */
class StockLedgerTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['name' => 'Corner Shop']);
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($this->owner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($this->business);

        $this->product = Product::factory()->create([
            'name' => 'Desk lamp',
            'sku' => 'LAMP-001',
            'reorder_level' => 5,
            'cost_minor' => 80000,
        ]);
    }

    public function test_receiving_stock_writes_a_positive_movement(): void
    {
        $this->actingAs($this->owner)
            ->post(route('stock.store', $this->product), [
                'action' => 'receive',
                'quantity' => '12',
                'note' => 'Delivery',
            ])
            ->assertRedirect(route('products.edit', $this->product));

        $movement = StockMovement::query()->sole();

        $this->assertSame(StockMovementType::Receipt, $movement->type);
        $this->assertSame(12, $movement->quantity);
        $this->assertSame($this->owner->getKey(), $movement->user_id);
        $this->assertSame($this->business->getKey(), $movement->business_id);
        $this->assertSame(12, $this->product->onHand());
    }

    public function test_removing_stock_writes_a_negative_adjustment(): void
    {
        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 10, $this->owner);

        $this->actingAs($this->owner)
            ->post(route('stock.store', $this->product), [
                'action' => 'remove',
                'quantity' => '3',
                'note' => 'Damaged in transit',
            ])
            ->assertRedirect(route('products.edit', $this->product));

        $this->assertSame(7, $this->product->onHand());
        $this->assertSame(-3, StockMovement::query()->latest('id')->firstOrFail()->quantity);
    }

    public function test_stock_cannot_be_removed_below_zero(): void
    {
        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 2, $this->owner);

        $this->actingAs($this->owner)
            ->post(route('stock.store', $this->product), [
                'action' => 'remove',
                'quantity' => '5',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, $this->product->onHand());
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_a_movement_must_change_something(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(StockLedger::class)->record($this->product, StockMovementType::Adjustment, 0);
    }

    public function test_movements_cannot_be_updated_or_deleted(): void
    {
        $movement = app(StockLedger::class)
            ->record($this->product, StockMovementType::Receipt, 4, $this->owner);

        try {
            $movement->update(['note' => 'Rewritten history']);
            $this->fail('Updating a movement should throw.');
        } catch (LogicException) {
            // Expected: corrections are new movements, not edits.
        }

        try {
            $movement->delete();
            $this->fail('Deleting a movement should throw.');
        } catch (LogicException) {
            // Expected.
        }

        $this->assertSame(4, $this->product->onHand());
    }

    public function test_staff_may_read_the_ledger_but_not_write_to_it(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('No stock movements yet');

        $this->actingAs($staff)
            ->post(route('stock.store', $this->product), [
                'action' => 'receive',
                'quantity' => '5',
            ])
            ->assertForbidden();

        $this->assertSame(0, StockMovement::query()->count());
    }

    public function test_another_businesses_product_cannot_receive_stock(): void
    {
        $other = Business::factory()->create();

        app(CurrentBusiness::class)->set($other);
        $otherProduct = Product::factory()->create();

        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->post(route('stock.store', $otherProduct), [
                'action' => 'receive',
                'quantity' => '5',
            ])
            ->assertNotFound();

        $this->assertSame(0, StockMovement::withoutTenancy()->count());
    }

    public function test_low_stock_is_derived_from_the_ledger(): void
    {
        // Starts at zero with a reorder level of 5, so it is low.
        $this->assertTrue($this->product->fresh()->isLowStock());

        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 6, $this->owner);

        $this->assertFalse($this->product->fresh()->isLowStock());
        $this->assertSame(0, Product::query()->lowStock()->count());

        app(StockLedger::class)->record($this->product, StockMovementType::Adjustment, -2, $this->owner);

        $this->assertTrue($this->product->fresh()->isLowStock());
        $this->assertSame(1, Product::query()->lowStock()->count());
    }

    public function test_a_reorder_level_of_zero_never_counts_as_low(): void
    {
        $untracked = Product::factory()->create(['reorder_level' => 0]);

        $this->assertFalse($untracked->fresh()->isLowStock());

        // The lamp from setUp is low (0 on hand, reorder 5); the untracked one is not.
        $this->assertFalse(
            Product::query()->lowStock()->whereKey($untracked->getKey())->exists()
        );
    }

    public function test_low_stock_does_not_leak_across_businesses(): void
    {
        $other = Business::factory()->create();

        app(CurrentBusiness::class)->set($other);
        Product::factory()->create(['reorder_level' => 10]);

        app(CurrentBusiness::class)->set($this->business);

        // Only this business's lamp is low; the neighbour's product is not visible.
        $this->assertSame(1, Product::query()->lowStock()->count());
    }

    public function test_the_ledger_can_be_filtered_by_type(): void
    {
        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 10, $this->owner, 'Incoming delivery');
        app(StockLedger::class)->record($this->product, StockMovementType::Adjustment, -1, $this->owner, 'Broken unit');

        $this->actingAs($this->owner)
            ->get(route('stock.index', ['type' => 'adjustment']))
            ->assertOk()
            ->assertSee('Broken unit')
            ->assertDontSee('Incoming delivery');

        $this->actingAs($this->owner)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Incoming delivery')
            ->assertSee('Broken unit');
    }

    public function test_the_products_screen_shows_on_hand_and_low_stock(): void
    {
        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 3, $this->owner);

        $this->actingAs($this->owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('On hand')
            ->assertSee('Low');
    }

    public function test_opening_stock_is_a_receipt_with_no_actor(): void
    {
        $movement = app(StockLedger::class)
            ->record($this->product, StockMovementType::Receipt, 20);

        $this->assertNull($movement->user_id);
        $this->assertSame('System', $movement->user?->name ?? 'System');
    }
}
