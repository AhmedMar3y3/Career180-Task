<?php

namespace App\Services;

use DomainException;
use App\Models\Refund;
use App\Enums\RefundStatus;
use App\Enums\LedgerEntryType;
use App\Models\InstructorBalance;
use Illuminate\Support\Facades\DB;
use App\Enums\LedgerEntryDirection;
use App\Models\InstructorLedgerEntry;
use App\Support\Money\WeightedMoneySplitter;

class RefundAllocationService
{
    public function __construct(
        private readonly WeightedMoneySplitter $moneySplitter = new WeightedMoneySplitter(),
    ) {}

    public function allocateRefund(Refund $refund): void
    {
        DB::transaction(function () use ($refund): void {
            $lockedRefund = Refund::query()
                ->with('subscriptionPayment')
                ->whereKey($refund->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertRefundCanBeAllocated($lockedRefund);

            if ($this->hasAlreadyAllocated($lockedRefund)) {
                return;
            }

            $originalEntries = InstructorLedgerEntry::query()
                ->where('subscription_payment_id', $lockedRefund->subscription_payment_id)
                ->where('type', LedgerEntryType::RevenueShare)
                ->where('direction', LedgerEntryDirection::Credit)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($originalEntries->isEmpty()) {
                throw new DomainException('Refund cannot be allocated before revenue has been allocated.');
            }

            $instructorRefundCents = $this->instructorRefundShare($lockedRefund);
            $allocations = $this->moneySplitter->split(
                $instructorRefundCents,
                $originalEntries->pluck('amount_cents', 'id')->all(),
            );

            foreach ($originalEntries as $originalEntry) {
                $amountCents = $allocations[$originalEntry->id];

                if ($amountCents === 0) {
                    continue;
                }

                $entry = InstructorLedgerEntry::query()->create([
                    'instructor_id' => $originalEntry->instructor_id,
                    'subscription_id' => $lockedRefund->subscription_id,
                    'subscription_payment_id' => $lockedRefund->subscription_payment_id,
                    'course_id' => $originalEntry->course_id,
                    'type' => LedgerEntryType::RefundReversal,
                    'direction' => LedgerEntryDirection::Debit,
                    'amount_cents' => $amountCents,
                    'currency' => $lockedRefund->currency,
                    'earned_from' => $originalEntry->earned_from,
                    'earned_to' => $originalEntry->earned_to,
                    'description' => 'Refund revenue reversal',
                    'idempotency_key' => $this->ledgerIdempotencyKey($lockedRefund, $originalEntry->id),
                ]);

                $this->debitInstructorBalance($entry);
            }
        }, 5);
    }

    private function assertRefundCanBeAllocated(Refund $refund): void
    {
        if ($refund->status !== RefundStatus::Succeeded) {
            throw new DomainException('Only succeeded refunds can be allocated.');
        }

        if ($refund->amount_cents <= 0) {
            throw new DomainException('Refund amount must be greater than zero.');
        }

        if ($refund->currency !== $refund->subscriptionPayment->currency) {
            throw new DomainException('Refund currency must match the original payment currency.');
        }

        $alreadySucceeded = Refund::query()
            ->where('subscription_payment_id', $refund->subscription_payment_id)
            ->where('status', RefundStatus::Succeeded)
            ->whereKeyNot($refund->id)
            ->sum('amount_cents');

        if ($alreadySucceeded + $refund->amount_cents > $refund->subscriptionPayment->amount_cents) {
            throw new DomainException('Refunds cannot exceed the original payment amount.');
        }
    }

    private function hasAlreadyAllocated(Refund $refund): bool
    {
        return InstructorLedgerEntry::query()
            ->where('subscription_payment_id', $refund->subscription_payment_id)
            ->where('type', LedgerEntryType::RefundReversal)
            ->where('direction', LedgerEntryDirection::Debit)
            ->where('idempotency_key', 'like', 'refund-reversal:refund:'.$refund->id.':%')
            ->exists();
    }

    private function instructorRefundShare(Refund $refund): int
    {
        $platformFeeCents = intdiv(
            $refund->amount_cents * $refund->subscriptionPayment->platform_fee_bps,
            10_000,
        );

        return $refund->amount_cents - $platformFeeCents;
    }

    private function debitInstructorBalance(InstructorLedgerEntry $entry): void
    {
        $balance = InstructorBalance::query()
            ->where('instructor_id', $entry->instructor_id)
            ->where('currency', $entry->currency)
            ->lockForUpdate()
            ->firstOrFail();

        $availableReduction = min($balance->available_cents, $entry->amount_cents);
        $recoverableCents = $entry->amount_cents - $availableReduction;

        $balance->forceFill([
            'refunded_cents' => $balance->refunded_cents + $entry->amount_cents,
            'available_cents' => $balance->available_cents - $availableReduction,
            'recoverable_cents' => $balance->recoverable_cents + $recoverableCents,
            'last_activity_at' => now(),
        ])->save();
    }

    private function ledgerIdempotencyKey(Refund $refund, int $originalLedgerEntryId): string
    {
        return sprintf(
            'refund-reversal:refund:%d:ledger-entry:%d',
            $refund->id,
            $originalLedgerEntryId,
        );
    }
}
