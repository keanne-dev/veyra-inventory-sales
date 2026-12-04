<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A purchase: stock arriving from a supplier.
     *
     * The money side (what was paid per unit) lives here and in
     * `purchase_items`; the stock side is written to the ledger by
     * PurchaseRecorder in the same transaction. Neither side stores a quantity
     * that could drift from the other.
     *
     * `supplier_name` is a snapshot. Suppliers are soft-deleted and may be
     * renamed, but an old purchase must still be able to say who it came from.
     */
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();

            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Snapshot of the supplier's name at receiving time.
            $table->string('supplier_name', 140);

            /*
             * dateTime, not timestamp: MySQL would otherwise attach an
             * automatic ON UPDATE CURRENT_TIMESTAMP to the first TIMESTAMP
             * column, silently moving the received date when totals are written.
             */
            $table->dateTime('received_at');

            $table->bigInteger('total_minor')->default(0);
            $table->string('note', 255)->nullable();

            // Voiding is a state change plus reversing ledger entries, never a
            // deletion, so the original receipt stays visible.
            $table->timestamp('voided_at')->nullable();

            $table->timestamps();

            // The two real queries: the recent-purchases feed and totals by date.
            $table->index(['business_id', 'received_at']);
            $table->index(['business_id', 'supplier_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
