<?php

use App\Enums\RefundStatus;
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
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_payment_id')->index()->constrained('subscription_payments')->restrictOnDelete();
            $table->foreignId('subscription_id')->index()->constrained('subscriptions')->restrictOnDelete();
            $table->foreignId('student_id')->index()->constrained('students')->restrictOnDelete();
            $table->string('provider_refund_id')->nullable()->unique();
            $table->string('provider_idempotency_key')->nullable()->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('status')->default(RefundStatus::Pending)->index();
            $table->string('reason')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['subscription_payment_id', 'status']);
            $table->index(['status', 'refunded_at']);
            $table->index(['currency', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
