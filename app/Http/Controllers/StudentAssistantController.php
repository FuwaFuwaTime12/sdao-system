<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentAssistant;
use App\Models\StudentAssistantLog;
use App\Services\PdfReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentAssistantController extends Controller
{
    public function index(Request $request)
    {
        $filteredQuery = $this->buildFilteredQuery($request);

        $allMatching = (clone $filteredQuery)->get();
        $totalAssistants = $allMatching->count();
        $activeAssistants = $allMatching->where('status', 'active')->count();
        $totalHoursRendered = round((float) $allMatching->sum(fn (StudentAssistant $sa) => $sa->total_hours_rendered), 1);
        $avgUtilizationPct = $totalAssistants > 0
            ? (int) round($allMatching->avg(fn (StudentAssistant $sa) => $sa->quota_progress_pct))
            : 0;

        $assistants = $filteredQuery
            ->latest()
            ->paginate(15)
            ->appends($request->query());

        $availableOffices = $this->availableOffices();

        return view('student-assistants.index', compact(
            'assistants',
            'availableOffices',
            'totalAssistants',
            'activeAssistants',
            'totalHoursRendered',
            'avgUtilizationPct'
        ));
    }

    public function create()
    {
        $students = Student::orderBy('last_name')->orderBy('first_name')->get();
        $offices = StudentAssistant::OFFICES;

        return view('student-assistants.create', compact('students', 'offices'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'assigned_office' => 'required|string|max:255',
            'monthly_quota_hours' => 'required|numeric|min:1|max:250',
            'term_quota_hours' => 'required|numeric|min:1|max:1000',
            'status' => 'nullable|in:active,inactive,completed',
            'start_date' => 'required|date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        StudentAssistant::create([
            'student_id' => $validated['student_id'],
            'assigned_office' => $validated['assigned_office'],
            'monthly_quota_hours' => $validated['monthly_quota_hours'],
            'term_quota_hours' => $validated['term_quota_hours'],
            'status' => $validated['status'] ?? 'active',
            'start_date' => $validated['start_date'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('student-assistants.index')
            ->with('success', 'Student Assistant profile registered successfully.');
    }

    public function show(StudentAssistant $studentAssistant)
    {
        $studentAssistant->load(['student', 'logs.recorder']);
        $offices = StudentAssistant::OFFICES;

        $monthlyTotals = $studentAssistant->logs
            ->groupBy(fn (StudentAssistantLog $log) => sprintf('%04d-%02d', $log->year, $log->month))
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'period' => $first->period_label,
                    'hours' => round((float) $group->sum('hours_rendered'), 2),
                    'entries' => $group->count(),
                ];
            })
            ->values();

        return view('student-assistants.show', compact('studentAssistant', 'offices', 'monthlyTotals'));
    }

    public function update(Request $request, StudentAssistant $studentAssistant)
    {
        $validated = $request->validate([
            'assigned_office' => 'required|string|max:255',
            'monthly_quota_hours' => 'required|numeric|min:1|max:250',
            'term_quota_hours' => 'required|numeric|min:1|max:1000',
            'status' => 'required|in:active,inactive,completed',
            'start_date' => 'nullable|date',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $studentAssistant->update([
            'assigned_office' => $validated['assigned_office'],
            'monthly_quota_hours' => $validated['monthly_quota_hours'],
            'term_quota_hours' => $validated['term_quota_hours'],
            'status' => $validated['status'],
            'start_date' => $validated['start_date'] ?? $studentAssistant->start_date,
            'remarks' => array_key_exists('remarks', $validated) ? $validated['remarks'] : $studentAssistant->remarks,
        ]);

        return back()->with('success', 'Student Assistant profile updated successfully.');
    }

    public function storeLog(Request $request, StudentAssistant $studentAssistant)
    {
        $validated = $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|between:2020,2100',
            'hours_rendered' => 'required|numeric|min:0.5|max:300',
            'office_coordinator' => 'nullable|string|max:150',
            'dtr_reference' => 'nullable|string|max:100',
            'dtr_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'remarks' => 'nullable|string|max:500',
        ]);

        $dtrFilePath = null;
        $dtrFileName = null;

        if ($request->hasFile('dtr_file')) {
            $file = $request->file('dtr_file');
            $dtrFilePath = $file->store('student_assistant_logs/' . $studentAssistant->id, 'local');
            $dtrFileName = $file->getClientOriginalName();
        }

        StudentAssistantLog::create([
            'student_assistant_id' => $studentAssistant->id,
            'month' => (int) $validated['month'],
            'year' => (int) $validated['year'],
            'hours_rendered' => $validated['hours_rendered'],
            'dtr_reference' => $validated['dtr_reference'] ?? null,
            'dtr_file_path' => $dtrFilePath,
            'dtr_file_name' => $dtrFileName,
            'office_coordinator' => $validated['office_coordinator'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        return back()->with('success', $dtrFilePath
            ? 'Scanned SA Log Sheet uploaded and monthly DTR hours recorded successfully.'
            : 'Monthly DTR service hours recorded successfully.');
    }

    public function previewLog(StudentAssistantLog $log)
    {
        if (! $log->dtr_file_path || ! Storage::disk('local')->exists($log->dtr_file_path)) {
            abort(404, 'Scanned SA Log Sheet not found.');
        }

        $filename = $log->dtr_file_name ?: basename($log->dtr_file_path);
        $mimeType = Storage::disk('local')->mimeType($log->dtr_file_path) ?: 'application/octet-stream';
        $contents = Storage::disk('local')->get($log->dtr_file_path);

        return response($contents, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function downloadLog(StudentAssistantLog $log)
    {
        if (! $log->dtr_file_path || ! Storage::disk('local')->exists($log->dtr_file_path)) {
            abort(404, 'Scanned SA Log Sheet not found.');
        }

        $filename = $log->dtr_file_name ?: basename($log->dtr_file_path);

        return Storage::disk('local')->download($log->dtr_file_path, $filename);
    }

    public function analytics(Request $request)
    {
        $analytics = $this->buildAnalyticsData($request);

        return view('student-assistants.analytics', compact('analytics'));
    }

    public function exportPdf(Request $request, PdfReportService $pdfReportService)
    {
        $assistants = $this->buildFilteredQuery($request)
            ->orderBy('assigned_office')
            ->latest()
            ->get();

        $totalAssistants = $assistants->count();
        $activeCount = $assistants->where('status', 'active')->count();
        $completedCount = $assistants->where('status', 'completed')->count();
        $totalHours = round((float) $assistants->sum(fn (StudentAssistant $sa) => $sa->total_hours_rendered), 1);
        $totalQuota = round((float) $assistants->sum('term_quota_hours'), 1);
        $overallUtilPct = $totalQuota > 0 ? (int) round(($totalHours / $totalQuota) * 100) : 0;

        $scopeParts = [];
        if ($request->filled('search')) {
            $scopeParts[] = 'Search: "' . trim((string) $request->input('search')) . '"';
        }
        if ($request->filled('office')) {
            $scopeParts[] = 'Office: ' . $request->input('office');
        }
        if ($request->filled('status')) {
            $scopeParts[] = 'Status: ' . ucfirst((string) $request->input('status'));
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Filter Scope' => ! empty($scopeParts) ? implode(' | ', $scopeParts) : 'All Student Assistants',
            'Data Source' => 'Physical DTR / Log Sheets (Staff-Encoded)',
        ];

        $kpis = [
            [
                'label' => 'Total SAs',
                'value' => (string) $totalAssistants,
                'sub' => $activeCount . ' active, ' . $completedCount . ' completed',
            ],
            [
                'label' => 'Total Hours Rendered',
                'value' => number_format($totalHours, 1) . 'h',
                'sub' => 'Across ' . (int) $assistants->sum('logs_count') . ' DTR log entries',
            ],
            [
                'label' => 'Total Term Quota',
                'value' => number_format($totalQuota, 1) . 'h',
                'sub' => 'Combined assigned capacity',
            ],
            [
                'label' => 'Overall Utilization',
                'value' => $overallUtilPct . '%',
                'sub' => 'Cumulative hours vs. quota',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 84.0, 'align' => 'left'],
            ['label' => 'Student Name', 'width' => 130.0, 'align' => 'left'],
            ['label' => 'Assigned Office', 'width' => 176.0, 'align' => 'left'],
            ['label' => 'Status', 'width' => 68.0, 'align' => 'center'],
            ['label' => 'Monthly Quota', 'width' => 70.0, 'align' => 'right'],
            ['label' => 'Rendered / Term', 'width' => 112.0, 'align' => 'right'],
            ['label' => 'Utilization', 'width' => 80.0, 'align' => 'center'],
        ];

        $rows = [];
        foreach ($assistants as $sa) {
            $rows[] = [
                (string) ($sa->student?->student_number ?? '-'),
                (string) ($sa->student?->name ?? 'Unknown Student'),
                (string) $sa->assigned_office,
                ucfirst((string) $sa->status),
                number_format((float) $sa->monthly_quota_hours, 1) . 'h',
                number_format($sa->total_hours_rendered, 1) . 'h / ' . number_format((float) $sa->term_quota_hours, 1) . 'h',
                $sa->quota_progress_pct . '%',
            ];
        }

        $pdfBytes = $pdfReportService->generateTableReport(
            'Student Assistant Roster & Service Hours Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Generated via SDAOne Portal (Staff-encoded physical DTR records).',
            true
        );

        $filename = 'student-assistants-report-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function exportAnalyticsPdf(Request $request, PdfReportService $pdfReportService)
    {
        $analytics = $this->buildAnalyticsData($request);
        $kpisData = $analytics['kpis'];
        $filters = $analytics['filters'];

        $scopeParts = [];
        if (! empty($filters['office'])) {
            $scopeParts[] = 'Office: ' . $filters['office'];
        }
        if (! empty($filters['year'])) {
            $scopeParts[] = 'Year: ' . $filters['year'];
        }
        if (! empty($filters['status'])) {
            $scopeParts[] = 'Status: ' . ucfirst((string) $filters['status']);
        }

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Filter Scope' => ! empty($scopeParts) ? implode(' | ', $scopeParts) : 'All Offices & Years',
            'Data Source' => 'Physical DTR / Log Sheets (Staff-Encoded)',
        ];

        $kpis = [
            [
                'label' => 'SA Cohort',
                'value' => $kpisData['active_assistants'] . ' / ' . $kpisData['total_assistants'],
                'sub' => $kpisData['office_count'] . ' offices represented',
            ],
            [
                'label' => 'Service Hours Rendered',
                'value' => number_format($kpisData['total_hours'], 1) . 'h',
                'sub' => $kpisData['total_logs'] . ' encoded DTR logs',
            ],
            [
                'label' => 'Avg Quota Utilization',
                'value' => $kpisData['avg_utilization_pct'] . '%',
                'sub' => number_format($kpisData['avg_hours_per_sa'], 1) . 'h avg per SA',
            ],
            [
                'label' => 'Quota Met (100%+)',
                'value' => (string) $kpisData['quota_met_count'],
                'sub' => $kpisData['near_quota_count'] . ' near quota (75-99%)',
            ],
        ];

        $columns = [
            ['label' => 'Assigned Office / Department', 'width' => 240.0, 'align' => 'left'],
            ['label' => 'SAs Assigned', 'width' => 84.0, 'align' => 'center'],
            ['label' => 'DTR Logs', 'width' => 84.0, 'align' => 'center'],
            ['label' => 'Total Hours', 'width' => 104.0, 'align' => 'right'],
            ['label' => 'Avg Hours / SA', 'width' => 104.0, 'align' => 'right'],
            ['label' => 'Avg Utilization', 'width' => 104.0, 'align' => 'center'],
        ];

        $rows = [];
        foreach ($analytics['office_breakdown'] as $officeRow) {
            $rows[] = [
                (string) $officeRow['office'],
                (string) $officeRow['sa_count'],
                (string) $officeRow['log_count'],
                number_format((float) $officeRow['total_hours'], 1) . 'h',
                number_format((float) $officeRow['avg_hours'], 1) . 'h',
                $officeRow['avg_utilization_pct'] . '%',
            ];
        }

        $pdfBytes = $pdfReportService->generateTableReport(
            'Student Assistant Descriptive Analytics Summary',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Descriptive workload capacity & service hours analytics generated via SDAOne Portal.',
            true
        );

        $filename = 'student-assistants-analytics-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = StudentAssistant::query()
            ->with('student')
            ->withSum('logs', 'hours_rendered')
            ->withCount('logs');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $outer) use ($search) {
                $outer->where('assigned_office', 'like', "%{$search}%")
                    ->orWhereHas('student', function (Builder $studentQuery) use ($search) {
                        $studentQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('student_number', 'like', "%{$search}%")
                            ->orWhere('program', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('office') && $request->input('office') !== 'all') {
            $query->where('assigned_office', (string) $request->input('office'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', (string) $request->input('status'));
        }

        return $query;
    }

    private function availableOffices(): array
    {
        $dbOffices = StudentAssistant::query()
            ->whereNotNull('assigned_office')
            ->distinct()
            ->orderBy('assigned_office')
            ->pluck('assigned_office')
            ->all();

        $merged = array_values(array_unique(array_merge(StudentAssistant::OFFICES, $dbOffices)));
        sort($merged);

        return $merged;
    }

    private function buildAnalyticsData(Request $request): array
    {
        $selectedOffice = $request->filled('office') && $request->input('office') !== 'all'
            ? (string) $request->input('office')
            : null;
        $selectedYear = $request->filled('year') && $request->input('year') !== 'all'
            ? (int) $request->input('year')
            : null;
        $selectedStatus = $request->filled('status') && $request->input('status') !== 'all'
            ? (string) $request->input('status')
            : null;

        $availableOffices = StudentAssistant::query()
            ->whereNotNull('assigned_office')
            ->distinct()
            ->orderBy('assigned_office')
            ->pluck('assigned_office')
            ->values()
            ->all();

        $availableYears = StudentAssistantLog::query()
            ->distinct()
            ->orderBy('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();

        $assistants = StudentAssistant::with(['student', 'logs'])
            ->when($selectedOffice, fn (Builder $q) => $q->where('assigned_office', $selectedOffice))
            ->when($selectedStatus, fn (Builder $q) => $q->where('status', $selectedStatus))
            ->get();

        $assistantIds = $assistants->pluck('id');

        $logs = StudentAssistantLog::query()
            ->when($assistantIds->isNotEmpty(), fn (Builder $q) => $q->whereIn('student_assistant_id', $assistantIds), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($selectedYear, fn (Builder $q) => $q->where('year', $selectedYear))
            ->get();

        $logsByAssistant = $logs->groupBy('student_assistant_id');

        $totalAssistants = $assistants->count();
        $activeAssistants = $assistants->where('status', 'active')->count();
        $completedAssistants = $assistants->where('status', 'completed')->count();
        $inactiveAssistants = $assistants->where('status', 'inactive')->count();
        $totalHours = round((float) $logs->sum('hours_rendered'), 1);
        $totalLogs = $logs->count();
        $avgHoursPerSa = $totalAssistants > 0 ? round($totalHours / $totalAssistants, 1) : 0.0;

        // Per-SA utilization metrics (scoped to selectedYear if chosen)
        $saMetrics = $assistants->map(function (StudentAssistant $sa) use ($logsByAssistant) {
            $saLogs = $logsByAssistant->get($sa->id, collect());
            $rendered = round((float) $saLogs->sum('hours_rendered'), 1);
            $termQuota = (float) $sa->term_quota_hours;
            $pct = $termQuota > 0 ? min(100, (int) round(($rendered / $termQuota) * 100)) : 0;

            return [
                'id' => $sa->id,
                'name' => $sa->student?->name ?? 'Student Assistant',
                'student_number' => $sa->student?->student_number ?? '-',
                'office' => $sa->assigned_office,
                'status' => $sa->status,
                'rendered_hours' => $rendered,
                'term_quota_hours' => $termQuota,
                'monthly_quota_hours' => (float) $sa->monthly_quota_hours,
                'utilization_pct' => $pct,
                'log_count' => $saLogs->count(),
            ];
        });

        $avgUtilizationPct = $totalAssistants > 0
            ? (int) round((float) $saMetrics->avg('utilization_pct'))
            : 0;

        // 1. Monthly Service Hours Trend (chronological)
        $monthlyGroups = $logs
            ->groupBy(fn (StudentAssistantLog $log) => sprintf('%04d-%02d', $log->year, $log->month))
            ->sortKeys()
            ->map(function ($group, string $ym) {
                [$yr, $mo] = array_map('intval', explode('-', $ym));
                $label = Carbon::createFromDate($yr, $mo, 1)->format('M Y');

                return [
                    'ym' => $ym,
                    'label' => $label,
                    'total_hours' => round((float) $group->sum('hours_rendered'), 1),
                    'log_count' => $group->count(),
                    'sa_count' => $group->pluck('student_assistant_id')->unique()->count(),
                ];
            })
            ->values();

        $monthlyTrend = [
            'labels' => $monthlyGroups->pluck('label')->all(),
            'values' => $monthlyGroups->pluck('total_hours')->all(),
            'sa_counts' => $monthlyGroups->pluck('sa_count')->all(),
        ];

        // 2. Hours by Office / Department
        $palette = ['#1b2453', '#2563eb', '#f5a623', '#10b981', '#0ea5e9', '#6366f1', '#ec4899', '#64748b'];
        $officeBreakdownRaw = $saMetrics
            ->groupBy('office')
            ->map(function ($group, string $office) {
                $saCount = $group->count();
                $officeHours = round((float) $group->sum('rendered_hours'), 1);

                return [
                    'office' => $office,
                    'sa_count' => $saCount,
                    'log_count' => (int) $group->sum('log_count'),
                    'total_hours' => $officeHours,
                    'avg_hours' => $saCount > 0 ? round($officeHours / $saCount, 1) : 0.0,
                    'avg_utilization_pct' => $saCount > 0 ? (int) round((float) $group->avg('utilization_pct')) : 0,
                ];
            })
            ->sortByDesc('total_hours')
            ->values();

        $maxOfficeHours = (float) ($officeBreakdownRaw->first()['total_hours'] ?? 0);
        $officeBreakdown = $officeBreakdownRaw->values()->map(function (array $row, int $idx) use ($maxOfficeHours, $palette) {
            $row['pct_of_top'] = $maxOfficeHours > 0 ? (int) round(($row['total_hours'] / $maxOfficeHours) * 100) : 0;
            $row['color'] = $palette[$idx % count($palette)];

            return $row;
        })->all();

        // 3. Quota Utilization Distribution (4 capacity bands)
        $bandConfig = [
            'quota_met' => [
                'label' => 'Quota Met (100%+)',
                'color' => '#1b2453',
                'soft_bg' => '#eef2ff',
                'text_color' => '#1b2453',
            ],
            'near_quota' => [
                'label' => 'Near Quota (75-99%)',
                'color' => '#10b981',
                'soft_bg' => '#ecfdf5',
                'text_color' => '#059669',
            ],
            'on_track' => [
                'label' => 'On Track (40-74%)',
                'color' => '#2563eb',
                'soft_bg' => '#eff6ff',
                'text_color' => '#2563eb',
            ],
            'low_utilization' => [
                'label' => 'Low Utilization (<40%)',
                'color' => '#f5a623',
                'soft_bg' => '#fffbeb',
                'text_color' => '#d97706',
            ],
        ];

        $bandCounts = [
            'quota_met' => 0,
            'near_quota' => 0,
            'on_track' => 0,
            'low_utilization' => 0,
        ];

        foreach ($saMetrics as $item) {
            $pct = $item['utilization_pct'];
            if ($pct >= 100) {
                $bandCounts['quota_met']++;
            } elseif ($pct >= 75) {
                $bandCounts['near_quota']++;
            } elseif ($pct >= 40) {
                $bandCounts['on_track']++;
            } else {
                $bandCounts['low_utilization']++;
            }
        }

        $utilizationBands = [];
        foreach ($bandConfig as $key => $cfg) {
            $count = $bandCounts[$key];
            $utilizationBands[] = [
                'key' => $key,
                'label' => $cfg['label'],
                'count' => $count,
                'pct' => $totalAssistants > 0 ? (int) round(($count / $totalAssistants) * 100) : 0,
                'color' => $cfg['color'],
                'soft_bg' => $cfg['soft_bg'],
                'text_color' => $cfg['text_color'],
            ];
        }

        // 4. Top SA Rankings by Rendered Hours
        $saRankingsRaw = $saMetrics->sortByDesc('rendered_hours')->values();
        $maxSaHours = (float) ($saRankingsRaw->first()['rendered_hours'] ?? 0);
        $saRankings = $saRankingsRaw->take(8)->map(function (array $row) use ($maxSaHours) {
            $row['pct_of_top'] = $maxSaHours > 0 ? (int) round(($row['rendered_hours'] / $maxSaHours) * 100) : 0;

            return $row;
        })->all();

        return [
            'filters' => [
                'office' => $selectedOffice,
                'year' => $selectedYear,
                'status' => $selectedStatus,
                'available_offices' => $availableOffices,
                'available_years' => $availableYears,
            ],
            'kpis' => [
                'total_assistants' => $totalAssistants,
                'active_assistants' => $activeAssistants,
                'completed_assistants' => $completedAssistants,
                'inactive_assistants' => $inactiveAssistants,
                'office_count' => count($officeBreakdown),
                'total_hours' => $totalHours,
                'total_logs' => $totalLogs,
                'avg_hours_per_sa' => $avgHoursPerSa,
                'avg_utilization_pct' => $avgUtilizationPct,
                'quota_met_count' => $bandCounts['quota_met'],
                'near_quota_count' => $bandCounts['near_quota'],
                'low_utilization_count' => $bandCounts['low_utilization'],
            ],
            'monthly_trend' => $monthlyTrend,
            'office_breakdown' => $officeBreakdown,
            'utilization_bands' => $utilizationBands,
            'sa_rankings' => $saRankings,
        ];
    }
}
