<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Business;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\Money;
use App\Support\SaleRecorder;
use App\Support\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sales are the point where money and stock meet, so these tests cover the
 * whole transaction: totals, snapshots, deduction, rollback, voiding and
 * tenant isolation.
 */
class SaleTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = Business::factory()->create(['name' => 'Corner Shop', 'currency' => 'PHP']);
        $this->owner = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($this->owner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($this->business);

        $this->product = Product::factory()->create([
            'name' => 'Desk lamp',
            'sku' => 'LAMP-001',
            'price_minor' => 95_00,
            'cost_minor' => 50_00,
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        app(StockLedger::class)->record($this->product, StockMovementType::Receipt, 20, $this->owner);
    }

    public function test_a_staff_member_can_record_a_sale(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->post(route('sales.store'), [
                'items' => [$this->product->getKey() => '3'],
                'note' => 'Walk-in',
            ])
            ->assertRedirect();

        $sale = Sale::query()->sole();

        $this->assertSame(3 * 95_00, $sale->total_minor);
        $this->assertSame(3 * 95_00, $sale->subtotal_minor);
        $this->assertSame('Walk-in', $sale->note);
        $this->assertSame($staff->getKey(), $sale->user_id);
        $this->assertSame(3, $sale->items()->sole()->quantity);
        $this->assertSame(17, $this->product->fresh()->onHand());

        $movement = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::Sale, $movement->type);
        $this->assertSame(-3, $movement->quantity);
    }

    public function test_a_sale_keeps_the_time_it_was_sold(): void
    {
        $soldAt = now()->subHours(3);

        $sale = app(SaleRecorder::class)->record(
            actor: $this->owner,
            quantities: [$this->product->getKey() => 1],
            soldAt: $soldAt,
        );

        // Compare to the second: database columns do not store microseconds.
        $this->assertSame(
            $soldAt->format('Y-m-d H:i:s'),
            $sale->fresh()->sold_at->format('Y-m-d H:i:s'),
        );
    }

    public function test_a_sale_without_items_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('sales.store'), ['items' => []])
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(20, $this->product->fresh()->onHand());
    }

    public function test_a_sale_cannot_exceed_available_stock(): void
    {
        $this->actingAs($this->owner)
            ->post(route('sales.store'), [
                'items' => [$this->product->getKey() => '21'],
            ])
            ->assertSessionHasErrors('items.'.$this->product->getKey());

        // The whole transaction rolled back: no sale, no partial deduction.
        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(20, $this->product->fresh()->onHand());
    }

    public function test_an_inactive_product_cannot_be_sold(): void
    {
        $this->product->update(['is_active' => false]);

        $this->actingAs($this->owner)
            ->post(route('sales.store'), [
                'items' => [$this->product->getKey() => '1'],
            ])
            ->assertSessionHasErrors('items.'.$this->product->getKey());

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(20, $this->product->fresh()->onHand());
    }

    public function test_another_businesses_product_cannot_be_sold(): void
    {
        $other = Business::factory()->create();
        app(CurrentBusiness::class)->set($other);
        $otherProduct = Product::factory()->create();

        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->post(route('sales.store'), [
                'items' => [$otherProduct->getKey() => '1'],
            ])
            ->assertSessionHasErrors('items.'.$otherProduct->getKey());

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_prices_and_costs_are_snapshotted_at_sale_time(): void
    {
        app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->product->update(['price_minor' => 120_00, 'cost_minor' => 70_00]);

        $item = Sale::query()->sole()->items()->sole();

        $this->assertSame(95_00, $item->unit_price_minor);
        $this->assertSame(50_00, $item->unit_cost_minor);
        $this->assertSame(2 * 95_00, $item->line_total_minor);
        $this->assertSame(2 * (95_00 - 50_00), $item->marginMinor());
    }

    public function test_a_manager_can_void_a_sale_and_stock_returns(): void
    {
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($manager, ['role' => Role::Manager->value]);

        $sale = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 4]);
        $this->assertSame(16, $this->product->fresh()->onHand());

        $this->actingAs($manager)
            ->post(route('sales.void', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $sale->refresh();

        $this->assertTrue($sale->isVoided());
        $this->assertSame(20, $this->product->fresh()->onHand());

        $movement = StockMovement::query()->latest('id')->firstOrFail();
        $this->assertSame(StockMovementType::SaleVoid, $movement->type);
        $this->assertSame(4, $movement->quantity);
    }

    public function test_staff_cannot_void_a_sale(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $sale = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->actingAs($staff)
            ->post(route('sales.void', $sale))
            ->assertForbidden();

        $this->assertFalse($sale->fresh()->isVoided());
        $this->assertSame(18, $this->product->fresh()->onHand());
    }

    public function test_a_sale_cannot_be_voided_twice(): void
    {
        $sale = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);
        app(SaleRecorder::class)->void($sale, $this->owner);

        $movementsAfterFirstVoid = StockMovement::query()->count();

        $this->actingAs($this->owner)
            ->post(route('sales.void', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertSame($movementsAfterFirstVoid, StockMovement::query()->count());
        $this->assertSame(20, $this->product->fresh()->onHand());
    }

    public function test_another_businesses_sale_is_not_visible(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($other);
        $otherProduct = Product::factory()->create(['price_minor' => 1000, 'cost_minor' => 500]);
        app(StockLedger::class)->record($otherProduct, StockMovementType::Receipt, 5, $otherOwner);
        $otherSale = app(SaleRecorder::class)->record($otherOwner, [$otherProduct->getKey() => 1]);

        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->get(route('sales.show', $otherSale))
            ->assertNotFound();
    }

    public function test_the_sales_list_shows_totals_and_status(): void
    {
        $sale = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->actingAs($this->owner)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->reference())
            ->assertSee(Money::format(2 * 95_00, 'PHP'))
            ->assertSee('Recorded');
    }

    public function test_the_sales_list_can_be_filtered_by_status(): void
    {
        $voided = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 1]);
        app(SaleRecorder::class)->void($voided, $this->owner);

        $recorded = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->actingAs($this->owner)
            ->get(route('sales.index', ['status' => 'voided']))
            ->assertOk()
            ->assertSee($voided->reference())
            ->assertDontSee($recorded->reference());

        $this->actingAs($this->owner)
            ->get(route('sales.index', ['status' => 'recorded']))
            ->assertOk()
            ->assertSee($recorded->reference())
            ->assertDontSee($voided->reference());
    }

    public function test_the_dashboard_reports_todays_revenue(): void
    {
        app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(Money::format(2 * 95_00, 'PHP'))
            ->assertSee('1 sale today');
    }

    public function test_voided_sales_do_not_count_as_revenue(): void
    {
        $sale = app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);
        app(SaleRecorder::class)->void($sale, $this->owner);

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No sales recorded yet');
    }

    public function test_sales_appear_in_the_stock_ledger(): void
    {
        app(SaleRecorder::class)->record($this->owner, [$this->product->getKey() => 2]);

        $this->actingAs($this->owner)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Sale')
            ->assertSee('−2', false);
    }
}
