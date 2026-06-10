<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            SubscriptionPlanSeeder::class,
            InstructorCatalogSeeder::class,
            StudentSubscriptionSeeder::class,
            RevenueAllocationSeeder::class,
            RefundSeeder::class,
            PayoutSeeder::class,
        ]);
    }
}
