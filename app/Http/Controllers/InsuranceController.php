<?php

namespace App\Http\Controllers;

use App\Mail\InsuranceStatusMail;
use App\Models\InsuranceClaim;
use App\Models\Student;
use App\Services\PdfReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class InsuranceController extends Controller
{
    public function index(Request $request)
    {
        $claims = $this->buildFilteredQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('insurance.index', compact('claims'));
    }

    public function exportPdf(Request $request, PdfReportService $pdf)
    {
        $claims = $this->buildFilteredQuery($request)->latest()->get();

        $totalCount = $claims->count();
        $approvedCount = $claims->where('status', 'approved')->count();
        $pendingCount = $claims->where('status', 'pending')->count();
        $disapprovedCount = $claims->where('status', 'disapproved')->count();

        $filterParts = [];
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Prepared By' => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope' => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All Student Insurance Claims',
            'Total Records' => $totalCount . ' claim(s)',
        ];

        $kpis = [
            [
                'label' => 'Total Claims',
                'value' => (string) $totalCount,
                'sub' => 'Active filter scope',
            ],
            [
                'label' => 'Approved',
                'value' => (string) $approvedCount,
                'sub' => 'Approved claims',
            ],
            [
                'label' => 'Pending Review',
                'value' => (string) $pendingCount,
                'sub' => 'Awaiting decision',
            ],
            [
                'label' => 'Disapproved',
                'value' => (string) $disapprovedCount,
                'sub' => 'Disapproved claims',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 80.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 135.0, 'align' => 'left'],
            ['label' => 'Incident Date', 'width' => 80.0, 'align' => 'center'],
            ['label' => 'Incident Description', 'width' => 195.0, 'align' => 'left'],
            ['label' => 'Date Filed', 'width' => 75.0, 'align' => 'center'],
            ['label' => 'Status', 'width' => 75.0, 'align' => 'center'],
            ['label' => 'Turnaround', 'width' => 80.0, 'align' => 'center'],
        ];

        $rows = [];
        foreach ($claims as $claim) {
            $rows[] = [
                (string) ($claim->student?->student_number ?? 'N/A'),
                (string) ($claim->student?->name ?? 'Unknown Student'),
                $claim->incident_date ? \Carbon\Carbon::parse($claim->incident_date)->format('M d, Y') : '-',
                (string) ($claim->incident_description ?? ''),
                $claim->created_at?->format('M d, Y') ?? '-',
                ucfirst((string) $claim->status),
                $claim->turnaround_time ?? '-',
            ];
        }

        $pdfBytes = $pdf->generateTableReport(
            'Student Insurance Claims Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Official SDAO Student Insurance Claims record generated via SDAOne Portal.',
            true
        );

        $filename = 'student-insurance-claims-report-' . now()->format('Ymd') . '.pdf';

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
        return view('insurance.create', compact('students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id'           => 'required|exists:students,id',
            'incident_description' => 'required|string|max:5000',
            'incident_date'        => 'required|date|before_or_equal:today',
            'remarks'              => 'nullable|string|max:2000',
        ]);

        $validated['status'] = 'pending';
        InsuranceClaim::create($validated);

        return redirect()->route('insurance.index')->with('success', 'Insurance claim submitted successfully.');
    }

    public function show(InsuranceClaim $claim)
    {
        $claim->load('student');
        return view('insurance.show', compact('claim'));
    }

    public function updateStatus(Request $request, InsuranceClaim $claim)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,approved,disapproved',
            'remarks' => [
                'nullable',
                'string',
                \Illuminate\Validation\Rule::requiredIf(fn() => in_array($request->status, ['pending', 'disapproved'])),
            ],
        ], [
            'remarks.required' => 'Please provide remarks/justification explaining why this claim is pending or disapproved.',
        ]);

        $decidedAt = in_array($validated['status'], ['approved', 'disapproved']) ? now() : null;

        $claim->update([
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? $claim->remarks,
            'processed_by' => auth()->id(),
            'decided_at' => $decidedAt,
        ]);

        try {
            if ($claim->student && $claim->student->email && $validated['status'] !== 'pending') {
                Mail::to($claim->student->email)->send(new InsuranceStatusMail($claim));
            }
        } catch (\Throwable $e) {
            // Local mail transport fallback
        }

        return back()->with('success', 'Insurance claim status updated successfully.');
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = InsuranceClaim::with('student');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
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
