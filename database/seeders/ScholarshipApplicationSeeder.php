<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ScholarshipApplication;
use App\Models\Student;

class ScholarshipApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::inRandomOrder()->limit(20)->get();
        $types    = ['CHED', 'Iskolar_ni_Rizal'];
        $semesters = ['1st Semester', '2nd Semester'];
        $years    = ['2025-2026', '2026-2027'];

        $statuses = array_merge(
            array_fill(0, 8, 'pending'),
            array_fill(0, 7, 'approved'),
            array_fill(0, 5, 'disapproved')
        );
        shuffle($statuses);

        $disapprovalReasons = [
            'General Weighted Average (GWA) did not meet minimum cutoff.',
            'Incomplete documentary submission (missing Certificate of Registration).',
            'Applicant has existing overlapping full scholarship grant.',
            'Failed units recorded in the preceding academic semester.',
        ];

        $pendingReasons = [
            'Awaiting verification of official grades from the Registrar.',
            'Awaiting updated Certificate of Indigency / ITR copy.',
            'Application queued for SDAO Committee evaluation.',
        ];

        foreach ($students as $index => $student) {
            $created = now()->subDays(rand(5, 60));
            $status = $statuses[$index];
            $decidedAt = null;
            $remarks = null;

            if ($status === 'approved') {
                $decidedAt = (clone $created)->addDays(rand(1, 4));
                $remarks = 'Approved and qualified under SDAO guidelines. Endorsed for grant disbursement.';
            } elseif ($status === 'disapproved') {
                $decidedAt = (clone $created)->addDays(rand(1, 4));
                $remarks = $disapprovalReasons[array_rand($disapprovalReasons)];
            } else {
                $remarks = $pendingReasons[array_rand($pendingReasons)];
            }

            ScholarshipApplication::create([
                'student_id'       => $student->id,
                'scholarship_type' => $types[array_rand($types)],
                'semester'         => $semesters[array_rand($semesters)],
                'academic_year'    => $years[array_rand($years)],
                'status'           => $status,
                'remarks'          => $remarks,
                'decided_at'       => $decidedAt,
                'created_at'       => $created,
                'updated_at'       => $decidedAt ?? $created,
            ]);
        }
    }
}
