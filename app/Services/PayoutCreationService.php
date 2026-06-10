<?php

namespace App\Services;

use App\Models\Payout;
use App\Models\PayoutItem;
use Illuminate\Support\Str;
use App\Enums\PayoutStatus;
use App\Enums\LedgerEntryType;
use App\Models\InstructorBalance;
use Illuminate\Support\Facades\DB;
use App\Enums\LedgerEntryDirection;
use App\Models\InstructorLedgerEntry;

class PayoutCreationService
{
    public function createPendingPayouts(?int $instructorId = null): array
    {
        $query = InstructorBalance::query()
            ->where('available_cents', '>', 0)
            ->orderBy('instructor_id')
            ->orderBy('currency');

        if ($instructorId !== null) {
            $query->where('instructor_id', $instructorId);
        }

        return $query
            ->pluck('id')
            ->map(fn (int $balanceId): ?Payout => $this->createForBalance($balanceId))
            ->filter()
            ->values()
            ->all();
    }

    public function createForBalance(int $balanceId): ?Payout
    {
        return DB::transaction(function () use ($balanceId): ?Payout {
            $balance = InstructorBalance::query()
                ->whereKey($balanceId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($balance->available_cents <= 0) {
                return null;
            }

            $entries = InstructorLedgerEntry::query()
                ->where('instructor_id', $balance->instructor_id)
                ->where('currency', $balance->currency)
                ->where('type', LedgerEntryType::RevenueShare)
                ->where('direction', LedgerEntryDirection::Credit)
                ->whereDoesntHave('payoutItem')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($entries->isEmpty()) {
                return null;
            }

            $payableEntries = collect();
            $amountCents = 0;

            foreach ($entries as $entry) {
                if ($amountCents + $entry->amount_cents > $balance->available_cents) {
                    continue;
                }

                $payableEntries->push($entry);
                $amountCents += $entry->amount_cents;
            }

            if ($amountCents <= 0 || $payableEntries->isEmpty()) {
                return null;
            }

            $payout = Payout::query()->create([
                'instructor_id' => $balance->instructor_id,
                'currency' => $balance->currency,
                'amount_cents' => $amountCents,
                'status' => PayoutStatus::Pending,
                'provider_idempotency_key' => $this->providerIdempotencyKey(),
                'locked_at' => now(),
            ]);

            foreach ($payableEntries as $entry) {
                PayoutItem::query()->create([
                    'payout_id' => $payout->id,
                    'instructor_ledger_entry_id' => $entry->id,
                    'amount_cents' => $entry->amount_cents,
                    'currency' => $entry->currency,
                ]);
            }

            $balance->forceFill([
                'available_cents' => $balance->available_cents - $amountCents,
                'locked_cents' => $balance->locked_cents + $amountCents,
                'last_activity_at' => now(),
            ])->save();

            return $payout->refresh();
        }, 5);
    }

    private function providerIdempotencyKey(): string
    {
        return 'payout:'.Str::uuid()->toString();
    }
}
