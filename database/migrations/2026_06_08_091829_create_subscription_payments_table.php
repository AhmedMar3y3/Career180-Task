<?php

use App\Enums\SubscriptionPaymentStatus;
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
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->index()->constrained('subscriptions')->restrictOnDelete();
            $table->foreignId('student_id')->index()->constrained('students')->restrictOnDelete();
            $table->string('provider_payment_id')->unique()->nullable();
            $table->string('provider_idempotency_key')->unique()->nullable();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->unsignedSmallInteger('platform_fee_bps');
            $table->unsignedBigInteger('platform_fee_cents');
            $table->unsignedBigInteger('instructor_share_cents');
            $table->unsignedBigInteger('allocation_remainder_cents')->default(0);
            $table->string('status')->default(SubscriptionPaymentStatus::Pending)->index();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'status']);
            $table->index(['status', 'paid_at']);
            $table->index(['currency', 'status']);
            $table->index(['currency', 'paid_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
