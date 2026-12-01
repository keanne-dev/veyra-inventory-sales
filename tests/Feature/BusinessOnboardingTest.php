<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Onboarding is the bridge between "registered" and "has a workspace". These
 * tests cover the whole path: the form renders, the transaction attributes
 * ownership, the new business becomes current, and the user cannot accidentally
 * create a second business they have no way to switch back from.
 */
class BusinessOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('business.create'))->assertRedirect(route('login'));
    }

    public function test_a_fresh_account_sees_the_form(): void
    {
        $this->actingAs($this->user())
            ->get(route('business.create'))
            ->assertOk()
            ->assertSee('Create your business')
            ->assertSee('Philippine peso');
    }

    public function test_creating_a_business_makes_the_user_its_owner(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->post(route('business.store'), [
                'name' => 'Corner Shop',
                'currency' => 'PHP',
                'timezone' => 'Asia/Manila',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('business_id');

        $business = Business::where('name', 'Corner Shop')->firstOrFail();

        $this->assertSame(Role::Owner, $business->roleOf($user));
        $this->assertSame('PHP', $business->currency);
        $this->assertSame('Asia/Manila', $business->timezone);

        // The dashboard now resolves the tenant and names it.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Corner Shop');
    }

    public function test_the_new_business_unlocks_the_catalogue_immediately(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('business.store'), [
            'name' => 'Corner Shop',
            'currency' => 'PHP',
            'timezone' => 'Asia/Manila',
        ]);

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('No products yet');
    }

    public function test_the_name_currency_and_timezone_are_validated(): void
    {
        $this->actingAs($this->user())
            ->post(route('business.store'), [
                'name' => '',
                'currency' => 'XXX',
                'timezone' => 'Mars/Olympus',
            ])
            ->assertSessionHasErrors(['name', 'currency', 'timezone']);

        $this->assertSame(0, Business::count());
    }

    public function test_a_name_only_needs_to_be_unique_as_a_slug(): void
    {
        $first = $this->user();
        $second = $this->user();

        $this->actingAs($first)->post(route('business.store'), [
            'name' => 'Corner Shop',
            'currency' => 'PHP',
            'timezone' => 'Asia/Manila',
        ]);

        $this->actingAs($second)->post(route('business.store'), [
            'name' => 'Corner Shop',
            'currency' => 'USD',
            'timezone' => 'UTC',
        ]);

        $slugs = Business::orderBy('id')->pluck('slug')->all();

        $this->assertSame(['corner-shop', 'corner-shop-2'], $slugs);
    }

    public function test_a_member_is_redirected_instead_of_creating_a_second_business(): void
    {
        $user = $this->user();
        $existing = Business::factory()->create();
        $existing->members()->attach($user, ['role' => Role::Owner->value]);

        $this->actingAs($user)
            ->get(route('business.create'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->post(route('business.store'), [
                'name' => 'Another Shop',
                'currency' => 'PHP',
                'timezone' => 'Asia/Manila',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(1, Business::count());
    }

    public function test_domain_routes_send_a_businessless_user_to_onboarding(): void
    {
        $this->actingAs($this->user())
            ->get(route('products.index'))
            ->assertRedirect(route('business.create'));
    }
}
