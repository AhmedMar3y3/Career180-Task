<?php

namespace Database\Seeders;

use App\Enums\RefundStatus;
use App\Models\Refund;
use App\Models\SubscriptionPayment;
use App\Services\RefundAllocationService;
use Illuminate\Database\Seeder;

class RefundSeeder extends Seeder
{
    public function run(RefundAllocationService $refundAllocationService): void
    {
        $payment = SubscriptionPayment::query()
            ->where('provider_payment_id', 'pay_demo_quarterly_karim')
            ->firstOrFail();

        $refund = Refund::query()->updateOrCreate(
            ['provider_refund_id' => 'refund_demo_quarterly_karim_partial'],
            [
                'subscription_payment_id' => $payment->id,
                'subscription_id' => $payment->subscription_id,
                'student_id' => $payment->student_id,
                'provider_idempotency_key' => 'idem_refund_demo_quarterly_karim_partial',
                'amount_cents' => 2500,
                'currency' => $payment->currency,
                'status' => RefundStatus::Succeeded,
                'reason' => 'Partial refund demo',
                'refunded_at' => now()->subDays(3),
            ],
        );

        $refundAllocationService->allocateRefund($refund);
    }
}
