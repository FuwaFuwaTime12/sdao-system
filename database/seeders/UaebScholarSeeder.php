<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class UaebScholarSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();
        $students = Student::inRandomOrder()->limit(15)->get();
        $categories = ['Academic Excellence', 'Deans List Scholar', 'Leadership Scholar'];
        $activities = ['Leadership Summit', 'Community Outreach', 'Sports Fest', 'Cultural Night', 'Academic Congress'];
        $semesters  = ['1st', '2nd', 'Summer'];
        $years      = ['2025-2026', '2026-2027'];

        // Weighted NU 4.00-scale standings for a university honors/leadership cohort
        $standingBuckets = [
            ['standing' => 'Deans List',       'min' => 3.50, 'max' => 3.96, 'weight' => 51],
            ['standing' => 'Good Standing',    'min' => 3.05, 'max' => 3.49, 'weight' => 34],
            ['standing' => 'Academic Warning', 'min' => 2.55, 'max' => 2.99, 'weight' => 11],
            ['standing' => 'Probation',        'min' => 2.10, 'max' => 2.49, 'weight' => 4],
        ];

        $pickAcademicEntry = function () use ($faker, $standingBuckets): array {
            $roll = mt_rand(1, 100);
            $cumulative = 0;
            foreach ($standingBuckets as $bucket) {
                $cumulative += $bucket['weight'];
                if ($roll <= $cumulative) {
                    return [
                        'gpa' => $faker->randomFloat(2, $bucket['min'], $bucket['max']),
                        'academic_standing' => $bucket['standing'],
                    ];
                }
            }
            return ['gpa' => 3.60, 'academic_standing' => 'Deans List'];
        };

        foreach ($students as $student) {
            $scholarId = DB::table('uaeb_scholars')->insertGetId([
                'student_id'           => $student->id,
                'scholarship_category' => $faker->randomElement($categories),
                'year_granted'         => $faker->randomElement(['2025', '2026']),
                'status'               => 'active',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            // 2-4 academic records aligned with NU 4.00 grading logic
            $numAcademics = rand(2, 4);
            for ($i = 0; $i < $numAcademics; $i++) {
                $entry = $pickAcademicEntry();
                DB::table('academic_records')->insert([
                    'uaeb_scholar_id'  => $scholarId,
                    'semester'         => $faker->randomElement($semesters),
                    'academic_year'    => $faker->randomElement($years),
                    'gpa'              => $entry['gpa'],
                    'academic_standing'=> $entry['academic_standing'],
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            // 1-5 participation records
            $numParticipation = rand(1, 5);
            for ($i = 0; $i < $numParticipation; $i++) {
                DB::table('uaeb_participations')->insert([
                    'uaeb_scholar_id' => $scholarId,
                    'activity_name'   => $faker->randomElement($activities),
                    'activity_date'   => $faker->dateTimeBetween('2026-01-01', 'now')->format('Y-m-d'),
                    'hours_rendered'  => $faker->randomFloat(1, 1.0, 8.0),
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }
    }
}
