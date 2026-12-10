<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use Faker\Factory as Faker;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('en_PH');
        $programs = ['BS Computer Science', 'BS Information Technology', 'BS Nursing', 'BS Accountancy', 'BS Psychology', 'BS Business Administration', 'BSED', 'BEED'];

        $usedEmails = [];

        for ($i = 1; $i <= 50; $i++) {
            $yearLevel = $faker->numberBetween(1, 4);
            $entryYear = 2027 - $yearLevel; // Year 1: 2026, Year 2: 2025, Year 3: 2024, Year 4: 2023
            $firstName = $faker->firstName;
            $lastName = $faker->lastName;
            $studentNumber = $entryYear . '-' . (1010000 + ($i * 317));

            $baseHandle = strtolower(preg_replace('/[^a-zA-Z]/', '', $lastName) . substr(preg_replace('/[^a-zA-Z]/', '', $firstName), 0, 2));
            if ($baseHandle === '') {
                $baseHandle = 'student' . $i;
            }
            $handle = $baseHandle;
            $suffix = 2;
            while (in_array($handle, $usedEmails, true)) {
                $handle = $baseHandle . $suffix;
                $suffix++;
            }
            $usedEmails[] = $handle;

            Student::create([
                'student_number' => $studentNumber,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $handle . '@students.nu-laguna.edu.ph',
                'program' => $faker->randomElement($programs),
                'year_level' => $yearLevel,
            ]);
        }
    }
}

