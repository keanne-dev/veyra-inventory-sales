<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * The `business_user` row, as an object.
 *
 * Using a pivot model (rather than plain `->withPivot()`) is what lets `role`
 * be cast to the Role enum once, so every caller gets `$membership->role` as
 * an enum instead of a loose string.
 */
class Membership extends Pivot
{
    /** The table is not named `business_membership`. */
    protected $table = 'business_user';

    /**
     * Pivot defaults to a composite key with no incrementing id. This table
     * has a real auto-incrementing id, so tell Eloquent the truth.
     */
    public $incrementing = true;

    protected $keyType = 'int';

    protected $casts = [
        'role' => Role::class,
    ];
}
