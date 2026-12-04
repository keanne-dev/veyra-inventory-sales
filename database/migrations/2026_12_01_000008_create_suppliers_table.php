<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who the business buys from.
     *
     * Suppliers are tenant data, so they carry `business_id` and are protected
     * by the BusinessScope. Names are unique per business rather than globally:
     * two shops may both buy from "Metro Grocery Supply".
     *
     * Soft deletes are deliberate. A supplier that is no longer used should
     * disappear from the picker, but a purchase from last year must still be
     * able to show who it came from.
     */
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();

            $table->string('name', 140);
            $table->string('contact_name', 120)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('notes')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            // The unique index intentionally includes soft-deleted rows, so a
            // removed supplier's name cannot silently be reused by another.
            $table->unique(['business_id', 'name']);
            $table->index(['business_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
