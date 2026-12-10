<?php

namespace App\Http\Controllers;

use App\Models\Intervention;
use App\Services\PdfReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InterventionController extends Controller
{
    public function index(Request $request)
    {
        $interventions = $this->buildFilteredQuery($request)
            ->paginate(15)
            ->withQueryString();

        foreach ($interventions as $intervention) {
            $startDate = $intervention->intervention_start_date ?? now();
            $intervention->days_elapsed = Carbon::parse($startDate)->diffInDays(now());
        }

        return view('interventions.index', compact('interventions'));
    }

    public function show(Intervention $intervention)
    {
        $intervention->load(['student', 'drugTest', 'activities']);

        return view('interventions.show', compact('intervention'));
    }

    public function update(Request $request, Intervention $intervention)
    {
        $validated = $request->validate([
            'status' => 'required|in:ongoing,completed,dropped',
            'notes'  => 'nullable|string',
        ]);

        // Business rule: cannot mark as 'completed' unless the 6-month program has fully elapsed (100%).
        if ($validated['status'] === 'completed') {
            $end = Carbon::parse($intervention->intervention_end_date);
            if (now()->lt($end)) {
                $start       = Carbon::parse($intervention->intervention_start_date);
                $totalDays   = $start->diffInDays($end);
                $elapsedDays = $start->diffInDays(now());
                $percentage  = $totalDays > 0 ? min(100, round(($elapsedDays / $totalDays) * 100)) : 0;

                return back()->withErrors([
                    'status' => "Cannot mark as Completed. The intervention program is only {$percentage}% complete. "
                              . "The program must reach 100% (end date: {$end->format('F d, Y')}) before it can be marked as completed.",
                ])->withInput();
            }
        }

        $intervention->update($validated);

        return back()->with('success', 'Intervention updated successfully.');
    }

    public function storeActivity(Request $request, Intervention $intervention)
    {
        $validated = $request->validate([
            'activity_date'  => 'required|date',
            'activity_title' => 'required|string|max:255',
            'status'         => 'required|in:scheduled,completed,missed',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $intervention->activities()->create($validated);

        return redirect()->route('interventions.show', $intervention)
            ->with('success', 'Intervention activity logged successfully.');
    }

    public function exportPdf(Request $request, PdfReportService $pdf)
    {
        $interventions = $this->buildFilteredQuery($request)->get();

        $totalCount     = $interventions->count();
        $ongoingCount   = $interventions->where('status', 'ongoing')->count();
        $completedCount = $interventions->where('status', 'completed')->count();
        $droppedCount   = $interventions->where('status', 'dropped')->count();

        $rows = [];
        $now = now();

        foreach ($interventions as $intervention) {
            $start = Carbon::parse($intervention->intervention_start_date);
            $end   = Carbon::parse($intervention->intervention_end_date);

            $totalDays = max(1, $start->diffInDays($end));
            $elapsedDays = $start->gt($now) ? 0 : $start->diffInDays($now->lt($end) ? $now : $end);
            $pct = (int) min(100, round(($elapsedDays / $totalDays) * 100));

            $rows[] = [
                (string) ($intervention->student->student_number ?? '-'),
                (string) ($intervention->student->name ?? 'Unknown Student'),
                $start->format('M d, Y'),
                $end->format('M d, Y'),
                "{$elapsedDays}d / {$totalDays}d ({$pct}%)",
                (string) ($intervention->activities_count ?? 0) . ' logged',
                ucfirst((string) $intervention->status),
            ];
        }

        $filterParts = [];
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . trim((string) $request->input('search'));
        }
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }

        $meta = [
            'Generated'     => now()->format('F d, Y h:i A'),
            'Prepared By'   => auth()->user()?->name ?? 'SDAO Staff',
            'Filter Scope'  => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All Intervention Programs',
            'Privacy Class' => 'Confidential (RA 10173)',
        ];

        $kpis = [
            [
                'label' => 'Total Programs',
                'value' => (string) $totalCount,
                'sub'   => '6-month mandatory monitoring',
            ],
            [
                'label' => 'Ongoing',
                'value' => (string) $ongoingCount,
                'sub'   => 'Active interventions',
            ],
            [
                'label' => 'Completed',
                'value' => (string) $completedCount,
                'sub'   => 'Program finished',
            ],
            [
                'label' => 'Dropped',
                'value' => (string) $droppedCount,
                'sub'   => 'Terminated / discontinued',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 85.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 150.0, 'align' => 'left'],
            ['label' => 'Start Date', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Expected End', 'width' => 85.0, 'align' => 'center'],
            ['label' => 'Timeline Progress', 'width' => 125.0, 'align' => 'center'],
            ['label' => 'Activities', 'width' => 95.0, 'align' => 'center'],
            ['label' => 'Status', 'width' => 95.0, 'align' => 'center'],
        ];

        $pdfBytes = $pdf->generateTableReport(
            '6-Month Mandatory Intervention Monitoring Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'CONFIDENTIAL - Protected under RA 10173 (Data Privacy Act of 2012). Authorized NU Laguna SDAO personnel only.',
            true
        );

        $filename = 'interventions-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => strlen($pdfBytes),
            'Cache-Control'       => 'private, no-store, max-age=0',
        ]);
    }

    protected function buildFilteredQuery(Request $request): Builder
    {
        $query = Intervention::with(['student', 'drugTest'])
            ->withCount('activities')
            ->orderByRaw("CASE WHEN status = 'ongoing' THEN 1 ELSE 2 END")
            ->latest();

        if ($request->filled('status') && in_array($request->input('status'), ['ongoing', 'completed', 'dropped'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('student', function (Builder $q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
