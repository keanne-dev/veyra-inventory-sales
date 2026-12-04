<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A completed sale: the money side of a transaction.
     *
     * Line items live in `sale_items`, and the stock side lives in the ledger.
     * Keeping them in separate tables means neither can be rewritten by a
     * later product edit: every figure here is a snapshot of the moment.
     *
     * A sale is never deleted or updated after checkout. Voiding stamps
     * `voided_at` and restores stock through the ledger, so the original sale
     * and its reversal both remain visible.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            /*
             * `dateTime`, not `timestamp`. MySQL gives the first non-nullable
             * TIMESTAMP column an automatic ON UPDATE CURRENT_TIMESTAMP, which
             * would silently move `sold_at` to "now" every time the totals were
             * written. DATETIME stores exactly what it is given.
             */
            $table->dateTime('sold_at');

            // Money is integer minor units (centavos), summed from the items.
            $table->bigInteger('subtotal_minor')->default(0);
            $table->bigInteger('discount_minor')->default(0);
            $table->bigInteger('total_minor')->default(0);

            $table->string('note', 255)->nullable();
            $table->timestamp('voided_at')->nullable();

            $table->timestamps();

            // The two real queries: today's takings and the recent-sales feed.
            $table->index(['business_id', 'sold_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
