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
        Schema::create('instructor_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->index()->constrained('instructors')->restrictOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('earned_cents')->default(0);
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->unsignedBigInteger('refunded_cents')->default(0);
            $table->unsignedBigInteger('recoverable_cents')->default(0);
            $table->unsignedBigInteger('available_cents')->default(0);
            $table->unsignedBigInteger('locked_cents')->default(0);
            $table->dateTime('last_activity_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['instructor_id', 'currency']);
            $table->index(['instructor_id', 'currency', 'available_cents']);
            $table->index(['currency', 'available_cents']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instructor_balances');
    }
};
