<?php

use App\Enums\PaymentProviderAttemptStatus;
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
        Schema::create('payment_provider_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_id')->index()->constrained('payouts')->restrictOnDelete();
            $table->string('provider_idempotency_key')->unique();
            $table->string('provider_transfer_id')->nullable()->index();
            $table->string('status')->default(PaymentProviderAttemptStatus::Pending)->index();
            $table->json('request_payload');
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('attempted_at')->index();
            $table->timestamps();

            $table->index(['payout_id', 'status']);
            $table->index(['provider_transfer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_provider_attempts');
    }
};
