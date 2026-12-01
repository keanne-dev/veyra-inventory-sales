<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\CurrentBusiness;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Every business this person belongs to, with their role on the pivot.
     *
     * @return BelongsToMany<Business, $this, Membership>
     */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class)
            ->using(Membership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The business resolved for this request.
     *
     * Null only when the user has not joined or created a business yet, which
     * registration deliberately allows: the dashboard offers to create one.
     */
    public function currentBusiness(): ?Business
    {
        return app(CurrentBusiness::class)->get();
    }

    /**
     * This user's role in a specific business, or null if they are not a member.
     */
    public function roleIn(Business $business): ?Role
    {
        return $business->roleOf($this);
    }

    /**
     * Authorization helper used by policies and controllers.
     *
     * Accepts one role or several: $user->hasRoleIn($business, [Role::Owner, Role::Manager]).
     */
    public function hasRoleIn(Business $business, Role|array $roles): bool
    {
        $role = $this->roleIn($business);

        if ($role === null) {
            return false;
        }

        // `(array) $role` cannot be used here: casting an enum yields its
        // internal case data, not a one-element list.
        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array($role, $allowed, true);
    }

    /**
     * Does this user have at least the authority of the given role here?
     * Ownership implies management rights, so this is usually what you want.
     */
    public function holdsAtLeast(Business $business, Role $role): bool
    {
        return $this->roleIn($business)?->isAtLeast($role) ?? false;
    }
}
