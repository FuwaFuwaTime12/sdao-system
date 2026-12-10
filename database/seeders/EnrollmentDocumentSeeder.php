<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EnrollmentDocument;
use App\Models\Student;

class EnrollmentDocumentSeeder extends Seeder
{
    public function run(): void
    {
        $students = Student::all();
        $formTypes = ['Drug_Testing_Waiver', 'Photography_Consent', 'Non_Fraternity_Contract'];

        foreach ($students as $student) {
            $numDocs = rand(0, 3);
            if ($numDocs > 0) {
                $selectedForms = (array) array_rand(array_flip($formTypes), $numDocs);
                foreach ($selectedForms as $formType) {
                    $docDate = now()->subDays(rand(5, 75));
                    EnrollmentDocument::create([
                        'student_id' => $student->id,
                        'form_type' => $formType,
                        'file_path' => 'seeded/placeholder.pdf',
                        'original_filename' => $formType . '.pdf',
                        'uploaded_by' => 1,
                        'created_at' => $docDate,
                        'updated_at' => $docDate,
                    ]);
                }
            }
        }
    }
}


