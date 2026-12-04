<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Suppliers end to end: who may write, what validation accepts, how search
 * and status filters behave, and that one business can never touch another's
 * directory.
 */
class SupplierTest extends TestCase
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

        app(CurrentBusiness::class)->set($this->business);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Metro Grocery Supply',
            'contact_name' => 'Ana Reyes',
            'email' => 'orders@metrogrocery.ph',
            'phone' => '+63 2 8123 4567',
            'address' => '14 Mabini St, Quezon City',
            'notes' => 'Delivers Tuesday and Friday mornings.',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_a_manager_can_create_a_supplier(): void
    {
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($manager, ['role' => Role::Manager->value]);

        $this->actingAs($manager)
            ->post(route('suppliers.store'), $this->validPayload([
                // Messy input is normalised before it is stored.
                'name' => '  Metro Grocery Supply  ',
                'email' => '  ORDERS@METROGROCERY.PH ',
            ]))
            ->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::withoutTenancy()->where('name', 'Metro Grocery Supply')->firstOrFail();

        $this->assertSame($this->business->id, $supplier->business_id);
        $this->assertSame('orders@metrogrocery.ph', $supplier->email);
        $this->assertTrue($supplier->is_active);
    }

    public function test_staff_cannot_create_a_supplier(): void
    {
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $this->business->members()->attach($staff, ['role' => Role::Staff->value]);

        $this->actingAs($staff)
            ->post(route('suppliers.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_names_only_need_to_be_unique_within_a_business(): void
    {
        $this->actingAs($this->owner)
            ->post(route('suppliers.store'), $this->validPayload());

        // Duplicate in the same business: rejected.
        $this->actingAs($this->owner)
            ->post(route('suppliers.store'), $this->validPayload())
            ->assertSessionHasErrors('name');

        // Same name in another business: allowed.
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        $this->actingAs($otherOwner)
            ->post(route('suppliers.store'), $this->validPayload())
            ->assertRedirect(route('suppliers.index'));

        $this->assertSame(2, Supplier::withoutTenancy()->where('name', 'Metro Grocery Supply')->count());
    }

    public function test_a_removed_suppliers_name_cannot_be_reused(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Metro Grocery Supply']);
        $supplier->delete();

        $this->actingAs($this->owner)
            ->post(route('suppliers.store'), $this->validPayload())
            ->assertSessionHasErrors('name');
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        $this->actingAs($this->owner)
            ->post(route('suppliers.store'), $this->validPayload(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_the_list_can_be_searched_and_filtered_by_status(): void
    {
        Supplier::factory()->create([
            'name' => 'Metro Grocery Supply',
            'contact_name' => 'Ana Reyes',
            'email' => 'orders@metrogrocery.ph',
        ]);
        Supplier::factory()->create(['name' => 'Northgate Office Supplies', 'contact_name' => 'Daniel Lim']);
        Supplier::factory()->inactive()->create(['name' => 'Valley Fresh Produce']);

        $this->actingAs($this->owner)
            ->get(route('suppliers.index', ['q' => 'metrogrocery']))
            ->assertOk()
            ->assertSee('Metro Grocery Supply')
            ->assertDontSee('Northgate Office Supplies');

        $this->actingAs($this->owner)
            ->get(route('suppliers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Valley Fresh Produce')
            ->assertDontSee('Metro Grocery Supply');
    }

    public function test_deleting_a_supplier_soft_deletes_it(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Metro Grocery Supply']);

        $this->actingAs($this->owner)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'));

        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $this->actingAs($this->owner)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('No suppliers yet');
    }

    public function test_another_businesses_supplier_is_not_reachable(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $other->members()->attach($otherOwner, ['role' => Role::Owner->value]);

        app(CurrentBusiness::class)->set($other);
        $otherSupplier = Supplier::factory()->create(['name' => 'Other Shop Supplier']);

        app(CurrentBusiness::class)->set($this->business);

        $this->actingAs($this->owner)
            ->get(route('suppliers.edit', $otherSupplier))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->delete(route('suppliers.destroy', $otherSupplier))
            ->assertNotFound();
    }
}
