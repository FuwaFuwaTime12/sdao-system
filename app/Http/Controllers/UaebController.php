<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\Student;
use App\Models\UaebParticipation;
use App\Models\UaebScholar;
use App\Services\PdfReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UaebController extends Controller
{
    public function index(Request $request)
    {
        $scholars = $this->buildFilteredScholarsQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('uaeb.index', compact('scholars'));
    }

    public function create()
    {
        $students = Student::orderBy('last_name')->get();
        return view('uaeb.create', compact('students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'scholarship_category' => 'nullable|string',
            'category' => 'nullable|string',
            'year_granted' => 'nullable|string',
            'academic_year' => 'nullable|string',
        ]);

        $rawCategory = $validated['scholarship_category'] ?? $validated['category'] ?? 'Academic Excellence';
        $category = $this->normalizeScholarshipCategory($rawCategory);
        $year = $validated['year_granted'] ?? $validated['academic_year'] ?? date('Y');

        UaebScholar::create([
            'student_id' => $validated['student_id'],
            'scholarship_category' => $category,
            'year_granted' => $year,
            'status' => 'active',
        ]);

        return redirect()->route('uaeb.index')->with('success', 'UAEB Scholar enrolled successfully.');
    }

    public function show(UaebScholar $scholar)
    {
        $scholar->load(['student', 'academicRecords', 'participations']);
        return view('uaeb.show', compact('scholar'));
    }

    public function update(Request $request, UaebScholar $scholar)
    {
        $validated = $request->validate([
            'scholarship_category' => 'required|string',
            'status'               => 'required|in:active,inactive,graduated',
        ]);

        $validated['scholarship_category'] = $this->normalizeScholarshipCategory($validated['scholarship_category']);

        $scholar->update($validated);

        return back()->with('success', 'Scholar profile updated successfully.');
    }

    public function storeAcademic(Request $request, UaebScholar $scholar)
    {
        $validated = $request->validate([
            'semester' => 'required|string',
            'academic_year' => 'nullable|string',
            'gpa' => 'required|numeric|min:0|max:4',
            'standing' => 'nullable|string',
            'academic_standing' => 'nullable|string',
        ]);

        $rawStanding = $validated['standing'] ?? $validated['academic_standing'] ?? 'Good Standing';

        AcademicRecord::create([
            'uaeb_scholar_id' => $scholar->id,
            'semester' => $this->normalizeSemester($validated['semester']),
            'academic_year' => trim((string) ($validated['academic_year'] ?? '2026-2027')),
            'gpa' => round((float) $validated['gpa'], 2),
            'academic_standing' => $this->normalizeAcademicStanding($rawStanding),
        ]);

        return back()->with('success', 'Academic record added.');
    }

    public function storeParticipation(Request $request, UaebScholar $scholar)
    {
        $validated = $request->validate([
            'activity_name' => 'required|string',
            'activity_date' => 'nullable|date',
            'date' => 'nullable|date',
            'hours' => 'nullable|numeric',
            'hours_rendered' => 'nullable|numeric',
        ]);

        UaebParticipation::create([
            'uaeb_scholar_id' => $scholar->id,
            'activity_name' => $validated['activity_name'],
            'activity_date' => $validated['activity_date'] ?? $validated['date'] ?? now()->toDateString(),
            'hours_rendered' => $validated['hours_rendered'] ?? $validated['hours'] ?? 4.0,
        ]);

        return back()->with('success', 'Participation record added.');
    }

    public function importNuis(Request $request)
    {
        $request->validate([
            'nuis_csv' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('nuis_csv');
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors(['nuis_csv' => 'Unable to read the uploaded NUIS CSV file.']);
        }

        $scholarsByStudentNumber = UaebScholar::with('student')
            ->get()
            ->filter(fn ($scholar) => $scholar->student && $scholar->student->student_number)
            ->keyBy(fn ($scholar) => strtolower(trim((string) $scholar->student->student_number)));

        $columnMap = [
            'student_number' => 0,
            'academic_year' => 1,
            'semester' => 2,
            'gpa' => 3,
            'academic_standing' => 4,
        ];

        $imported = 0;
        $skipped = 0;
        $isFirstRow = true;

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if ($isFirstRow) {
                $isFirstRow = false;
                $normalizedHeaders = array_map(function ($cell) {
                    $cleaned = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell);
                    return strtolower(trim($cleaned));
                }, $row);

                if (in_array('student_number', $normalizedHeaders, true)) {
                    foreach (array_keys($columnMap) as $key) {
                        $idx = array_search($key, $normalizedHeaders, true);
                        if ($idx !== false) {
                            $columnMap[$key] = $idx;
                        }
                    }
                    continue;
                }
            }

            $studentNumber = trim((string) ($row[$columnMap['student_number']] ?? ''));
            $academicYear = trim((string) ($row[$columnMap['academic_year']] ?? ''));
            $semesterRaw = trim((string) ($row[$columnMap['semester']] ?? ''));
            $gpaRaw = trim((string) ($row[$columnMap['gpa']] ?? ''));
            $standingRaw = trim((string) ($row[$columnMap['academic_standing']] ?? ''));

            $scholar = $scholarsByStudentNumber->get(strtolower($studentNumber));

            if (! $scholar || $academicYear === '' || ! is_numeric($gpaRaw)) {
                $skipped++;
                continue;
            }

            $gpa = round((float) $gpaRaw, 2);
            if ($gpa < 0.0 || $gpa > 4.0) {
                $skipped++;
                continue;
            }

            AcademicRecord::updateOrCreate(
                [
                    'uaeb_scholar_id' => $scholar->id,
                    'academic_year' => $academicYear,
                    'semester' => $this->normalizeSemester($semesterRaw),
                ],
                [
                    'gpa' => $gpa,
                    'academic_standing' => $this->normalizeAcademicStanding($standingRaw),
                ]
            );

            $imported++;
        }

        fclose($handle);

        return back()->with('success', "Imported {$imported} NUIS records; skipped {$skipped} unmatched rows.");
    }

    public function downloadNuisSample()
    {
        $filename = 'nuis-academic-import-sample.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_number', 'academic_year', 'semester', 'gpa', 'academic_standing']);
            fputcsv($out, ['2024-1022571', '2026-2027', '1st', '3.85', "Dean's List"]);
            fputcsv($out, ['2024-1022572', '2026-2027', '1st', '3.30', 'Good Standing']);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportRosterPdf(Request $request, PdfReportService $pdf)
    {
        $scholars = $this->buildFilteredScholarsQuery($request)
            ->with(['student', 'academicRecords', 'participations'])
            ->latest()
            ->get();

        $totalScholars = $scholars->count();
        $activeScholars = $scholars->where('status', 'active')->count();
        $allGpas = [];
        $totalHoursAll = 0.0;
        $rows = [];

        $semesterWeight = ['1st' => 1, '2nd' => 2, 'Summer' => 3];

        foreach ($scholars as $scholar) {
            $student = $scholar->student;
            $latestRecord = $scholar->academicRecords
                ->sortByDesc(fn ($rec) => $rec->academic_year . '-' . ($semesterWeight[$rec->semester] ?? 0) . '-' . str_pad((string) $rec->id, 6, '0', STR_PAD_LEFT))
                ->first();

            $latestSummary = 'No NUIS records';
            if ($latestRecord) {
                $allGpas[] = (float) $latestRecord->gpa;
                $standingLabel = $this->formatStandingLabel($latestRecord->academic_standing);
                $latestSummary = number_format((float) $latestRecord->gpa, 2) . ' (' . $standingLabel . ')';
            }

            $hours = round((float) $scholar->participations->sum('hours_rendered'), 1);
            $totalHoursAll += $hours;

            $rows[] = [
                (string) ($student?->student_number ?? '--'),
                (string) ($student?->name ?? 'UAEB Scholar'),
                (string) ($student?->program ?? '--'),
                $this->formatCategoryLabel($scholar->scholarship_category),
                ucfirst((string) $scholar->status),
                $latestSummary,
                number_format($hours, 1) . ' hrs',
            ];
        }

        $avgLatestGpa = count($allGpas) > 0 ? round(array_sum($allGpas) / count($allGpas), 2) : 0.00;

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
            'Filter Scope' => count($filterParts) > 0 ? implode(' | ', $filterParts) : 'All UAEB Scholars',
            'Total Records' => $totalScholars . ' scholar(s)',
        ];

        $kpis = [
            [
                'label' => 'Total Scholars',
                'value' => (string) $totalScholars,
                'sub' => 'Active filter scope',
            ],
            [
                'label' => 'Active Scholars',
                'value' => (string) $activeScholars,
                'sub' => 'Currently enrolled',
            ],
            [
                'label' => 'Avg Latest GPA',
                'value' => number_format($avgLatestGpa, 2) . ' / 4.00',
                'sub' => count($allGpas) . ' scholar(s) with NUIS GPA',
            ],
            [
                'label' => 'SDAO & COL Hours',
                'value' => number_format($totalHoursAll, 1) . ' hrs',
                'sub' => 'Cumulative participation',
            ],
        ];

        $columns = [
            ['label' => 'Student ID', 'width' => 85.0, 'align' => 'left'],
            ['label' => 'Scholar Name', 'width' => 135.0, 'align' => 'left'],
            ['label' => 'Program', 'width' => 115.0, 'align' => 'left'],
            ['label' => 'Category', 'width' => 110.0, 'align' => 'left'],
            ['label' => 'Status', 'width' => 65.0, 'align' => 'center'],
            ['label' => 'Latest GPA / Standing', 'width' => 130.0, 'align' => 'left'],
            ['label' => 'SDAO/COL Hrs', 'width' => 80.0, 'align' => 'right'],
        ];

        $pdfBytes = $pdf->generateTableReport(
            'UAEB Scholar Roster Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Official UAEB scholar monitoring report generated via SDAOne Portal.',
            true
        );

        $filename = 'uaeb-scholar-roster-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function exportAnalyticsPdf(Request $request, PdfReportService $pdf)
    {
        $analytics = $this->buildAnalyticsData($request);
        $kpisData = $analytics['kpis'];

        $yearScope = $analytics['filters']['academic_year'] ?? 'All Academic Years';
        $catScope = $analytics['filters']['category']
            ? $this->formatCategoryLabel($analytics['filters']['category'])
            : 'All Categories';

        $meta = [
            'Generated' => now()->format('F d, Y h:i A'),
            'Prepared By' => auth()->user()?->name ?? 'SDAO Staff',
            'Academic Year' => $yearScope,
            'Category Scope' => $catScope,
            'Data Source' => 'NUIS Academic Records & SDAO / COL Participation Logs',
        ];

        $kpis = [
            [
                'label' => 'Active UAEB Scholars',
                'value' => (string) $kpisData['active_scholars'],
                'sub' => $kpisData['total_scholars'] . ' total across ' . $kpisData['category_count'] . ' track(s)',
            ],
            [
                'label' => 'Cohort Avg GPA',
                'value' => number_format($kpisData['cohort_avg_gpa'], 2) . ' / 4.00',
                'sub' => $kpisData['total_academic_records'] . ' NUIS semester record(s)',
            ],
            [
                'label' => 'SDAO & COL Hours',
                'value' => number_format($kpisData['total_participation_hours'], 1) . ' hrs',
                'sub' => $kpisData['total_participation_logs'] . ' participation log(s)',
            ],
            [
                'label' => "Good & Dean's List",
                'value' => $kpisData['good_or_deans_pct'] . '%',
                'sub' => $kpisData['good_or_deans_count'] . ' / ' . $kpisData['good_or_deans_total'] . ' records',
            ],
        ];

        $columns = [
            ['label' => 'Analytics Section', 'width' => 145.0, 'align' => 'left'],
            ['label' => 'Metric / Scholar', 'width' => 225.0, 'align' => 'left'],
            ['label' => 'Detail / Category', 'width' => 160.0, 'align' => 'left'],
            ['label' => 'Primary Value', 'width' => 100.0, 'align' => 'right'],
            ['label' => 'Count / Share', 'width' => 90.0, 'align' => 'right'],
        ];

        $rows = [];

        foreach ($analytics['gpa_trends']['labels'] as $idx => $termLabel) {
            $avgGpa = (float) ($analytics['gpa_trends']['values'][$idx] ?? 0);
            $count = (int) ($analytics['gpa_trends']['counts'][$idx] ?? 0);
            $rows[] = [
                'Term GPA Trend',
                (string) $termLabel,
                'NU 4.00 Grading Scale',
                number_format($avgGpa, 2),
                $count . ' rec(s)',
            ];
        }

        foreach ($analytics['standings'] as $standing) {
            $rows[] = [
                'Academic Standing',
                (string) $standing['label'],
                'Standing Distribution',
                $standing['pct'] . '%',
                $standing['count'] . ' rec(s)',
            ];
        }

        foreach ($analytics['scholar_rankings'] as $idx => $scholar) {
            $rows[] = [
                'Top Participation #' . ($idx + 1),
                $scholar['name'] . ' (' . $scholar['student_number'] . ')',
                (string) $scholar['category_label'],
                number_format((float) $scholar['total_hours'], 1) . ' hrs',
                $scholar['event_count'] . ' event(s)',
            ];
        }

        $pdfBytes = $pdf->generateTableReport(
            'UAEB Descriptive Analytics Report',
            'Student Development and Activities Office - NU Laguna',
            $meta,
            $kpis,
            $columns,
            $rows,
            'Descriptive analytics summary generated from NUIS academic records and SDAO/COL participation logs.',
            true
        );

        $filename = 'uaeb-descriptive-analytics-' . now()->format('Ymd') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBytes),
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function analytics(Request $request)
    {
        $analytics = $this->buildAnalyticsData($request);

        return view('uaeb.analytics', compact('analytics'));
    }

    public function exportAnalytics(Request $request)
    {
        $analytics = $this->buildAnalyticsData($request);
        $filename = 'uaeb-descriptive-analytics-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($analytics) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");

            $yearScope = $analytics['filters']['academic_year'] ?? 'All Academic Years';
            $catScope = $analytics['filters']['category'] ?? 'All Categories';

            fputcsv($out, ['NU Laguna — UAEB Descriptive Analytics Report']);
            fputcsv($out, ['Scope Academic Year', $yearScope, 'Scope Category', $catScope]);
            fputcsv($out, ['Generated At', now()->format('Y-m-d H:i:s'), 'Data Source', 'NUIS Academic Records & SDAO / COL Participation Logs']);
            fputcsv($out, []);

            fputcsv($out, ['COHORT KPI SUMMARY']);
            fputcsv($out, ['Active UAEB Scholars', $analytics['kpis']['active_scholars']]);
            fputcsv($out, ['Cohort Average GPA (4.00 Scale)', number_format($analytics['kpis']['cohort_avg_gpa'], 2)]);
            fputcsv($out, ['Imported Semester Records', $analytics['kpis']['total_academic_records']]);
            fputcsv($out, ['Total SDAO & COL Hours', number_format($analytics['kpis']['total_participation_hours'], 1)]);
            fputcsv($out, ['Good Standing & Dean\'s List Rate', $analytics['kpis']['good_or_deans_pct'] . '% (' . $analytics['kpis']['good_or_deans_count'] . '/' . $analytics['kpis']['good_or_deans_total'] . ')']);
            fputcsv($out, []);

            fputcsv($out, ['AVERAGE GPA BY TERM']);
            fputcsv($out, ['Term', 'Average GPA', 'Records Count']);
            foreach ($analytics['gpa_trends']['labels'] as $idx => $termLabel) {
                fputcsv($out, [
                    $termLabel,
                    number_format($analytics['gpa_trends']['values'][$idx] ?? 0, 2),
                    $analytics['gpa_trends']['counts'][$idx] ?? 0,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['ACADEMIC STANDING DISTRIBUTION']);
            fputcsv($out, ['Standing', 'Records Count', 'Share (%)']);
            foreach ($analytics['standings'] as $row) {
                fputcsv($out, [$row['label'], $row['count'], $row['pct'] . '%']);
            }
            fputcsv($out, []);

            fputcsv($out, ['TOP SDAO & COL SCHOLAR PARTICIPATION']);
            fputcsv($out, ['Rank', 'Student ID', 'Scholar Name', 'Category', 'Events Logged', 'Total Hours']);
            foreach ($analytics['scholar_rankings'] as $idx => $row) {
                fputcsv($out, [
                    $idx + 1,
                    $row['student_number'],
                    $row['name'],
                    $row['category_label'],
                    $row['event_count'],
                    number_format($row['total_hours'], 1),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredScholarsQuery(Request $request): Builder
    {
        $query = UaebScholar::with('student');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('student', function (Builder $q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('student_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $query;
    }

    private function normalizeAcademicStanding(?string $raw): string
    {
        $clean = strtolower(trim(str_replace(["'", "\u{2019}"], '', (string) $raw)));

        return match (true) {
            str_contains($clean, 'dean') => 'Deans List',
            str_contains($clean, 'warn') => 'Academic Warning',
            str_contains($clean, 'probat') => 'Probation',
            default => 'Good Standing',
        };
    }

    private function normalizeSemester(?string $raw): string
    {
        $clean = strtolower(trim((string) $raw));

        return match (true) {
            str_starts_with($clean, '1') || str_contains($clean, 'first') => '1st',
            str_starts_with($clean, '2') || str_contains($clean, 'second') => '2nd',
            str_contains($clean, 'sum') => 'Summer',
            default => '1st',
        };
    }

    private function normalizeScholarshipCategory(?string $raw): string
    {
        $trimmed = trim((string) $raw);
        $clean = strtolower(str_replace(["'", "\u{2019}"], '', $trimmed));

        if ($clean === 'deans list scholar' || $clean === 'deans list') {
            return 'Deans List Scholar';
        }

        return $trimmed !== '' ? $trimmed : 'Academic Excellence';
    }

    private function formatStandingLabel(?string $standing): string
    {
        return $this->normalizeAcademicStanding($standing) === 'Deans List'
            ? "Dean's List"
            : $this->normalizeAcademicStanding($standing);
    }

    private function formatCategoryLabel(?string $category): string
    {
        return $this->normalizeScholarshipCategory($category) === 'Deans List Scholar'
            ? "Dean's List Scholar"
            : (string) $category;
    }

    private function buildAnalyticsData(Request $request): array
    {
        $selectedYear = $request->filled('academic_year') && $request->input('academic_year') !== 'all'
            ? (string) $request->input('academic_year')
            : null;
        $selectedCategory = $request->filled('category') && $request->input('category') !== 'all'
            ? (string) $request->input('category')
            : null;

        $availableYears = AcademicRecord::query()
            ->whereNotNull('academic_year')
            ->distinct()
            ->orderBy('academic_year')
            ->pluck('academic_year')
            ->values()
            ->all();

        $availableCategories = UaebScholar::query()
            ->whereNotNull('scholarship_category')
            ->distinct()
            ->orderBy('scholarship_category')
            ->pluck('scholarship_category')
            ->values()
            ->all();

        $scholars = UaebScholar::with('student')
            ->when($selectedCategory, fn ($q) => $q->where('scholarship_category', $selectedCategory))
            ->get();

        $scholarIds = $scholars->pluck('id');
        $totalScholars = $scholars->count();
        $activeScholars = $scholars->where('status', 'active')->count();

        // Category breakdown (matching Figma order & palette)
        $categoryStyleMap = [
            'Deans List Scholar'  => ['label' => "Dean's List Scholar", 'color' => '#1b2453', 'order' => 1],
            'Leadership Scholar'  => ['label' => 'Leadership Scholar',   'color' => '#f5a623', 'order' => 2],
            'Academic Excellence' => ['label' => 'Academic Excellence',  'color' => '#2563eb', 'order' => 3],
        ];

        $rawCategoryCounts = $scholars->groupBy(fn ($s) => $this->normalizeScholarshipCategory($s->scholarship_category))->map->count()->toArray();
        $categoryBreakdown = [];
        foreach ($rawCategoryCounts as $key => $count) {
            $meta = $categoryStyleMap[$key] ?? ['label' => $key, 'color' => '#10b981', 'order' => 9];
            $categoryBreakdown[] = [
                'key' => $key,
                'label' => $meta['label'],
                'count' => $count,
                'pct' => $totalScholars > 0 ? (int) round(($count / $totalScholars) * 100) : 0,
                'color' => $meta['color'],
                'order' => $meta['order'],
            ];
        }
        usort($categoryBreakdown, fn ($a, $b) => $a['order'] <=> $b['order']);

        // Academic records scoped by category + academic_year
        $academicRecords = AcademicRecord::query()
            ->when($scholarIds->isNotEmpty(), fn ($q) => $q->whereIn('uaeb_scholar_id', $scholarIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($selectedYear, fn ($q) => $q->where('academic_year', $selectedYear))
            ->get();

        $totalRecords = $academicRecords->count();
        $cohortAvgGpa = $totalRecords > 0 ? round((float) $academicRecords->avg('gpa'), 2) : 0.00;

        // Term GPA trend (chronological: AY asc, 1st -> 2nd -> Summer)
        $semesterOrder = ['1st' => 1, '1st Semester' => 1, '2nd' => 2, '2nd Semester' => 2, 'Summer' => 3];
        $semesterShort = ['1st' => '1st Sem', '1st Semester' => '1st Sem', '2nd' => '2nd Sem', '2nd Semester' => '2nd Sem', 'Summer' => 'Summer'];

        $termGroups = $academicRecords
            ->groupBy(fn ($r) => $r->academic_year . '|' . $r->semester)
            ->map(function ($group, $compositeKey) use ($semesterOrder, $semesterShort) {
                [$year, $sem] = explode('|', $compositeKey);
                $shortYear = preg_match('/^20(\d{2})-20(\d{2})$/', $year, $m) ? ($m[1] . '–' . $m[2]) : $year;
                $semPrefix = $semesterShort[$sem] ?? $sem;
                return [
                    'year' => $year,
                    'sort_key' => $year . '-' . str_pad((string) ($semesterOrder[$sem] ?? 9), 2, '0', STR_PAD_LEFT),
                    'label' => $semPrefix . ' ' . $shortYear,
                    'avg_gpa' => round((float) $group->avg('gpa'), 2),
                    'count' => $group->count(),
                ];
            })
            ->sortBy('sort_key')
            ->values();

        $aySummaries = $academicRecords
            ->groupBy('academic_year')
            ->sortKeys()
            ->map(function ($group, $year) {
                $shortYear = preg_match('/^20(\d{2})-20(\d{2})$/', (string) $year, $m) ? ('AY ' . $m[1] . '–' . $m[2]) : (string) $year;
                return [
                    'academic_year' => (string) $year,
                    'short_label' => $shortYear,
                    'avg_gpa' => round((float) $group->avg('gpa'), 2),
                ];
            })
            ->values()
            ->all();

        $gpaTrends = [
            'labels' => $termGroups->pluck('label')->all(),
            'values' => $termGroups->pluck('avg_gpa')->all(),
            'counts' => $termGroups->pluck('count')->all(),
            'ay_summaries' => $aySummaries,
        ];

        // Standing distribution
        $standingConfig = [
            'Deans List'       => ['label' => "Dean's List",      'color' => '#1b2453', 'soft_bg' => '#eef2ff', 'text_color' => '#1b2453'],
            'Good Standing'    => ['label' => 'Good Standing',    'color' => '#10b981', 'soft_bg' => '#ecfdf5', 'text_color' => '#059669'],
            'Academic Warning' => ['label' => 'Academic Warning', 'color' => '#f5a623', 'soft_bg' => '#fffbeb', 'text_color' => '#d97706'],
            'Probation'        => ['label' => 'Probation',        'color' => '#e11d48', 'soft_bg' => '#fff1f2', 'text_color' => '#be123c'],
        ];

        $standingCounts = $academicRecords->groupBy(fn ($rec) => $this->normalizeAcademicStanding($rec->academic_standing))->map->count();

        $standings = [];
        foreach ($standingConfig as $key => $cfg) {
            $count = (int) ($standingCounts[$key] ?? 0);
            $standings[] = [
                'key' => $key,
                'label' => $cfg['label'],
                'count' => $count,
                'pct' => $totalRecords > 0 ? (int) round(($count / $totalRecords) * 100) : 0,
                'color' => $cfg['color'],
                'soft_bg' => $cfg['soft_bg'],
                'text_color' => $cfg['text_color'],
            ];
        }

        $deansCount = (int) ($standingCounts['Deans List'] ?? 0);
        $goodCount = (int) ($standingCounts['Good Standing'] ?? 0);
        $warningCount = (int) ($standingCounts['Academic Warning'] ?? 0);
        $probationCount = (int) ($standingCounts['Probation'] ?? 0);
        $goodOrDeansCount = $deansCount + $goodCount;
        $goodOrDeansPct = $totalRecords > 0 ? (int) round(($goodOrDeansCount / $totalRecords) * 100) : 0;

        $scholarsById = $scholars->keyBy('id');

        // SDAO & COL Activity Participation
        $participations = UaebParticipation::query()
            ->when($scholarIds->isNotEmpty(), fn ($q) => $q->whereIn('uaeb_scholar_id', $scholarIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->get();

        $totalParticipationHours = round((float) $participations->sum('hours_rendered'), 1);
        $totalParticipationLogs = $participations->count();
        $avgHoursPerScholar = $totalScholars > 0 ? round($totalParticipationHours / $totalScholars, 1) : 0.0;

        $scholarRankingsRaw = $participations
            ->groupBy('uaeb_scholar_id')
            ->map(function ($group, $scholarId) use ($scholarsById, $categoryStyleMap) {
                $scholar = $scholarsById->get($scholarId);
                $student = $scholar?->student;
                $catKey = $this->normalizeScholarshipCategory($scholar?->scholarship_category ?? 'Scholar');
                $catLabel = $categoryStyleMap[$catKey]['label'] ?? $catKey;
                $fullName = trim(($student?->first_name ?? '') . ' ' . ($student?->last_name ?? ''));
                return [
                    'scholar_id' => $scholar?->id,
                    'name' => $fullName !== '' ? $fullName : 'UAEB Scholar',
                    'first_name' => $student?->first_name ?? 'Scholar',
                    'student_number' => $student?->student_number ?? '—',
                    'category_label' => $catLabel,
                    'total_hours' => round((float) $group->sum('hours_rendered'), 1),
                    'event_count' => $group->count(),
                ];
            })
            ->sortByDesc('total_hours')
            ->values();

        $maxScholarHours = (float) ($scholarRankingsRaw->first()['total_hours'] ?? 0);
        $scholarRankings = $scholarRankingsRaw->take(10)->map(function ($row) use ($maxScholarHours) {
            $row['pct_of_top'] = $maxScholarHours > 0 ? (int) round(($row['total_hours'] / $maxScholarHours) * 100) : 0;
            return $row;
        })->all();

        $activityBreakdownRaw = $participations
            ->groupBy('activity_name')
            ->map(function ($group, $activityName) {
                return [
                    'activity_name' => $activityName,
                    'total_hours' => round((float) $group->sum('hours_rendered'), 1),
                    'event_count' => $group->count(),
                    'scholar_count' => $group->pluck('uaeb_scholar_id')->unique()->count(),
                ];
            })
            ->sortByDesc('total_hours')
            ->values();

        $maxActivityHours = (float) ($activityBreakdownRaw->first()['total_hours'] ?? 0);
        $activityBreakdown = $activityBreakdownRaw->take(10)->map(function ($row) use ($maxActivityHours) {
            $row['pct_of_top'] = $maxActivityHours > 0 ? (int) round(($row['total_hours'] / $maxActivityHours) * 100) : 0;
            return $row;
        })->all();

        $topHours = [
            'labels' => $scholarRankingsRaw->take(10)->pluck('first_name')->all(),
            'values' => $scholarRankingsRaw->take(10)->pluck('total_hours')->all(),
        ];

        $topEventsSummary = collect($activityBreakdown)
            ->take(3)
            ->map(fn ($a) => $a['activity_name'] . ' (' . rtrim(rtrim(number_format($a['total_hours'], 1), '0'), '.') . 'h)')
            ->implode(' • ');

        $recordsByScholar = $academicRecords->groupBy('uaeb_scholar_id');
        $participationsByScholar = $participations->groupBy('uaeb_scholar_id');

        $categoryScholars = $scholars
            ->map(function ($scholar) use ($recordsByScholar, $participationsByScholar, $categoryStyleMap, $semesterOrder) {
                $student = $scholar->student;
                $catKey = $this->normalizeScholarshipCategory($scholar->scholarship_category);
                $catMeta = $categoryStyleMap[$catKey] ?? ['label' => $catKey, 'color' => '#10b981', 'order' => 9];

                $scholarRecords = $recordsByScholar->get($scholar->id, collect());
                $latestRecord = $scholarRecords
                    ->sortByDesc(fn ($rec) => $rec->academic_year . '-' . ($semesterOrder[$rec->semester] ?? 0) . '-' . str_pad((string) $rec->id, 6, '0', STR_PAD_LEFT))
                    ->first();

                $scholarParticipations = $participationsByScholar->get($scholar->id, collect());
                $fullName = trim(($student?->first_name ?? '') . ' ' . ($student?->last_name ?? ''));

                return [
                    'id' => $scholar->id,
                    'name' => $fullName !== '' ? $fullName : 'UAEB Scholar',
                    'student_number' => (string) ($student?->student_number ?? '—'),
                    'program' => (string) ($student?->program ?? '—'),
                    'year_level' => $student?->year_level !== null ? (int) $student->year_level : null,
                    'category_key' => $catKey,
                    'category_label' => $catMeta['label'],
                    'category_color' => $catMeta['color'],
                    'latest_gpa' => $latestRecord ? number_format((float) $latestRecord->gpa, 2) : null,
                    'latest_standing' => $latestRecord ? $this->formatStandingLabel($latestRecord->academic_standing) : 'No record',
                    'total_hours' => round((float) $scholarParticipations->sum('hours_rendered'), 1),
                    'event_count' => $scholarParticipations->count(),
                    'profile_url' => route('uaeb.show', $scholar->id),
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return [
            'filters' => [
                'academic_year' => $selectedYear,
                'category' => $selectedCategory,
                'available_years' => $availableYears,
                'available_categories' => $availableCategories,
            ],
            'kpis' => [
                'active_scholars' => $activeScholars,
                'total_scholars' => $totalScholars,
                'category_count' => count($categoryBreakdown),
                'cohort_avg_gpa' => $cohortAvgGpa,
                'total_academic_records' => $totalRecords,
                'total_participation_hours' => $totalParticipationHours,
                'total_participation_logs' => $totalParticipationLogs,
                'avg_hours_per_scholar' => $avgHoursPerScholar,
                'good_or_deans_count' => $goodOrDeansCount,
                'good_or_deans_total' => $totalRecords,
                'good_or_deans_pct' => $goodOrDeansPct,
                'warning_count' => $warningCount,
                'probation_count' => $probationCount,
                'monitoring_count' => $warningCount + $probationCount,
            ],
            'categories' => $rawCategoryCounts,
            'category_breakdown' => $categoryBreakdown,
            'category_scholars' => $categoryScholars,
            'gpa_trends' => $gpaTrends,
            'top_hours' => $topHours,
            'scholar_rankings' => $scholarRankings,
            'activity_breakdown' => $activityBreakdown,
            'top_events_summary' => $topEventsSummary !== '' ? $topEventsSummary : 'No SDAO / COL events logged yet',
            'standings' => $standings,
        ];
    }
}
