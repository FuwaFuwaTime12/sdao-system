<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    /**
     * Show the form to add a new student.
     */
    public function create()
    {
        return view('students.create');
    }

    /**
     * Store a newly created student, enforcing unique student_number.
     * Same name is allowed (different people can share a name),
     * but student ID number must be unique across the system.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_number' => [
                'required',
                'string',
                'max:30',
                // Uniqueness is enforced on student_number ONLY — not on name.
                Rule::unique('students', 'student_number'),
            ],
            'first_name'  => 'required|string|max:100',
            'last_name'   => 'required|string|max:100',
            'email'       => [
                'required',
                'email',
                'max:191',
                Rule::unique('students', 'email'),
            ],
            'program'     => 'required|string|max:100',
            'year_level'  => 'required|integer|min:1|max:5',
        ], [
            'student_number.unique' => 'A student with this ID number already exists in the system.',
            'email.unique'          => 'This email address is already registered to another student.',
        ]);

        Student::create($validated);

        return redirect()->route('documents.index')
            ->with('success', "Student {$validated['first_name']} {$validated['last_name']} ({$validated['student_number']}) added successfully.");
    }
}
