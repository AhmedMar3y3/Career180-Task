<?php

use App\Enums\CourseStatus;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionCourseAccess;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class)->in('Feature');

/**
 * @param  list<int>  $weights
 */
function createPaidPaymentWithCourseAccesses(
    array $weights,
    int $amountCents = 10000,
    int $platformFeeBps = 2000,
): SubscriptionPayment {
    $student = Student::query()->create([
        'name' => 'Student',
        'email' => 'student'.uniqid().'@example.com',
    ]);

    $platformFeeCents = intdiv($amountCents * $platformFeeBps, 10000);
    $instructorShareCents = $amountCents - $platformFeeCents;

    $plan = SubscriptionPlan::query()->create([
        'code' => 'plan_'.uniqid(),
        'name' => 'Monthly',
        'price_cents' => $amountCents,
        'currency' => 'USD',
        'term_days' => 30,
        'platform_fee_bps' => $platformFeeBps,
        'is_active' => true,
    ]);

    $subscription = Subscription::query()->create([
        'student_id' => $student->id,
        'subscription_plan_id' => $plan->id,
        'status' => SubscriptionStatus::Active,
        'starts_at' => now(),
        'ends_at' => now()->addDays(30),
    ]);

    $payment = SubscriptionPayment::query()->create([
        'subscription_id' => $subscription->id,
        'student_id' => $student->id,
        'provider_payment_id' => 'pay_'.$subscription->id,
        'provider_idempotency_key' => 'payment-key-'.$subscription->id,
        'amount_cents' => $amountCents,
        'currency' => 'USD',
        'platform_fee_bps' => $platformFeeBps,
        'platform_fee_cents' => $platformFeeCents,
        'instructor_share_cents' => $instructorShareCents,
        'allocation_remainder_cents' => 0,
        'status' => SubscriptionPaymentStatus::Paid,
        'paid_at' => now(),
    ]);

    foreach ($weights as $index => $weight) {
        $instructor = Instructor::query()->create([
            'name' => 'Instructor '.$index,
            'email' => 'instructor'.$index.uniqid().'@example.com',
            'provider_recipient_id' => 'acct_'.$index.'_'.uniqid(),
        ]);

        $course = Course::query()->create([
            'instructor_id' => $instructor->id,
            'title' => 'Course '.$index,
            'status' => CourseStatus::Published,
        ]);

        SubscriptionCourseAccess::query()->create([
            'subscription_id' => $subscription->id,
            'course_id' => $course->id,
            'instructor_id' => $instructor->id,
            'allocation_weight' => $weight,
        ]);
    }

    return $payment;
}
