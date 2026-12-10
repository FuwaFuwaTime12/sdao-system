<?php

namespace Database\Seeders;

use App\Models\Locker;
use App\Models\Student;
use Illuminate\Database\Seeder;

class LockerSeeder extends Seeder
{
    public function run(): void
    {
        $floorConfigs = [
            [
                'floor' => '1st Floor',
                'location' => 'Campus Building - 1st Floor, Set A',
                'count' => 14,
            ],
            [
                'floor' => '2nd Floor',
                'location' => 'Campus Building - 2nd Floor, Set B',
                'count' => 13,
            ],
            [
                'floor' => '5th Floor',
                'location' => 'Campus Building - 5th Floor, Set C',
                'count' => 13,
            ],
        ];

        $students = Student::inRandomOrder()->limit(15)->get();
        $studentIndex = 0;
        $lockerNumber = 1;

        foreach ($floorConfigs as $config) {
            for ($i = 1; $i <= $config['count']; $i++) {
                $status = 'available';
                $studentId = null;
                $assignedAt = null;

                if ($lockerNumber <= 20) {
                    $status = 'available';
                } elseif ($lockerNumber <= 35) {
                    $status = 'occupied';
                    $studentId = $students[$studentIndex]->id ?? null;
                    $assignedAt = now()->subDays(rand(2, 45));
                    $studentIndex++;
                } else {
                    $status = 'maintenance';
                }

                Locker::create([
                    'locker_number' => 'L' . str_pad((string) $lockerNumber, 3, '0', STR_PAD_LEFT),
                    'location' => $config['location'],
                    'floor' => $config['floor'],
                    'status' => $status,
                    'student_id' => $studentId,
                    'assigned_at' => $assignedAt,
                ]);

                $lockerNumber++;
            }
        }
    }
}
