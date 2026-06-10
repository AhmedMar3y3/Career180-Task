<?php

namespace App\Services;

use DomainException;
use App\Enums\LedgerEntryType;
use App\Models\InstructorBalance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\SubscriptionPayment;
use App\Enums\LedgerEntryDirection;
use App\Models\InstructorLedgerEntry;
use App\Enums\SubscriptionPaymentStatus;
use App\Support\Money\WeightedMoneySplitter;

class RevenueAllocationService
{
    public function __construct(
        private readonly WeightedMoneySplitter $moneySplitter = new WeightedMoneySplitter(),
    ) {}

    public function allocatePayment(SubscriptionPayment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = SubscriptionPayment::query()
                ->with(['subscription.plan', 'subscription.courseAccesses'])
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertPaymentCanBeAllocated($lockedPayment);

            if ($this->hasAlreadyAllocated($lockedPayment)) {
                return;
            }

            $accesses = $this->allocationAccesses($lockedPayment);
            $economics = $this->paymentEconomics($lockedPayment);
            $allocations = $this->moneySplitter->split(
                $economics['instructor_share_cents'],
                $accesses->pluck('allocation_weight', 'id')->all(),
            );

            $lockedPayment->forceFill([
                'platform_fee_bps' => $economics['platform_fee_bps'],
                'platform_fee_cents' => $economics['platform_fee_cents'],
                'instructor_share_cents' => $economics['instructor_share_cents'],
                'allocation_remainder_cents' => $economics['allocation_remainder_cents'],
            ])->save();

            foreach ($accesses as $access) {
                $amountCents = $allocations[$access->id];

                if ($amountCents === 0) {
                    continue;
                }

                $entry = InstructorLedgerEntry::query()->create([
                    'instructor_id' => $access->instructor_id,
                    'subscription_id' => $lockedPayment->subscription_id,
                    'subscription_payment_id' => $lockedPayment->id,
                    'course_id' => $access->course_id,
                    'type' => LedgerEntryType::RevenueShare,
                    'direction' => LedgerEntryDirection::Credit,
                    'amount_cents' => $amountCents,
                    'currency' => $lockedPayment->currency,
                    'earned_from' => $lockedPayment->subscription->starts_at,
                    'earned_to' => $lockedPayment->subscription->ends_at,
                    'description' => 'Subscription revenue share',
                    'idempotency_key' => $this->ledgerIdempotencyKey($lockedPayment, $access->id),
                ]);

                $this->creditInstructorBalance($entry);
            }
        }, 5);
    }

    private function assertPaymentCanBeAllocated(SubscriptionPayment $payment): void
    {
        if ($payment->status !== SubscriptionPaymentStatus::Paid) {
            throw new DomainException('Only paid subscription payments can be allocated.');
        }

        if ($payment->amount_cents <= 0) {
            throw new DomainException('Payment amount must be greater than zero.');
        }

        if ($payment->currency === '') {
            throw new DomainException('Payment currency is required.');
        }

        if ($payment->subscription === null) {
            throw new DomainException('Payment must belong to a subscription.');
        }
    }

    private function hasAlreadyAllocated(SubscriptionPayment $payment): bool
    {
        return InstructorLedgerEntry::query()
            ->where('subscription_payment_id', $payment->id)
            ->where('type', LedgerEntryType::RevenueShare)
            ->where('direction', LedgerEntryDirection::Credit)
            ->exists();
    }

    private function allocationAccesses(SubscriptionPayment $payment): Collection
    {
        $accesses = $payment->subscription->courseAccesses
            ->sortBy(fn ($access) => [$access->id])
            ->values();

        if ($accesses->isEmpty()) {
            throw new DomainException('Subscription has no course access rows to allocate against.');
        }

        if ($accesses->contains(fn ($access): bool => $access->allocation_weight <= 0)) {
            throw new DomainException('Course allocation weights must be greater than zero.');
        }

        return $accesses;
    }

    private function paymentEconomics(SubscriptionPayment $payment): array
    {
        $platformFeeBps = $payment->platform_fee_bps;

        if ($platformFeeBps === null) {
            $platformFeeBps = $payment->subscription->plan->platform_fee_bps;
        }

        $platformFeeCents = intdiv($payment->amount_cents * $platformFeeBps, 10_000);
        $instructorShareCents = $payment->amount_cents - $platformFeeCents;

        return [
            'platform_fee_bps' => $platformFeeBps,
            'platform_fee_cents' => $platformFeeCents,
            'instructor_share_cents' => $instructorShareCents,
            'allocation_remainder_cents' => 0,
        ];
    }

    private function creditInstructorBalance(InstructorLedgerEntry $entry): void
    {
        DB::table('instructor_balances')->insertOrIgnore([
            'instructor_id' => $entry->instructor_id,
            'currency' => $entry->currency,
            'earned_cents' => 0,
            'paid_cents' => 0,
            'refunded_cents' => 0,
            'recoverable_cents' => 0,
            'available_cents' => 0,
            'locked_cents' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $balance = InstructorBalance::query()
            ->where('instructor_id', $entry->instructor_id)
            ->where('currency', $entry->currency)
            ->lockForUpdate()
            ->firstOrFail();

        $recoverableReduction = min($balance->recoverable_cents, $entry->amount_cents);
        $availableIncrease = $entry->amount_cents - $recoverableReduction;

        $balance->forceFill([
            'earned_cents' => $balance->earned_cents + $entry->amount_cents,
            'recoverable_cents' => $balance->recoverable_cents - $recoverableReduction,
            'available_cents' => $balance->available_cents + $availableIncrease,
            'last_activity_at' => now(),
        ])->save();
    }

    private function ledgerIdempotencyKey(SubscriptionPayment $payment, int $subscriptionCourseAccessId): string
    {
        return sprintf(
            'revenue-share:payment:%d:access:%d',
            $payment->id,
            $subscriptionCourseAccessId,
        );
    }
}
