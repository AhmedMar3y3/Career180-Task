<?php

namespace Database\Seeders;

use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Course;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionCourseAccess;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class StudentSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSubscription(
            studentEmail: 'salma@example.com',
            studentName: 'Salma Ali',
            planCode: 'monthly',
            providerPaymentId: 'pay_demo_monthly_salma',
            startsAt: now()->subDays(10),
            courseWeights: [
                'Laravel Billing Fundamentals' => 2,
                'Scaling MySQL Ledgers' => 1,
                'Product Analytics for LMS Teams' => 1,
            ],
        );

        $this->seedSubscription(
            studentEmail: 'karim@example.com',
            studentName: 'Karim Youssef',
            planCode: 'quarterly',
            providerPaymentId: 'pay_demo_quarterly_karim',
            startsAt: now()->subDays(25),
            courseWeights: [
                'Reliable Queue Workers' => 1,
                'Testing Financial Workflows' => 2,
                'Subscription Retention Playbook' => 1,
            ],
        );

        $this->seedSubscription(
            studentEmail: 'laila@example.com',
            studentName: 'Laila Mostafa',
            planCode: 'annual',
            providerPaymentId: 'pay_demo_annual_laila',
            startsAt: now()->subDays(45),
            courseWeights: [
                'Laravel Billing Fundamentals' => 1,
                'Testing Financial Workflows' => 1,
                'Subscription Retention Playbook' => 2,
            ],
        );
    }

    private function seedSubscription(
        string $studentEmail,
        string $studentName,
        string $planCode,
        string $providerPaymentId,
        mixed $startsAt,
        array $courseWeights,
    ): void {
        $student = Student::query()->updateOrCreate(
            ['email' => $studentEmail],
            ['name' => $studentName],
        );

        $plan = SubscriptionPlan::query()->where('code', $planCode)->firstOrFail();
        $startsAt = $startsAt->copy()->startOfDay();
        $endsAt = $startsAt->copy()->addDays($plan->term_days);

        $subscription = Subscription::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'subscription_plan_id' => $plan->id,
                'starts_at' => $startsAt,
            ],
            [
                'status' => SubscriptionStatus::Active,
                'ends_at' => $endsAt,
                'cancelled_at' => null,
            ],
        );

        $platformFeeCents = intdiv($plan->price_cents * $plan->platform_fee_bps, 10_000);

        SubscriptionPayment::query()->updateOrCreate(
            ['provider_payment_id' => $providerPaymentId],
            [
                'subscription_id' => $subscription->id,
                'student_id' => $student->id,
                'provider_idempotency_key' => 'idem_'.$providerPaymentId,
                'amount_cents' => $plan->price_cents,
                'currency' => $plan->currency,
                'platform_fee_bps' => $plan->platform_fee_bps,
                'platform_fee_cents' => $platformFeeCents,
                'instructor_share_cents' => $plan->price_cents - $platformFeeCents,
                'allocation_remainder_cents' => 0,
                'status' => SubscriptionPaymentStatus::Paid,
                'paid_at' => $startsAt,
            ],
        );

        foreach ($courseWeights as $courseTitle => $weight) {
            $course = Course::query()->where('title', $courseTitle)->firstOrFail();

            SubscriptionCourseAccess::query()->updateOrCreate(
                [
                    'subscription_id' => $subscription->id,
                    'course_id' => $course->id,
                ],
                [
                    'instructor_id' => $course->instructor_id,
                    'allocation_weight' => $weight,
                ],
            );
        }
    }
}
