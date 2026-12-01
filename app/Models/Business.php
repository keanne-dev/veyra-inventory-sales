<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * The tenant every other domain record hangs off.
 *
 * Deliberately *not* using the BelongsToBusiness trait: a business is the root
 * of the tenant tree, not a child of it.
 */
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'currency',
        'timezone',
    ];

    protected static function booted(): void
    {
        // Humans should never have to think about slugs, and two businesses
        // could legitimately share a name, so generate a unique one on create.
        static::creating(function (Business $business): void {
            if (blank($business->slug)) {
                $business->slug = static::uniqueSlug($business->name);
            }
        });
    }

    /**
     * Build a URL-safe slug that no other business already owns.
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'business';
        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Everyone with access to this business, including their role.
     *
     * @return BelongsToMany<User, $this, Membership>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The person who created the business. Owner is unique in practice, but
     * this returns a relation so it can be eager loaded.
     *
     * @return BelongsToMany<User, $this, Membership>
     */
    public function owners(): BelongsToMany
    {
        return $this->members()->wherePivot('role', Role::Owner->value);
    }

    /**
     * What role (if any) does this user have here?
     *
     * Returns null for non-members rather than throwing, because "not a member"
     * is a normal answer that callers handle with a redirect, not an error.
     */
    public function roleOf(User $user): ?Role
    {
        $membership = $this->members()
            ->whereKey($user->getKey())
            ->first();

        return $membership?->pivot?->role;
    }

    public function hasMember(User $user): bool
    {
        return $this->roleOf($user) !== null;
    }
}
