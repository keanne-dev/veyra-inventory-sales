<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\Money;
use App\Support\PurchaseRecorder;
use App\Support\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Purchase receiving end to end: totals, cost updates, stock, voiding,
 * permissions, filters and tenant isolation.
 */
class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private Supplier $supplier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['name' => 'Corner Shop', 'currency' => 'PHP']);
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($this->owner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($this->business);

        $this->supplier = Supplier::factory()->create(['name' => 'Metro Grocery Supply']);

        $this->product = Product::factory()->create([
            'name' => 'Jasmine rice 5kg',
            'sku' => 'RICE-JAS-5K',
            'price_minor' => 280_00,
            'cost_minor' => 220_00,
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 10, $this->owner);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'supplier_id' => $this->supplier->id,
            'items' => [
                $this->product->id => ['quantity' => '5', 'cost' => '12.50'],
            ],
            'note' => 'Tuesday delivery',
        ], $overrides);
    }

    public function test_a_manager_can_receive_a_purchase(): void
    {
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($manager, ['role' => Role::Manager->value]);

        $this->actingAs($manager)
            ->post(route('purchases.store'), $this->payload())
            ->assertRedirect();

        $purchase = Purchase::query()->sole();

        $this->assertSame($this->supplier->id, $purchase->supplier_id);
        $this->assertSame('Metro Grocery Supply', $purchase->supplier_name);
        $this->assertSame($manager->id, $purchase->user_id);
        $this->assertSame(5 * 12_50, $purchase->total_minor);
        $this->assertSame('Tuesday delivery', $purchase->note);

        $item = $purchase->items()->sole();
        $this->assertSame('Jasmine rice 5kg', $item->product_name);
        $this->assertSame('RICE-JAS-5K', $item->sku);
        $this->assertSame(5, $item->quantity);
        $this->assertSame(12_50, $item->unit_cost_minor);
        $this->assertSame(5 * 12_50, $item->line_total_minor);

        // Stock arrives and the latest cost becomes the product's cost.
        $this->assertSame(15, $this->product->fresh()->onHand());
        $this->assertSame(12_50, $this->product->fresh()->cost_minor);

        $movement = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::Receipt, $movement->type);
        $this->assertSame(5, $movement->quantity);
        $this->assertStringContainsString($purchase->reference(), $movement->note);
    }

    public function test_staff_cannot_receive_a_purchase(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->post(route('purchases.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Purchase::query()->count());
        $this->assertSame(10, $this->product->fresh()->onHand());
    }

    public function test_rows_without_a_quantity_are_ignored(): void
    {
        $other = Product::factory()->create(['cost_minor' => 50_00]);

        $payload = $this->payload();
        $payload['items'][$other->id] = ['quantity' => '0', 'cost' => '50.00'];

        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $payload)
            ->assertRedirect();

        $purchase = Purchase::query()->sole();

        $this->assertSame(1, $purchase->items()->count());
        $this->assertSame(0, $other->fresh()->onHand());
        $this->assertSame(50_00, $other->fresh()->cost_minor);
    }

    public function test_a_purchase_without_items_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $this->payload(['items' => []]))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Purchase::query()->count());
        $this->assertSame(10, $this->product->fresh()->onHand());
    }

    public function test_a_cost_with_more_than_two_decimals_is_rejected(): void
    {
        $payload = $this->payload();
        $payload['items'][$this->product->id]['cost'] = '12.345';

        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $payload)
            ->assertSessionHasErrors('items.'.$this->product->id.'.cost');

        $this->assertSame(0, Purchase::query()->count());
        $this->assertSame(10, $this->product->fresh()->onHand());
    }

    public function test_an_inactive_product_cannot_be_received(): void
    {
        $this->product->update(['is_active' => false]);

        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $this->payload())
            ->assertSessionHasErrors('items.'.$this->product->id.'.quantity');

        $this->assertSame(0, Purchase::query()->count());
        $this->assertSame(10, $this->product->fresh()->onHand());
    }

    public function test_another_businesses_supplier_or_product_cannot_be_used(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($other);
        $otherSupplier = Supplier::factory()->create();
        $otherProduct = Product::factory()->create();
        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $this->payload(['supplier_id' => $otherSupplier->id]))
            ->assertSessionHasErrors('supplier_id');

        $payload = $this->payload();
        $payload['items'] = [$otherProduct->id => ['quantity' => '1', 'cost' => '10.00']];

        $this->actingAs($this->owner)
            ->post(route('purchases.store'), $payload)
            ->assertSessionHasErrors('items.'.$otherProduct->id.'.quantity');

        $this->assertSame(0, Purchase::query()->count());
    }

    public function test_line_details_are_snapshotted_at_receiving_time(): void
    {
        app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 2, 'unit_cost_minor' => 21_00]],
        );

        $this->product->update(['name' => 'Renamed rice', 'sku' => 'RICE-NEW', 'cost_minor' => 99_00]);

        $item = Purchase::query()->sole()->items()->sole();

        $this->assertSame('Jasmine rice 5kg', $item->product_name);
        $this->assertSame('RICE-JAS-5K', $item->sku);
        $this->assertSame(21_00, $item->unit_cost_minor);
    }

    public function test_a_manager_can_void_a_purchase_and_stock_is_removed(): void
    {
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($manager, ['role' => Role::Manager->value]);

        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 4, 'unit_cost_minor' => 21_00]],
        );

        $this->assertSame(14, $this->product->fresh()->onHand());

        $this->actingAs($manager)
            ->post(route('purchases.void', $purchase))
            ->assertRedirect(route('purchases.show', $purchase));

        $purchase->refresh();

        $this->assertTrue($purchase->isVoided());
        $this->assertSame(10, $this->product->fresh()->onHand());

        $movement = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::PurchaseVoid, $movement->type);
        $this->assertSame(-4, $movement->quantity);
    }

    public function test_a_purchase_cannot_be_voided_once_its_stock_is_sold(): void
    {
        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 5, 'unit_cost_minor' => 21_00]],
        );

        // Only 4 of the 5 received units are still on hand.
        app(StockLedger::class)->record($this->product, StockMovementType::Adjustment, -11, $this->owner);

        $this->actingAs($this->owner)
            ->post(route('purchases.void', $purchase))
            ->assertSessionHasErrors('purchase');

        $this->assertFalse($purchase->fresh()->isVoided());
        $this->assertSame(4, $this->product->fresh()->onHand());
    }

    public function test_staff_cannot_void_a_purchase(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 2, 'unit_cost_minor' => 21_00]],
        );

        $this->actingAs($staff)
            ->post(route('purchases.void', $purchase))
            ->assertForbidden();

        $this->assertFalse($purchase->fresh()->isVoided());
        $this->assertSame(12, $this->product->fresh()->onHand());
    }

    public function test_another_businesses_purchase_is_not_reachable(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($other);
        $otherSupplier = Supplier::factory()->create();
        $otherProduct = Product::factory()->create();
        $otherPurchase = app(PurchaseRecorder::class)->record(
            actor: $otherOwner,
            supplier: $otherSupplier,
            lines: [$otherProduct->id => ['quantity' => 1, 'unit_cost_minor' => 10_00]],
        );

        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->get(route('purchases.show', $otherPurchase))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->post(route('purchases.void', $otherPurchase))
            ->assertNotFound();
    }

    public function test_the_purchase_list_can_be_filtered_by_status_and_supplier(): void
    {
        $secondSupplier = Supplier::factory()->create(['name' => 'Highland Beverage Trading']);

        $recorded = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 2, 'unit_cost_minor' => 21_00]],
        );

        $voided = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $secondSupplier,
            lines: [$this->product->id => ['quantity' => 1, 'unit_cost_minor' => 21_00]],
        );
        app(PurchaseRecorder::class)->void($voided, $this->owner);

        $this->actingAs($this->owner)
            ->get(route('purchases.index', ['status' => 'voided']))
            ->assertOk()
            ->assertSee($voided->reference())
            ->assertDontSee($recorded->reference());

        $this->actingAs($this->owner)
            ->get(route('purchases.index', ['supplier' => $this->supplier->id]))
            ->assertOk()
            ->assertSee($recorded->reference())
            ->assertDontSee($voided->reference());
    }

    public function test_the_receipt_shows_the_supplier_total_and_status(): void
    {
        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 2, 'unit_cost_minor' => 21_00]],
        );

        $this->actingAs($this->owner)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee($purchase->reference())
            ->assertSee('Metro Grocery Supply')
            ->assertSee(Money::format(2 * 21_00, 'PHP'))
            ->assertSee('Recorded');
    }

    public function test_purchases_and_their_voids_appear_in_the_stock_ledger(): void
    {
        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 3, 'unit_cost_minor' => 21_00]],
        );
        app(PurchaseRecorder::class)->void($purchase, $this->owner);

        $this->actingAs($this->owner)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Received')
            ->assertSee('Purchase voided')
            ->assertSee('+3', false)
            ->assertSee('−3', false);
    }

    public function test_a_receipt_still_renders_after_its_supplier_is_removed(): void
    {
        $purchase = app(PurchaseRecorder::class)->record(
            actor: $this->owner,
            supplier: $this->supplier,
            lines: [$this->product->id => ['quantity' => 1, 'unit_cost_minor' => 21_00]],
        );

        $this->supplier->delete();

        $this->actingAs($this->owner)
            ->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee('Metro Grocery Supply')
            ->assertSee('removed from the directory')
            ->assertDontSee('View supplier');
    }
}
