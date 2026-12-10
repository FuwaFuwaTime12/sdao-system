<?php

namespace App\Http\Controllers;

use App\Models\DrugTestRecord;
use App\Models\Intervention;
use App\Models\Student;
use App\Services\PdfReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DrugTestController extends Controller
{
    public function index(Request $request)
    {
        $records = $this->buildFilteredQuery($request)
            ->paginate(15)
            ->withQueryString();
        $tests = $records;

        return view('drug-tests.index', compact('records', 'tests'));
    }

    public function create()
    {
        $students = Student::orderBy('last_name')->get();

        return view('drug-tests.create', compact('students'));
    }

    public function store(Request $request)
    {
        $mode = $request->input('status', 'completed');

        if ($mode === 'scheduled') {
            $validated = $request->validate([
                'student_id'     => 'required|exists:students,id',
                'scheduled_date' => 'required|date|after_or_equal:today',
            ]);

            DrugTestRecord::create([
                'student_id'        => $validated['student_id'],
                'scheduled_date'    => $validated['scheduled_date'],
                'status'            => 'scheduled',
                'test_date'         => null,
                'result'            => null,
                'substance_flagged' => null,
                'recorded_by'       => auth()->id(),
            ]);

            return redirect()->route('drug-tests.index')
                ->with('success', 'Drug test schedule recorded successfully.');
        }

        $validated = $request->validate([
            'student_id'        => 'required|exists:students,id',
            'scheduled_date'    => 'nullable|date',
            'test_date'         => 'required|date|before_or_equal:today',
            'result'            => 'required|in:negative,positive',
            'substance_flagged' => 'nullable|string|max:255|required_if:result,positive',
        ]);

        $record = DrugTestRecord::create([
            'student_id'        => $validated['student_id'],
            'scheduled_date'    => $validated['scheduled_date'] ?? null,
            'status'            => 'completed',
            'test_date'         => $validated['test_date'],
            'result'            => $validated['result'],
            'substance_flagged' => $validated['result'] === 'positive' ? $validated['substance_flagged'] : null,
            'recorded_by'       => auth()->id(),
        ]);

        if ($record->result === 'positive') {
            $this->ensureInterventionForPositiveResult($record);
        }

        return redirect()->route('drug-tests.index')
            ->with('success', 'Drug test record saved successfully.');
    }

    public function show(DrugTestRecord $record)
    {
        $record->load(['student', 'recordedBy', 'intervention']);
        $test = $record;

        return view('drug-tests.show', compact('record', 'test'));
    }

    public function recordResult(Request $request, DrugTestRecord $record)
    {
        $validated = $request->validate([
            'test_date'         => 'required|date|before_or_equal:today',
            'result'            => 'required|in:negative,positive',
            'substance_flagged' => 'nullable|string|max:255|required_if:result,positive',
        ]);

        $record->update([
            'status'            => 'completed',
            'test_date'         => $validated['test_date'],
            'result'            => $validated['result'],
            'substance_flagged' => $validated['result'] === 'positive' ? $validated['substance_flagged'] : null,
        ]);

        if ($record->result === 'positive') {
            $this->ensureInterventionForPositiveResult($record);
        }

        return redirect()->route('drug-tests.show', $record)
            ->with('success', 'Drug test result recorded successfully.');
    }

    public function exportPdf(Request $request, PdfReportService $pdf)
    {
        $records = $this->buildFilteredQuery($request)->get();

        $totalCount = $records->count();
        $scheduledCount = $records->where('status', 'scheduled')->count();
        $negativeCount = $records->where('result', 'negative')->count();
        $positiveCount = $records->where('result', 'positive')->count();

        $rows = [];
        foreach ($records as $record) {
            $isScheduled = $record->status === 'scheduled';
            $dateLabel = $isScheduled
                ? ($record->scheduled_date ? $record->scheduled_date->format('M d, Y') . ' (Sched)' : 'TBD')
                : ($record->test_date ? $record->test_date->format('M d, Y') : '-');

            $resultLabel = $isScheduled
                ? 'Pending'
                : ucfirst((string) ($record->result ?? 'Pending'));

            $interventionLabel = $record->intervention
                ? ucfirst((string) $record->intervention->status)
                : ($record->result === 'positive' ? 'Required' : 'N/A');

            $rows[] = [
                (string) ($record->student->student_number ?? '-'),
                (string) ($record->student->name ?? 'Unknown Student'),
                $isScheduled ? 'Scheduled' : 'Completed',
                $dateLabel,
                $resultLabel,
                $interventionLabel,
                (string) ($record->recordedBy->name ?? 'System'),
            ];
        }

        $filterParts = [];
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }
        if ($request->filled('result')) {
            $filterParts[] = 'Result: ' . ucfirst((string) $request->input('result'));
        }

        $meta = [
            'Generated'     => now()->format('F d, Y h:i A'),
            'Prepared By'   => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope'  => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All Drug Testing Records',
            'Privacy Class' => 'Confidential (RA 10173)',
        ];

        $kpis = [
            [
                'label' => 'Total Records',
                'value' => (string) $totalCount,
                'sub'   => 'Active filter scope',
            ],
            [
                'label' => 'Scheduled Tests',
                'value' => (string) $scheduledCount,
                'sub'   => 'Awaiting test results',
            ],
            [
                'label' => 'Negative Results',
                'value' => (string) $negativeCount,
                'sub'   => 'Cleared tests',
            ],
            [
                'label' => 'Positive Results',
                'value' => (string) $positiveCount,
                'sub'   => '6-month intervention required',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 85.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 145.0, 'align' => 'left'],
            ['label' => 'Status', 'width' => 80.0, 'align' => 'center'],
            ['label' => 'Schedule / Test Date', 'width' => 115.0, 'align' => 'center'],
            ['label' => 'Result', 'width' => 75.0, 'align' => 'center'],
            ['label' => 'Intervention', 'width' => 100.0, 'align' => 'center'],
            ['label' => 'Recorded By', 'width' => 120.0, 'align' => 'left'],
        ];

        $pdfBytes = $pdf->generateTableReport(
            'Drug Testing Management Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'CONFIDENTIAL - Protected under RA 10173 (Data Privacy Act of 2012). Authorized NU Laguna SDAO personnel only.',
            true
        );

        $filename = 'drug-testing-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => strlen($pdfBytes),
            'Cache-Control'       => 'private, no-store, max-age=0',
        ]);
    }

    protected function buildFilteredQuery(Request $request): Builder
    {
        $query = DrugTestRecord::with(['student', 'recordedBy', 'intervention']);

        if ($request->filled('status') && in_array($request->input('status'), ['scheduled', 'completed'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('result') && in_array($request->input('result'), ['negative', 'positive'], true)) {
            $query->where('result', $request->input('result'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('student', function (Builder $q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        return $query->latest();
    }

    protected function ensureInterventionForPositiveResult(DrugTestRecord $record): void
    {
        if ($record->intervention()->exists()) {
            return;
        }

        $startDate = Carbon::parse($record->test_date)->addDay();
        $endDate = (clone $startDate)->addMonths(6);

        Intervention::create([
            'student_id'              => $record->student_id,
            'drug_test_id'            => $record->id,
            'intervention_start_date' => $startDate->format('Y-m-d'),
            'intervention_end_date'   => $endDate->format('Y-m-d'),
            'status'                  => 'ongoing',
            'notes'                   => 'Mandatory 6-month counseling and intervention program initiated.',
        ]);
    }
}
