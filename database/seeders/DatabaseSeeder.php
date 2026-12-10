<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            StudentSeeder::class,
            LockerSeeder::class,
            EnrollmentDocumentSeeder::class,
            UaebScholarSeeder::class,
            ScholarshipApplicationSeeder::class,
            InsuranceClaimSeeder::class,
            DrugTestSeeder::class,
            StudentAssistantSeeder::class,
        ]);
    }
}
