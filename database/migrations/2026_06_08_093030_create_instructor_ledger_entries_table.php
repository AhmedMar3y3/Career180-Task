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
        Schema::create('instructor_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->index()->constrained('instructors')->restrictOnDelete();
            $table->foreignId('subscription_id')->index()->constrained('subscriptions')->restrictOnDelete();
            $table->foreignId('subscription_payment_id')->index()->constrained('subscription_payments')->restrictOnDelete();
            $table->foreignId('course_id')->nullable()->index()->constrained('courses')->restrictOnDelete();
            $table->string('type')->index();
            $table->string('direction')->index();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->dateTime('earned_from')->nullable();
            $table->dateTime('earned_to')->nullable();
            $table->string('description')->nullable();
            $table->string('idempotency_key')->unique();
            $table->timestamps();

            $table->index(['instructor_id', 'currency']);
            $table->index(['instructor_id', 'currency', 'type']);
            $table->index(['instructor_id', 'currency', 'direction']);
            $table->index(['instructor_id', 'created_at']);
            $table->index(['earned_from', 'earned_to']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instructor_ledger_entries');
    }
};
