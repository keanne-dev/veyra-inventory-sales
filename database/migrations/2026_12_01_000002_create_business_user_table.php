<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membership: which user belongs to which business, and in what role.
     *
     * A pivot table (rather than `businesses.owner_id`) because a business can
     * have many members and a user can belong to many businesses. The unique
     * constraint makes "one membership per person per business" a database
     * guarantee instead of an application convention.
     */
    public function up(): void
    {
        Schema::create('business_user', function (Blueprint $table) {
            $table->id();

            // Deleting a business removes its memberships; deleting a user
            // removes theirs. Neither leaves orphan rows behind.
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('role', 20)->default(Role::Staff->value);

            $table->timestamps();

            $table->unique(['business_id', 'user_id']);

            // "Which businesses am I in?" is the query this table exists for.
            $table->index(['user_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_user');
    }
};
