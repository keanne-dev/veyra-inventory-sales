<?php

namespace App\Enums;

/**
 * A person's role inside one business.
 *
 * Roles are stored as strings (not ints) so the database stays readable when
 * you inspect rows by hand, and so new roles can be added without renumbering
 * existing data. The ordering below is deliberate: each role can do everything
 * the roles beneath it can do, which `isAtLeast()` exposes.
 */
enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Staff = 'staff';

    /**
     * Human-readable name, used in UI copy and error messages.
     */
    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Manager => 'Manager',
            self::Staff => 'Staff',
        };
    }

    /**
     * Permission ladder. Bigger number = more authority.
     */
    public function level(): int
    {
        return match ($this) {
            self::Owner => 3,
            self::Manager => 2,
            self::Staff => 1,
        };
    }

    /**
     * Does this role grant at least the authority of `$role`?
     *
     * Examples:
     *   Manager->isAtLeast(Staff)   // true
     *   Staff->isAtLeast(Manager)   // false
     */
    public function isAtLeast(self $role): bool
    {
        return $this->level() >= $role->level();
    }

    /**
     * Managing products, suppliers and stock is manager work and above.
     * Staff record sales; they do not reshape the catalogue.
     */
    public function canManageCatalogue(): bool
    {
        return $this->isAtLeast(self::Manager);
    }

    /**
     * Team membership and business settings belong to the owner alone.
     * (Multi-owner businesses are not a thing in Veyra yet.)
     */
    public function canManageTeam(): bool
    {
        return $this === self::Owner;
    }

    /**
     * All roles, ordered from most to least authority. Handy for <select>.
     *
     * @return list<self>
     */
    public static function byAuthority(): array
    {
        return [self::Owner, self::Manager, self::Staff];
    }
}
