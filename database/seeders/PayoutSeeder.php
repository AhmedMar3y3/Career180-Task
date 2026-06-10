<?php

namespace Database\Seeders;

use App\Enums\PaymentProviderAttemptStatus;
use App\Enums\PayoutStatus;
use App\Models\InstructorBalance;
use App\Models\PaymentProviderAttempt;
use App\Models\Payout;
use App\Services\PayoutCreationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PayoutSeeder extends Seeder
{
    public function run(PayoutCreationService $payoutCreationService): void
    {
        $payouts = $payoutCreationService->createPendingPayouts();

        if ($payouts === []) {
            return;
        }

        $paidPayout = collect($payouts)->sortBy('id')->first();

        DB::transaction(function () use ($paidPayout): void {
            $payout = Payout::query()
                ->whereKey($paidPayout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payout->status === PayoutStatus::Paid) {
                return;
            }

            $transferId = 'tr_demo_'.$payout->id;

            PaymentProviderAttempt::query()->updateOrCreate(
                ['provider_idempotency_key' => $payout->provider_idempotency_key.':seed-success'],
                [
                    'payout_id' => $payout->id,
                    'provider_transfer_id' => $transferId,
                    'status' => PaymentProviderAttemptStatus::Succeeded,
                    'request_payload' => [
                        'amount_cents' => $payout->amount_cents,
                        'currency' => $payout->currency,
                        'idempotency_key' => $payout->provider_idempotency_key,
                    ],
                    'response_payload' => [
                        'provider_transfer_id' => $transferId,
                        'status' => 'succeeded',
                    ],
                    'error_message' => null,
                    'attempted_at' => now()->subDay(),
                ],
            );

            $balance = InstructorBalance::query()
                ->where('instructor_id', $payout->instructor_id)
                ->where('currency', $payout->currency)
                ->lockForUpdate()
                ->firstOrFail();

            $balance->forceFill([
                'paid_cents' => $balance->paid_cents + $payout->amount_cents,
                'locked_cents' => max(0, $balance->locked_cents - $payout->amount_cents),
                'last_activity_at' => now(),
            ])->save();

            $payout->forceFill([
                'status' => PayoutStatus::Paid,
                'provider_transfer_id' => $transferId,
                'confirmed_at' => now()->subDay(),
            ])->save();
        });
    }
}
