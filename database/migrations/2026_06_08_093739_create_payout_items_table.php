<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->index()->constrained('payouts')->restrictOnDelete();
            $table->foreignId('instructor_ledger_entry_id')->constrained('instructor_ledger_entries')->restrictOnDelete()->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->timestamps();

            $table->index(['payout_id', 'currency']);
            $table->index(['currency', 'amount_cents']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payout_items');
    }
};
