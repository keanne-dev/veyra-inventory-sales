<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One line of a purchase, with the product's details copied in.
     *
     * `product_name`, `sku` and `unit_cost_minor` are snapshots, not lookups.
     * Renaming a product or receiving a later delivery at a different cost
     * must not rewrite what an earlier purchase actually cost.
     *
     * `product_id` is nullable on delete so a hard-deleted product leaves the
     * money history intact, while soft deletes keep the row linked.
     */
    public function up(): void
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            $table->string('product_name');
            $table->string('sku', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->bigInteger('unit_cost_minor');
            $table->bigInteger('line_total_minor');

            $table->timestamps();

            $table->index('purchase_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
