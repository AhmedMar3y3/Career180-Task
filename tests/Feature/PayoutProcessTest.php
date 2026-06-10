<?php

use App\Models\Payout;
use App\Models\PayoutItem;
use App\Enums\PayoutStatus;
use App\Models\InstructorBalance;
use App\Models\PaymentProviderAttempt;
use App\Services\PayoutCreationService;
use App\Jobs\ProcessInstructorPayoutJob;
use App\Services\PayoutProcessingService;
use App\Services\RevenueAllocationService;
use App\Enums\PaymentProviderAttemptStatus;
use App\Services\Payments\MockPayoutProvider;
use App\Services\Payments\PayoutTransferResult;

it('does not reserve the same ledger entries when the payout process runs twice', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1]);

    app(RevenueAllocationService::class)->allocatePayment($payment);

    $service = app(PayoutCreationService::class);
    $firstRun = $service->createPendingPayouts();
    $secondRun = $service->createPendingPayouts();

    $balance = InstructorBalance::query()->firstOrFail();

    expect($firstRun)->toHaveCount(1)
        ->and($secondRun)->toHaveCount(0)
        ->and(Payout::query()->count())->toBe(1)
        ->and(PayoutItem::query()->count())->toBe(1)
        ->and($balance->available_cents)->toBe(0)
        ->and($balance->locked_cents)->toBe(8000);
});

it('does not double-pay when the same payout job is retried', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1]);

    app(RevenueAllocationService::class)->allocatePayment($payment);
    $payout = app(PayoutCreationService::class)->createPendingPayouts()[0];

    $provider = new class extends MockPayoutProvider {
        public int $transfers = 0;

        public function transfer(string $recipientId, int $amountCents, string $currency, string $idempotencyKey): PayoutTransferResult
        {
            $this->transfers++;

            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Succeeded,
                'tr_'.$idempotencyKey,
                ['idempotency_key' => $idempotencyKey, 'status' => 'succeeded'],
            );
        }
    };

    app()->instance(MockPayoutProvider::class, $provider);

    $job = new ProcessInstructorPayoutJob($payout->id);
    $job->handle(app(PayoutProcessingService::class));
    $job->handle(app(PayoutProcessingService::class));

    $balance = InstructorBalance::query()->firstOrFail();

    expect($provider->transfers)->toBe(1)
        ->and(PaymentProviderAttempt::query()->count())->toBe(1)
        ->and($payout->refresh()->status)->toBe(PayoutStatus::Paid)
        ->and($balance->refresh()->paid_cents)->toBe(8000)
        ->and($balance->locked_cents)->toBe(0);
});

it('does not duplicate payment when the provider times out after accepting transfer', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1]);

    app(RevenueAllocationService::class)->allocatePayment($payment);
    $payout = app(PayoutCreationService::class)->createPendingPayouts()[0];

    $provider = new class extends MockPayoutProvider {
        public int $transfers = 0;

        public function transfer(string $recipientId, int $amountCents, string $currency, string $idempotencyKey): PayoutTransferResult
        {
            $this->transfers++;

            if ($this->transfers === 1) {
                return new PayoutTransferResult(
                    PaymentProviderAttemptStatus::TimedOut,
                    null,
                    ['idempotency_key' => $idempotencyKey, 'result' => 'unknown'],
                    'Provider timed out after accepting the transfer.',
                );
            }

            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Succeeded,
                'tr_'.$idempotencyKey,
                ['idempotency_key' => $idempotencyKey, 'status' => 'succeeded'],
            );
        }
    };

    app()->instance(MockPayoutProvider::class, $provider);

    $processor = app(PayoutProcessingService::class);
    $processor->process($payout->id);

    expect($payout->refresh()->status)->toBe(PayoutStatus::Processing)
        ->and(InstructorBalance::query()->firstOrFail()->locked_cents)->toBe(8000);

    $processor->process($payout->id);

    $balance = InstructorBalance::query()->firstOrFail();

    expect($provider->transfers)->toBe(2)
        ->and(PaymentProviderAttempt::query()->count())->toBe(2)
        ->and($payout->refresh()->status)->toBe(PayoutStatus::Paid)
        ->and($balance->refresh()->paid_cents)->toBe(8000)
        ->and($balance->locked_cents)->toBe(0);
});

it('returns locked money to available balance when the provider fails permanently', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1]);

    app(RevenueAllocationService::class)->allocatePayment($payment);
    $payout = app(PayoutCreationService::class)->createPendingPayouts()[0];

    app()->instance(MockPayoutProvider::class, new class extends MockPayoutProvider {
        public function transfer(string $recipientId, int $amountCents, string $currency, string $idempotencyKey): PayoutTransferResult
        {
            return new PayoutTransferResult(
                PaymentProviderAttemptStatus::Failed,
                null,
                ['idempotency_key' => $idempotencyKey],
                'Provider rejected the transfer.',
            );
        }
    });

    app(PayoutProcessingService::class)->process($payout->id);

    $balance = InstructorBalance::query()->firstOrFail();

    expect($payout->refresh()->status)->toBe(PayoutStatus::Failed)
        ->and($balance->available_cents)->toBe(8000)
        ->and($balance->locked_cents)->toBe(0)
        ->and($balance->paid_cents)->toBe(0)
        ->and(PayoutItem::query()->count())->toBe(0);
});
