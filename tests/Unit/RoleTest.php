<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

/**
 * The role ladder is the basis of every authorization decision, so it is
 * tested in isolation — no database, no framework boot.
 */
class RoleTest extends TestCase
{
    public function test_each_role_has_a_readable_label(): void
    {
        $this->assertSame('Owner', Role::Owner->label());
        $this->assertSame('Manager', Role::Manager->label());
        $this->assertSame('Staff', Role::Staff->label());
    }

    public function test_roles_are_ordered_by_authority(): void
    {
        $this->assertSame(3, Role::Owner->level());
        $this->assertSame(2, Role::Manager->level());
        $this->assertSame(1, Role::Staff->level());
    }

    public function test_a_role_covers_everything_below_it(): void
    {
        $this->assertTrue(Role::Owner->isAtLeast(Role::Staff));
        $this->assertTrue(Role::Manager->isAtLeast(Role::Staff));
        $this->assertTrue(Role::Owner->isAtLeast(Role::Owner));

        $this->assertFalse(Role::Staff->isAtLeast(Role::Manager));
        $this->assertFalse(Role::Manager->isAtLeast(Role::Owner));
    }

    public function test_catalogue_management_starts_at_manager(): void
    {
        $this->assertTrue(Role::Owner->canManageCatalogue());
        $this->assertTrue(Role::Manager->canManageCatalogue());
        $this->assertFalse(Role::Staff->canManageCatalogue());
    }

    public function test_only_the_owner_manages_the_team(): void
    {
        $this->assertTrue(Role::Owner->canManageTeam());
        $this->assertFalse(Role::Manager->canManageTeam());
        $this->assertFalse(Role::Staff->canManageTeam());
    }
}
