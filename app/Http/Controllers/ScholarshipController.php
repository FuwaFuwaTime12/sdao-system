<?php

namespace App\Http\Controllers;

use App\Mail\ScholarshipStatusMail;
use App\Models\ScholarshipApplication;
use App\Models\Student;
use App\Services\PdfReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ScholarshipController extends Controller
{
    public function index(Request $request)
    {
        $scholarships = $this->buildFilteredQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $applications = $scholarships;

        return view('scholarships.index', compact('scholarships', 'applications'));
    }

    public function exportPdf(Request $request, PdfReportService $pdf)
    {
        $applications = $this->buildFilteredQuery($request)->latest()->get();

        $totalCount = $applications->count();
        $approvedCount = $applications->where('status', 'approved')->count();
        $pendingCount = $applications->where('status', 'pending')->count();
        $disapprovedCount = $applications->where('status', 'disapproved')->count();
        $eligibleCount = $applications->filter(
            fn (ScholarshipApplication $app) => $app->eligibility_verified || $app->eligibility_status === 'eligible'
        )->count();

        $filterParts = [];
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('type')) {
            $typeLabel = in_array($request->input('type'), ['INR', 'Iskolar_ni_Rizal'], true)
                ? 'Iskolar ni Rizal (INR)'
                : (string) $request->input('type');
            $filterParts[] = 'Type: ' . $typeLabel;
        }
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }
        if ($request->filled('eligibility_status')) {
            $filterParts[] = 'Eligibility: ' . ucfirst((string) $request->input('eligibility_status'));
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Prepared By' => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope' => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All External Scholarship Applications',
            'Total Records' => $totalCount . ' application(s)',
        ];

        $kpis = [
            [
                'label' => 'Total Applications',
                'value' => (string) $totalCount,
                'sub' => 'CHED & Iskolar ni Rizal (INR)',
            ],
            [
                'label' => 'Approved',
                'value' => (string) $approvedCount,
                'sub' => $disapprovedCount . ' disapproved',
            ],
            [
                'label' => 'Pending Review',
                'value' => (string) $pendingCount,
                'sub' => 'Awaiting final decision',
            ],
            [
                'label' => 'Eligibility Verified',
                'value' => (string) $eligibleCount,
                'sub' => 'Verified / eligible applicants',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 80.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 135.0, 'align' => 'left'],
            ['label' => 'Scholarship', 'width' => 115.0, 'align' => 'left'],
            ['label' => 'Term / A.Y.', 'width' => 105.0, 'align' => 'left'],
            ['label' => 'Eligibility', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Status', 'width' => 75.0, 'align' => 'center'],
            ['label' => 'Date Filed', 'width' => 70.0, 'align' => 'center'],
            ['label' => 'Turnaround', 'width' => 55.0, 'align' => 'center'],
        ];

        $rows = [];
        foreach ($applications as $app) {
            $eligibilityText = $app->eligibility_label;
            if ($app->eligibility_verified && $app->eligibility_status !== 'eligible') {
                $eligibilityText .= ' (Verified)';
            }

            $rows[] = [
                (string) ($app->student?->student_number ?? 'N/A'),
                (string) ($app->student?->name ?? 'Unknown Student'),
                $app->type_label,
                trim($app->semester . ' Sem, ' . $app->academic_year),
                $eligibilityText,
                ucfirst((string) $app->status),
                $app->created_at?->format('M d, Y') ?? '-',
                $app->turnaround_time ?? '-',
            ];
        }

        $pdfBytes = $pdf->generateTableReport(
            'External Scholarship Applications Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Official SDAO External Scholarship record (CHED & Iskolar ni Rizal) generated via SDAOne Portal.',
            true
        );

        $filename = 'external-scholarships-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function create()
    {
        $students = Student::orderBy('last_name')->get();
        return view('scholarships.create', compact('students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'scholarship_type' => 'nullable|string',
            'type' => 'nullable|string',
            'semester' => 'nullable|string',
            'academic_year' => 'required|string',
            'remarks' => 'nullable|string',
            'eligibility_verified' => 'nullable|boolean',
            'eligibility_status' => 'nullable|in:pending,eligible,incomplete,ineligible',
            'eligibility_notes' => 'nullable|string|max:2000',
        ]);

        $scholarshipType = $validated['scholarship_type'] ?? $validated['type'] ?? 'CHED';
        if ($scholarshipType === 'INR') {
            $scholarshipType = 'Iskolar_ni_Rizal';
        }

        $eligibilityVerified = $request->boolean('eligibility_verified');
        $eligibilityStatus = $validated['eligibility_status'] ?? ($eligibilityVerified ? 'eligible' : 'pending');

        ScholarshipApplication::create([
            'student_id' => $validated['student_id'],
            'scholarship_type' => $scholarshipType,
            'semester' => $validated['semester'] ?? '1st Semester',
            'academic_year' => $validated['academic_year'],
            'status' => 'pending',
            'eligibility_verified' => $eligibilityVerified,
            'eligibility_status' => $eligibilityStatus,
            'eligibility_notes' => $validated['eligibility_notes'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()->route('scholarships.index')->with('success', 'Scholarship application recorded successfully.');
    }

    public function show(ScholarshipApplication $application)
    {
        $application->load('student');
        $scholarship = $application;
        return view('scholarships.show', compact('application', 'scholarship'));
    }

    public function updateEligibility(Request $request, ScholarshipApplication $application)
    {
        $validated = $request->validate([
            'eligibility_status' => 'required|in:pending,eligible,incomplete,ineligible',
            'eligibility_verified' => 'nullable|boolean',
            'eligibility_notes' => 'nullable|string|max:2000',
        ]);

        $application->update([
            'eligibility_status' => $validated['eligibility_status'],
            'eligibility_verified' => $request->has('eligibility_verified')
                ? $request->boolean('eligibility_verified')
                : ($validated['eligibility_status'] === 'eligible'),
            'eligibility_notes' => $validated['eligibility_notes'] ?? null,
        ]);

        return back()->with('success', 'Applicant eligibility check updated successfully.');
    }

    public function updateStatus(Request $request, ScholarshipApplication $application)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,approved,disapproved',
            'remarks' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::requiredIf(fn() => in_array($request->status, ['pending', 'disapproved'])),
            ],
            'eligibility_status' => 'nullable|in:pending,eligible,incomplete,ineligible',
            'eligibility_verified' => 'nullable|boolean',
            'eligibility_notes' => 'nullable|string|max:2000',
        ], [
            'remarks.required' => 'Please provide remarks/justification explaining why this application is pending or disapproved.',
        ]);

        $decidedAt = in_array($validated['status'], ['approved', 'disapproved']) ? now() : null;

        $updateData = [
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? $application->remarks,
            'processed_by' => auth()->id(),
            'decided_at' => $decidedAt,
        ];

        if ($request->has('eligibility_status')) {
            $updateData['eligibility_status'] = $validated['eligibility_status'];
        }
        if ($request->has('eligibility_verified')) {
            $updateData['eligibility_verified'] = $request->boolean('eligibility_verified');
        }
        if ($request->has('eligibility_notes')) {
            $updateData['eligibility_notes'] = $validated['eligibility_notes'];
        }

        $application->update($updateData);

        try {
            if ($application->student && $application->student->email && $validated['status'] !== 'pending') {
                Mail::to($application->student->email)->send(new ScholarshipStatusMail($application));
            }
        } catch (\Throwable $e) {
            // Mailpit offline in local testing is gracefully caught
        }

        return back()->with('success', 'Status updated and notification recorded.');
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = ScholarshipApplication::with('student');

        if ($request->filled('type')) {
            $type = $request->type === 'INR' ? 'Iskolar_ni_Rizal' : $request->type;
            $query->where('scholarship_type', $type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('eligibility_status')) {
            $query->where('eligibility_status', $request->eligibility_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
