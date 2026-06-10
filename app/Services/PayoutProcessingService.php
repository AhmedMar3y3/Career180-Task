<?php

namespace App\Services;

use DomainException;
use App\Models\Payout;
use App\Enums\PayoutStatus;
use Illuminate\Support\Str;
use App\Models\InstructorBalance;
use Illuminate\Support\Facades\DB;
use App\Models\PaymentProviderAttempt;
use App\Enums\PaymentProviderAttemptStatus;
use App\Services\Payments\MockPayoutProvider;
use App\Services\Payments\PayoutTransferResult;

class PayoutProcessingService
{
    public function __construct(
        private readonly MockPayoutProvider $provider = new MockPayoutProvider(),
    ) {}

    public function process(int $payoutId): void
    {
        $payout = DB::transaction(function () use ($payoutId): ?Payout {
            $payout = Payout::query()
                ->with('instructor')
                ->whereKey($payoutId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payout->status === PayoutStatus::Paid || $payout->status === PayoutStatus::Failed) {
                return null;
            }

            if ($payout->instructor->provider_recipient_id === null) {
                throw new DomainException('Instructor does not have a provider recipient id.');
            }

            $payout->forceFill([
                'status' => PayoutStatus::Processing,
            ])->save();

            return $payout->refresh();
        }, 5);

        if ($payout === null) {
            return;
        }

        $result = $this->provider->transfer(
            $payout->instructor->provider_recipient_id,
            $payout->amount_cents,
            $payout->currency,
            $payout->provider_idempotency_key,
        );

        $this->recordResult($payout->id, $result);
    }

    public function reconcile(int $payoutId): void
    {
        $payout = Payout::query()->findOrFail($payoutId);

        if ($payout->provider_idempotency_key === null) {
            throw new DomainException('Payout does not have a provider idempotency key.');
        }

        $this->recordResult(
            $payout->id,
            $this->provider->status($payout->provider_idempotency_key),
        );
    }

    private function recordResult(int $payoutId, PayoutTransferResult $result): void
    {
        DB::transaction(function () use ($payoutId, $result): void {
            $payout = Payout::query()
                ->whereKey($payoutId)
                ->lockForUpdate()
                ->firstOrFail();

            PaymentProviderAttempt::query()->create([
                'payout_id' => $payout->id,
                'provider_idempotency_key' => $payout->provider_idempotency_key.':attempt:'.Str::uuid()->toString(),
                'provider_transfer_id' => $result->providerTransferId,
                'status' => $result->status,
                'request_payload' => [
                    'amount_cents' => $payout->amount_cents,
                    'currency' => $payout->currency,
                    'idempotency_key' => $payout->provider_idempotency_key,
                ],
                'response_payload' => $result->payload,
                'error_message' => $result->errorMessage,
                'attempted_at' => now(),
            ]);

            match ($result->status) {
                PaymentProviderAttemptStatus::Succeeded => $this->markPaid($payout, $result),
                PaymentProviderAttemptStatus::Failed => $this->markFailed($payout),
                PaymentProviderAttemptStatus::TimedOut => $payout->forceFill([
                    'status' => PayoutStatus::Processing,
                ])->save(),
                PaymentProviderAttemptStatus::Pending => null,
            };
        }, 5);
    }

    private function markPaid(Payout $payout, PayoutTransferResult $result): void
    {
        if ($payout->status === PayoutStatus::Paid) {
            return;
        }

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
            'provider_transfer_id' => $result->providerTransferId,
            'confirmed_at' => now(),
        ])->save();
    }

    private function markFailed(Payout $payout): void
    {
        if ($payout->status === PayoutStatus::Failed) {
            return;
        }

        $balance = InstructorBalance::query()
            ->where('instructor_id', $payout->instructor_id)
            ->where('currency', $payout->currency)
            ->lockForUpdate()
            ->firstOrFail();

        $balance->forceFill([
            'available_cents' => $balance->available_cents + $payout->amount_cents,
            'locked_cents' => max(0, $balance->locked_cents - $payout->amount_cents),
            'last_activity_at' => now(),
        ])->save();

        $payout->items()->delete();

        $payout->forceFill([
            'status' => PayoutStatus::Failed,
            'failed_at' => now(),
        ])->save();
    }
}
