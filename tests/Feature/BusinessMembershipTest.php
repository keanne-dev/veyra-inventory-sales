<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_businesses_get_a_unique_slug_from_their_name(): void
    {
        $first = Business::create(['name' => 'Corner Shop']);
        $second = Business::create(['name' => 'Corner Shop']);

        $this->assertSame('corner-shop', $first->slug);
        $this->assertSame('corner-shop-2', $second->slug);
    }

    public function test_a_member_has_a_role_casted_to_the_enum(): void
    {
        $business = Business::factory()->create();
        $user = User::factory()->create();

        $business->members()->attach($user, ['role' => Role::Manager->value]);

        $this->assertSame(Role::Manager, $business->roleOf($user));
        $this->assertSame(Role::Manager, $user->roleIn($business));
        $this->assertTrue($user->hasRoleIn($business, Role::Manager));
        $this->assertTrue($user->hasRoleIn($business, [Role::Owner, Role::Manager]));
        $this->assertFalse($user->hasRoleIn($business, Role::Owner));
        $this->assertTrue($user->holdsAtLeast($business, Role::Staff));
        $this->assertFalse($user->holdsAtLeast($business, Role::Owner));
    }

    public function test_a_non_member_has_no_role(): void
    {
        $business = Business::factory()->create();
        $outsider = User::factory()->create();

        $this->assertNull($business->roleOf($outsider));
        $this->assertFalse($business->hasMember($outsider));
        $this->assertFalse($outsider->hasRoleIn($business, Role::Staff));
    }

    public function test_the_middleware_resolves_the_users_business_for_the_request(): void
    {
        $business = Business::factory()->create(['name' => 'Corner Shop']);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $business->members()->attach($user, ['role' => Role::Owner->value]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Corner Shop')
            ->assertSessionHas('business_id', $business->id);
    }

    public function test_a_user_without_a_business_sees_the_onboarding_state(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('No business yet')
            ->assertSessionMissing('business_id');
    }

    public function test_a_stale_session_value_cannot_reach_another_business(): void
    {
        $mine = Business::factory()->create(['name' => 'Mine']);
        $theirs = Business::factory()->create(['name' => 'Theirs']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $mine->members()->attach($user, ['role' => Role::Owner->value]);

        // A forged or outdated session must be ignored, not trusted.
        $this->actingAs($user)
            ->withSession(['business_id' => $theirs->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Mine')
            ->assertDontSee('Theirs')
            ->assertSessionHas('business_id', $mine->id);
    }

    public function test_the_seeder_creates_an_owned_demo_business(): void
    {
        $this->seed();

        $demo = User::where('email', 'demo@veyra.app')->firstOrFail();
        $business = Business::where('slug', 'demo-store')->firstOrFail();

        $this->assertSame(Role::Owner, $business->roleOf($demo));
        $this->assertSame('PHP', $business->currency);

        // The seeded catalogue is what makes the demo worth opening: enough
        // products to paginate, spread across several categories.
        $this->assertGreaterThanOrEqual(60, Product::withoutTenancy()->where('business_id', $business->id)->count());
        $this->assertGreaterThanOrEqual(6, Category::withoutTenancy()->where('business_id', $business->id)->count());

        // Prices are stored as centavos, never pesos-as-floats.
        $price = Product::withoutTenancy()->where('sku', 'RICE-JAS-5K')->value('price_minor');
        $this->assertSame(27900, $price);
    }

    public function test_seeding_twice_does_not_duplicate_the_catalogue(): void
    {
        $this->seed();

        $first = Product::withoutTenancy()->count();
        $this->seed();

        $this->assertSame($first, Product::withoutTenancy()->count());
    }
}
