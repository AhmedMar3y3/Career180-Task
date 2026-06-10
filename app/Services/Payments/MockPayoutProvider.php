<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Cache;
use App\Enums\PaymentProviderAttemptStatus;

class MockPayoutProvider
{
    public function transfer(
        string $recipientId,
        int $amountCents,
        string $currency,
        string $idempotencyKey,
    ): PayoutTransferResult {
        $cacheKey = $this->cacheKey($idempotencyKey);
        $existing = Cache::get($cacheKey);

        if ($existing !== null) {
            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Succeeded,
                $existing['provider_transfer_id'],
                $existing,
            );
        }

        $outcome = random_int(1, 3);

        if ($outcome === 1) {
            $payload = $this->successfulPayload($recipientId, $amountCents, $currency, $idempotencyKey);

            Cache::put($cacheKey, $payload, now()->addDay());

            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Succeeded,
                $payload['provider_transfer_id'],
                $payload,
            );
        }

        if ($outcome === 2) {
            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Failed,
                null,
                ['idempotency_key' => $idempotencyKey],
                'Provider rejected the transfer.',
            );
        }

        $payload = $this->successfulPayload($recipientId, $amountCents, $currency, $idempotencyKey);

        Cache::put($cacheKey, $payload, now()->addDay());

        return new PayoutTransferResult(
            PaymentProviderAttemptStatus::TimedOut,
            null,
            ['idempotency_key' => $idempotencyKey, 'result' => 'unknown'],
            'Provider timed out after accepting the transfer.',
        );
    }

    public function status(string $idempotencyKey): PayoutTransferResult
    {
        $payload = Cache::get($this->cacheKey($idempotencyKey));

        if ($payload === null) {
            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Failed,
                null,
                ['idempotency_key' => $idempotencyKey],
                'Provider has no successful transfer for this idempotency key.',
            );
        }

        return new PayoutTransferResult(
            PaymentProviderAttemptStatus::Succeeded,
            $payload['provider_transfer_id'],
            $payload,
        );
    }

    private function successfulPayload(
        string $recipientId,
        int $amountCents,
        string $currency,
        string $idempotencyKey,
    ): array {
        return [
            'provider_transfer_id' => 'tr_'.hash('sha256', $idempotencyKey),
            'recipient_id' => $recipientId,
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'idempotency_key' => $idempotencyKey,
            'status' => 'succeeded',
        ];
    }

    private function cacheKey(string $idempotencyKey): string
    {
        return 'mock-payout-provider:'.sha1($idempotencyKey);
    }
}
