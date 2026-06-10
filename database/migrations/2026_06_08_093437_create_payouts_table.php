<?php

use App\Enums\PayoutStatus;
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
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->index()->constrained('instructors')->restrictOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_cents');
            $table->string('status')->default(PayoutStatus::Pending)->index();
            $table->string('provider_transfer_id')->nullable()->unique();
            $table->string('provider_idempotency_key')->nullable()->unique();
            $table->dateTime('locked_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('failed_at')->nullable();
            $table->timestamps();

            $table->index(['instructor_id', 'status']);
            $table->index(['instructor_id', 'currency', 'status']);
            $table->index(['status', 'created_at']);
            $table->index(['currency', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
