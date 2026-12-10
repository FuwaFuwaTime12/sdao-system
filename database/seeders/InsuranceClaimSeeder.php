<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\InsuranceClaim;
use App\Models\Student;
use Faker\Factory as Faker;

class InsuranceClaimSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();
        $students = Student::inRandomOrder()->limit(15)->get();
        $incidents = [
            'Slip and fall in corridor',
            'Sports-related knee injury',
            'Laboratory accident',
            'Staircase accident',
            'Field trip minor injury'
        ];
        
        $statuses = array_merge(
            array_fill(0, 5, 'pending'),
            array_fill(0, 6, 'approved'),
            array_fill(0, 4, 'disapproved')
        );
        shuffle($statuses);

        $disapprovalReasons = [
            'Medical documents and official clinic diagnosis not submitted within deadline.',
            'Incident occurred off-campus without authorized university activity permit.',
            'Claim expense already subsidized by private health HMO coverage.',
        ];

        $pendingReasons = [
            'Awaiting submission of official receipts from university clinic / hospital.',
            'Pending review by SDAO medical insurance coordinator.',
            'Incident report narrative requires verification from campus security.',
        ];

        foreach ($students as $index => $student) {
            $incidentDate = $faker->dateTimeBetween('2026-06-01', 'now')->format('Y-m-d');
            $created = \Carbon\Carbon::parse($incidentDate)->addDays(rand(1, 10));
            $status = $statuses[$index];
            $decidedAt = null;
            $remarks = null;

            if ($status === 'approved') {
                $decidedAt = (clone $created)->addDays(rand(1, 5));
                $remarks = 'Claim validated. Reimbursement approved in accordance with student group insurance policy.';
            } elseif ($status === 'disapproved') {
                $decidedAt = (clone $created)->addDays(rand(1, 5));
                $remarks = $disapprovalReasons[array_rand($disapprovalReasons)];
            } else {
                $remarks = $pendingReasons[array_rand($pendingReasons)];
            }

            InsuranceClaim::create([
                'student_id'           => $student->id,
                'incident_description' => $faker->randomElement($incidents),
                'incident_date'        => $incidentDate,
                'status'               => $status,
                'remarks'              => $remarks,
                'decided_at'           => $decidedAt,
                'created_at'           => $created,
                'updated_at'           => $decidedAt ?? $created,
            ]);
        }
    }
}
