<?php

namespace Database\Seeders;

use App\Enums\SubscriptionPaymentStatus;
use App\Models\SubscriptionPayment;
use App\Services\RevenueAllocationService;
use Illuminate\Database\Seeder;

class RevenueAllocationSeeder extends Seeder
{
    public function run(RevenueAllocationService $revenueAllocationService): void
    {
        SubscriptionPayment::query()
            ->where('status', SubscriptionPaymentStatus::Paid)
            ->orderBy('id')
            ->each(fn (SubscriptionPayment $payment) => $revenueAllocationService->allocatePayment($payment));
    }
}
