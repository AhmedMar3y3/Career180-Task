<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Instructor;
use Illuminate\Database\Seeder;

class InstructorCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalog() as $instructorData) {
            $instructor = Instructor::query()->updateOrCreate(
                ['email' => $instructorData['email']],
                [
                    'name' => $instructorData['name'],
                    'provider_recipient_id' => $instructorData['provider_recipient_id'],
                ],
            );

            foreach ($instructorData['courses'] as $courseTitle) {
                Course::query()->updateOrCreate(
                    [
                        'instructor_id' => $instructor->id,
                        'title' => $courseTitle,
                    ],
                    ['status' => CourseStatus::Published],
                );
            }
        }
    }

    private function catalog(): array
    {
        return [
            [
                'name' => 'Nadia Hassan',
                'email' => 'nadia@example.com',
                'provider_recipient_id' => 'acct_nadia_hassan',
                'courses' => [
                    'Laravel Billing Fundamentals',
                    'Reliable Queue Workers',
                ],
            ],
            [
                'name' => 'Omar Saleh',
                'email' => 'omar@example.com',
                'provider_recipient_id' => 'acct_omar_saleh',
                'courses' => [
                    'Scaling MySQL Ledgers',
                    'Testing Financial Workflows',
                ],
            ],
            [
                'name' => 'Mona Ibrahim',
                'email' => 'mona@example.com',
                'provider_recipient_id' => 'acct_mona_ibrahim',
                'courses' => [
                    'Product Analytics for LMS Teams',
                    'Subscription Retention Playbook',
                ],
            ],
        ];
    }
}
