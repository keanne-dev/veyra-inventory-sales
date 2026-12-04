<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One line of a sale, with the product's details copied in.
     *
     * `product_name`, `sku`, `unit_price_minor` and `unit_cost_minor` are
     * snapshots, not lookups. If the product is renamed or repriced tomorrow,
     * yesterday's receipt and profit must not change with it.
     *
     * `product_id` is nullable on delete so a hard-deleted product leaves the
     * money history intact, while soft deletes keep the row linked.
     */
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            $table->string('product_name');
            $table->string('sku', 100)->nullable();

            $table->unsignedInteger('quantity');
            $table->bigInteger('unit_price_minor');
            $table->bigInteger('unit_cost_minor');
            $table->bigInteger('line_total_minor');

            $table->timestamps();

            $table->index('sale_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
