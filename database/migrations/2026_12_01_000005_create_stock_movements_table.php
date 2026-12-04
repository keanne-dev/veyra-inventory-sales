<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The stock ledger: every quantity change, append-only.
     *
     * There is no `updated_at` and no quantity column on `products`, on purpose.
     * A product's on-hand count is `sum(quantity)` across its movements, so it
     * can never disagree with its own history.
     *
     * `quantity` is signed: a receipt is positive, a shrinkage adjustment is
     * negative. The sum is the answer, with no direction column to get wrong.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            /*
             * Nullable so seeded opening stock and system jobs don't need an
             * actor. Real movements recorded in the app always have one.
             */
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('type', 20);
            $table->integer('quantity');
            $table->string('note', 255)->nullable();

            // Append-only: created_at only, no updated_at.
            $table->timestamp('created_at')->useCurrent();

            // The two queries this table exists for: a product's history, and
            // the business-wide ledger feed.
            $table->index(['business_id', 'product_id']);
            $table->index(['business_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
