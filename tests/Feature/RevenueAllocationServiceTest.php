<?php

use App\Enums\LedgerEntryType;
use App\Models\InstructorBalance;
use App\Enums\LedgerEntryDirection;
use App\Models\InstructorLedgerEntry;
use App\Enums\SubscriptionPaymentStatus;
use App\Services\RevenueAllocationService;

it('allocates a paid subscription payment to instructors by weight', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1, 1, 1]);

    app(RevenueAllocationService::class)->allocatePayment($payment);

    $entries = InstructorLedgerEntry::query()
        ->where('subscription_payment_id', $payment->id)
        ->orderBy('amount_cents', 'desc')
        ->get();

    expect($entries)->toHaveCount(3)
        ->and($entries->pluck('amount_cents')->all())->toBe([2667, 2667, 2666])
        ->and($entries->every(fn ($entry): bool => $entry->type === LedgerEntryType::RevenueShare))->toBeTrue()
        ->and($entries->every(fn ($entry): bool => $entry->direction === LedgerEntryDirection::Credit))->toBeTrue()
        ->and(InstructorBalance::query()->sum('earned_cents'))->toBe(8000)
        ->and(InstructorBalance::query()->sum('available_cents'))->toBe(8000);
});

it('is idempotent for the same payment allocation', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1, 1, 1]);
    $service = app(RevenueAllocationService::class);

    $service->allocatePayment($payment);
    $service->allocatePayment($payment);

    expect(InstructorLedgerEntry::query()->count())->toBe(3)
        ->and(InstructorBalance::query()->sum('earned_cents'))->toBe(8000)
        ->and(InstructorBalance::query()->sum('available_cents'))->toBe(8000);
});

it('rejects unpaid payments', function (): void {
    $payment = createPaidPaymentWithCourseAccesses([1]);
    $payment->update(['status' => SubscriptionPaymentStatus::Pending]);

    app(RevenueAllocationService::class)->allocatePayment($payment->refresh());
})->throws(\DomainException::class);
