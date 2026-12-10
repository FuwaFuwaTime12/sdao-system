<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DrugTestRecord;
use App\Models\Intervention;
use App\Models\Student;
use App\Models\User;
use Faker\Factory as Faker;
use Carbon\Carbon;

class DrugTestSeeder extends Seeder
{
    public function run(): void
    {
        $faker     = Faker::create();
        $students  = Student::inRandomOrder()->limit(30)->get();
        $staffId   = User::first()->id;

        $results = array_merge(
            array_fill(0, 25, 'negative'),
            array_fill(0, 5, 'positive')
        );
        shuffle($results);

        foreach ($students as $index => $student) {
            $testDate = $faker->dateTimeBetween('2026-07-01', 'now');
            $result   = $results[$index];

            $record = DrugTestRecord::create([
                'student_id'       => $student->id,
                'test_date'        => $testDate->format('Y-m-d'),
                'result'           => $result,
                'substance_flagged'=> $result === 'positive' ? $faker->randomElement(['Marijuana', 'Methamphetamine', 'MDMA']) : null,
                'recorded_by'      => $staffId,
                'created_at'       => $testDate,
                'updated_at'       => $testDate,
            ]);

            if ($result === 'positive') {
                $startDate = Carbon::parse($testDate)->addDay();
                $endDate   = (clone $startDate)->addMonths(6);

                Intervention::create([
                    'drug_test_id'            => $record->id,
                    'student_id'              => $student->id,
                    'intervention_start_date' => $startDate->format('Y-m-d'),
                    'intervention_end_date'   => $endDate->format('Y-m-d'),
                    'status'                  => 'ongoing',
                    'notes'                   => 'Mandatory counseling program started in accordance with university health policy.',
                    'created_at'              => $startDate,
                    'updated_at'              => $startDate,
                ]);
            }
        }
    }
}
