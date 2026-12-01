<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The product catalogue.
     *
     * Notable choices:
     * - Money is stored in minor units (`price_minor`), never as a float.
     * - There is intentionally no `quantity` column: stock will be derived
     *   from an append-only ledger, so a product can never show a quantity
     *   that contradicts its movement history.
     * - SKUs are unique per business, enforced by the database as well as by
     *   validation (the database is the backstop, not the first line).
     * - Soft deletes keep history intact: a deleted product may still be
     *   referenced by past sales.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();

            // Nullable: a product may be uncategorised.
            $table->foreignId('category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('name', 140);
            $table->string('sku', 60);
            $table->string('barcode', 64)->nullable();
            $table->text('description')->nullable();

            // Selling price and purchase cost, both in minor units.
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->unsignedBigInteger('cost_minor')->default(0);

            // Below this on-hand quantity the product counts as low stock.
            $table->unsignedInteger('reorder_level')->default(0);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'sku']);
            $table->index(['business_id', 'name']);
            $table->index(['business_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
