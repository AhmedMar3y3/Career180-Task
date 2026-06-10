<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->plans() as $plan) {
            SubscriptionPlan::query()->updateOrCreate(
                ['code' => $plan['code']],
                $plan,
            );
        }
    }

    private function plans(): array
    {
        return [
            [
                'code' => 'monthly',
                'name' => 'Monthly',
                'price_cents' => 2900,
                'currency' => 'USD',
                'term_days' => 30,
                'platform_fee_bps' => 2000,
                'is_active' => true,
            ],
            [
                'code' => 'quarterly',
                'name' => '3 Month',
                'price_cents' => 7900,
                'currency' => 'USD',
                'term_days' => 90,
                'platform_fee_bps' => 2000,
                'is_active' => true,
            ],
            [
                'code' => 'annual',
                'name' => 'Annual',
                'price_cents' => 24900,
                'currency' => 'USD',
                'term_days' => 365,
                'platform_fee_bps' => 2000,
                'is_active' => true,
            ],
        ];
    }
}
