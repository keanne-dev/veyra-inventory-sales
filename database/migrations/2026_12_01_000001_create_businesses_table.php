<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A business is the tenant: every product, sale and stock movement will
     * belong to exactly one row here, and users reach that data through
     * membership in `business_user`.
     *
     * `slug` is generated from the name (see Business::booted) and is what
     * URLs will use later, so it must be unique.
     */
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();

            /*
             * Currency and timezone live on the business, not the user, because
             * a person might own shops in different countries. Money is stored
             * in minor units throughout the app; this is the unit of those
             * integers.
             */
            $table->char('currency', 3)->default('PHP');
            $table->string('timezone', 64)->default('UTC');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
