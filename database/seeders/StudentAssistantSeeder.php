<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\StudentAssistant;
use App\Models\StudentAssistantLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentAssistantSeeder extends Seeder
{
    public function run(): void
    {
        if (StudentAssistant::exists()) {
            return;
        }

        $students = Student::orderBy('id')->take(10)->get();
        if ($students->isEmpty()) {
            return;
        }

        $recorderId = User::value('id');

        $profiles = [
            [
                'office' => 'Student Development & Activities Office (SDAO)',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'active',
                'start_date' => '2026-08-03',
                'remarks' => 'Front-desk document intake & student org support.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 38.5, 'remarks' => 'Orientation & enrollment desk assistance'],
                    ['month' => 9, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Locker tagging & clearance log verification'],
                    ['month' => 10, 'year' => 2026, 'hours' => 36.0, 'remarks' => 'Foundation week logistics'],
                    ['month' => 11, 'year' => 2026, 'hours' => 32.5, 'remarks' => 'DTR & scholarship folder filing'],
                ],
            ],
            [
                'office' => 'Office of the Registrar',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'completed',
                'start_date' => '2026-08-03',
                'remarks' => 'Completed full 160-hour term service quota.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 42.0, 'remarks' => 'Enrollment registration queue support'],
                    ['month' => 9, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'TOR & certificate releasing desk'],
                    ['month' => 10, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Student record digitization'],
                    ['month' => 11, 'year' => 2026, 'hours' => 38.0, 'remarks' => 'Final term clearance encoding'],
                ],
            ],
            [
                'office' => 'Learning Resource Center (Library)',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'active',
                'start_date' => '2026-08-10',
                'remarks' => 'Circulation counter and shelving shift.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 34.0, 'remarks' => 'Book inventory & barcode labeling'],
                    ['month' => 9, 'year' => 2026, 'hours' => 39.5, 'remarks' => 'Study room reservations & counter duty'],
                    ['month' => 10, 'year' => 2026, 'hours' => 37.0, 'remarks' => 'Midterm extended library hours'],
                    ['month' => 11, 'year' => 2026, 'hours' => 28.0, 'remarks' => 'Periodical archiving'],
                ],
            ],
            [
                'office' => 'Admissions Office',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'active',
                'start_date' => '2026-08-05',
                'remarks' => 'Campus tour usher and inquiry counter.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Freshmen onboarding & campus tours'],
                    ['month' => 9, 'year' => 2026, 'hours' => 35.0, 'remarks' => 'Applicant requirements sorting'],
                    ['month' => 10, 'year' => 2026, 'hours' => 30.0, 'remarks' => 'Senior High school fair booth'],
                ],
            ],
            [
                'office' => 'Information Technology Services Office (ITSO)',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'completed',
                'start_date' => '2026-08-03',
                'remarks' => 'Computer lab monitoring and workstation checkups.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Lab imaging & peripheral checks'],
                    ['month' => 9, 'year' => 2026, 'hours' => 44.0, 'remarks' => 'Classroom projector & network support'],
                    ['month' => 10, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Midterm exam lab proctoring setup'],
                    ['month' => 11, 'year' => 2026, 'hours' => 40.0, 'remarks' => 'Inventory audit & preventive maintenance'],
                ],
            ],
            [
                'office' => 'Accounting & Finance Office',
                'monthly' => 35.0,
                'term' => 140.0,
                'status' => 'active',
                'start_date' => '2026-08-12',
                'remarks' => 'Receipt filing and student billing queue guide.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 32.0, 'remarks' => 'Tuition payment queue assistance'],
                    ['month' => 9, 'year' => 2026, 'hours' => 35.0, 'remarks' => 'Voucher batching & filing'],
                    ['month' => 10, 'year' => 2026, 'hours' => 26.5, 'remarks' => 'Midterm permit verification'],
                ],
            ],
            [
                'office' => 'Guidance & Counseling Office',
                'monthly' => 30.0,
                'term' => 120.0,
                'status' => 'active',
                'start_date' => '2026-08-17',
                'remarks' => 'Wellness seminar logistics & appointment log.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 24.0, 'remarks' => 'Mental health awareness booth'],
                    ['month' => 9, 'year' => 2026, 'hours' => 28.0, 'remarks' => 'Intake form organization'],
                    ['month' => 10, 'year' => 2026, 'hours' => 30.0, 'remarks' => 'Career readiness seminar ushering'],
                ],
            ],
            [
                'office' => 'College of Computing & Information Technologies',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'active',
                'start_date' => '2026-08-10',
                'remarks' => 'Dean office clerical & capstone room scheduling.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 36.0, 'remarks' => 'Faculty consultation schedule posting'],
                    ['month' => 9, 'year' => 2026, 'hours' => 38.0, 'remarks' => 'Department event registration'],
                    ['month' => 10, 'year' => 2026, 'hours' => 22.0, 'remarks' => 'Lab equipment borrowing logs'],
                ],
            ],
            [
                'office' => 'Student Development & Activities Office (SDAO)',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'active',
                'start_date' => '2026-09-01',
                'remarks' => 'Mid-term onboarded SA supporting student events.',
                'logs' => [
                    ['month' => 9, 'year' => 2026, 'hours' => 20.0, 'remarks' => 'Initial onboarding & filing'],
                    ['month' => 10, 'year' => 2026, 'hours' => 24.0, 'remarks' => 'Student org permit tracking'],
                    ['month' => 11, 'year' => 2026, 'hours' => 14.0, 'remarks' => 'Inventory of SDAO event supplies'],
                ],
            ],
            [
                'office' => 'Learning Resource Center (Library)',
                'monthly' => 40.0,
                'term' => 160.0,
                'status' => 'inactive',
                'start_date' => '2026-08-03',
                'remarks' => 'On temporary academic leave for practicum.',
                'logs' => [
                    ['month' => 8, 'year' => 2026, 'hours' => 26.0, 'remarks' => 'Morning shelving shift'],
                    ['month' => 9, 'year' => 2026, 'hours' => 18.0, 'remarks' => 'Partial month prior to academic leave'],
                ],
            ],
        ];

        foreach ($students as $index => $student) {
            $profile = $profiles[$index % count($profiles)];

            $assistant = StudentAssistant::create([
                'student_id' => $student->id,
                'assigned_office' => $profile['office'],
                'monthly_quota_hours' => $profile['monthly'],
                'term_quota_hours' => $profile['term'],
                'status' => $profile['status'],
                'start_date' => $profile['start_date'],
                'remarks' => $profile['remarks'],
            ]);

            foreach ($profile['logs'] as $logIdx => $logData) {
                StudentAssistantLog::create([
                    'student_assistant_id' => $assistant->id,
                    'month' => $logData['month'],
                    'year' => $logData['year'],
                    'hours_rendered' => $logData['hours'],
                    'dtr_reference' => sprintf(
                        'DTR-%d-%02d-%03d',
                        $logData['year'],
                        $logData['month'],
                        ($index + 1) * 10 + $logIdx + 1
                    ),
                    'remarks' => $logData['remarks'],
                    'recorded_by' => $recorderId,
                ]);
            }
        }
    }
}
