<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\DrugTestRecord;
use App\Models\EnrollmentDocument;
use App\Models\InsuranceClaim;
use App\Models\Intervention;
use App\Models\Locker;
use App\Models\ScholarshipApplication;
use App\Models\Student;
use App\Models\StudentAssistant;
use App\Models\StudentAssistantLog;
use App\Models\UaebParticipation;
use App\Models\UaebScholar;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Calculate Processing Turnaround Time for completed requests
        $completedScholarships = ScholarshipApplication::whereNotNull('decided_at')->get();
        $completedClaims = InsuranceClaim::whereNotNull('decided_at')->get();

        $allHours = [];
        foreach ($completedScholarships as $app) {
            if ($app->created_at && $app->decided_at) {
                $allHours[] = $app->created_at->diffInMinutes($app->decided_at) / 60;
            }
        }
        foreach ($completedClaims as $claim) {
            if ($claim->created_at && $claim->decided_at) {
                $allHours[] = $claim->created_at->diffInMinutes($claim->decided_at) / 60;
            }
        }

        $avgHours = count($allHours) > 0 ? array_sum($allHours) / count($allHours) : null;
        $avgTatFormatted = $avgHours !== null
            ? ($avgHours >= 24 ? round($avgHours / 24, 1) . ' days' : round($avgHours, 1) . ' hrs')
            : 'N/A';

        $studentCount = Student::count();
        $lockersAvailable = Locker::where('status', 'available')->count();
        $lockersOccupied = Locker::where('status', 'occupied')->count();
        $lockersMaintenance = Locker::where('status', 'maintenance')->count();
        $lockersTotal = Locker::count();

        $pendingInsurance = InsuranceClaim::where('status', 'pending')->count();
        $approvedInsurance = InsuranceClaim::where('status', 'approved')->count();
        $disapprovedInsurance = InsuranceClaim::where('status', 'disapproved')->count();
        $totalClaims = InsuranceClaim::count();

        $pendingScholarships = ScholarshipApplication::where('status', 'pending')->count();
        $approvedScholarships = ScholarshipApplication::where('status', 'approved')->count();
        $disapprovedScholarships = ScholarshipApplication::where('status', 'disapproved')->count();
        $totalScholarships = ScholarshipApplication::count();

        $activeInterventions = Intervention::where('status', 'ongoing')->count();
        $completedInterventions = Intervention::where('status', 'completed')->count();
        $droppedInterventions = Intervention::where('status', 'dropped')->count();

        $uaebScholarsCount = UaebScholar::where('status', 'active')->count();
        $totalDocuments = EnrollmentDocument::count();
        $totalDrugTests = DrugTestRecord::count();
        $negativeDrugTests = DrugTestRecord::where('result', 'negative')->count();
        $activeAssistants = StudentAssistant::where('status', 'active')->count();
        $totalSaHours = round((float) StudentAssistantLog::sum('hours_rendered'), 1);

        $stats = [
            'students' => $studentCount,
            'lockers_available' => $lockersAvailable,
            'lockers_occupied' => $lockersOccupied,
            'lockers_maintenance' => $lockersMaintenance,
            'lockers_total' => $lockersTotal,
            'pending_insurance' => $pendingInsurance,
            'approved_insurance' => $approvedInsurance,
            'total_claims' => $totalClaims,
            'active_interventions' => $activeInterventions,
            'pending_scholarships' => $pendingScholarships,
            'approved_scholarships' => $approvedScholarships,
            'total_scholarships' => $totalScholarships,
            'uaeb_scholars' => $uaebScholarsCount,
            'total_documents' => $totalDocuments,
            'total_drug_tests' => $totalDrugTests,
            'active_assistants' => $activeAssistants,
            'total_sa_hours' => $totalSaHours,
            'avg_turnaround_time' => $avgTatFormatted,
            'total_processed_requests' => count($allHours),
        ];

        // 1. Activity & Screening Trends (monthly Requests vs Drug Screenings)
        $scholarshipByMonth = ScholarshipApplication::all()
            ->filter(fn ($r) => $r->created_at !== null)
            ->groupBy(fn ($r) => $r->created_at->format('Y-m'))
            ->map->count();

        $insuranceByMonth = InsuranceClaim::all()
            ->filter(fn ($r) => $r->created_at !== null)
            ->groupBy(fn ($r) => $r->created_at->format('Y-m'))
            ->map->count();

        $drugTestsByMonth = DrugTestRecord::all()
            ->filter(fn ($r) => $r->test_date !== null)
            ->groupBy(fn ($r) => Carbon::parse($r->test_date)->format('Y-m'))
            ->map->count();

        $monthKeys = collect()
            ->merge($scholarshipByMonth->keys())
            ->merge($insuranceByMonth->keys())
            ->merge($drugTestsByMonth->keys())
            ->unique()
            ->sort()
            ->values();

        if ($monthKeys->isEmpty()) {
            $monthKeys = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
        } elseif ($monthKeys->count() > 6) {
            $monthKeys = $monthKeys->slice(-6)->values();
        }

        $trendLabels = [];
        $trendRequests = [];
        $trendScreenings = [];
        foreach ($monthKeys as $ym) {
            $trendLabels[] = Carbon::createFromFormat('Y-m', $ym)->format('M Y');
            $trendRequests[] = ($scholarshipByMonth[$ym] ?? 0) + ($insuranceByMonth[$ym] ?? 0);
            $trendScreenings[] = $drugTestsByMonth[$ym] ?? 0;
        }

        // 2. Student Distribution by Program (Bar Chart + Tables toggle)
        $programAbbreviations = [
            'BS Computer Science' => 'BSCS',
            'BS Information Technology' => 'BSIT',
            'BS Nursing' => 'BSN',
            'BS Accountancy' => 'BSA',
            'BS Psychology' => 'BSPsy',
            'BS Business Administration' => 'BSBA',
        ];

        $programCounts = Student::select('program', DB::raw('count(*) as count'))
            ->groupBy('program')
            ->orderByDesc('count')
            ->get();

        $programLabels = [];
        $programFullNames = [];
        $programValues = [];
        $programRows = [];

        foreach ($programCounts as $row) {
            $short = $programAbbreviations[$row->program] ?? $row->program;
            $share = $studentCount > 0 ? round(($row->count / $studentCount) * 100, 1) : 0;
            $programLabels[] = $short;
            $programFullNames[] = $row->program;
            $programValues[] = (int) $row->count;
            $programRows[] = [
                'short' => $short,
                'name' => $row->program,
                'count' => (int) $row->count,
                'share' => $share,
            ];
        }

        $peakValue = !empty($programValues) ? max($programValues) : 0;
        $peakIndex = !empty($programValues) ? array_search($peakValue, $programValues, true) : 0;

        // 3. Locker Capacity Breakdown
        $lockerSafeTotal = max(1, $lockersTotal);
        $lockerBreakdown = [
            'available' => $lockersAvailable,
            'occupied' => $lockersOccupied,
            'maintenance' => $lockersMaintenance,
            'total' => $lockersTotal,
            'available_pct' => $lockersTotal > 0 ? round(($lockersAvailable / $lockerSafeTotal) * 100, 1) : 0,
            'occupied_pct' => $lockersTotal > 0 ? round(($lockersOccupied / $lockerSafeTotal) * 100, 1) : 0,
            'maintenance_pct' => $lockersTotal > 0 ? round(($lockersMaintenance / $lockerSafeTotal) * 100, 1) : 0,
        ];

        // 4. Compliance & Welfare Gauges (3 Circular Progress Rings)
        $expectedDocs = $studentCount * 3;
        $docsPct = $expectedDocs > 0 ? min(100, round(($totalDocuments / $expectedDocs) * 100, 1)) : 0;

        $approvedDecisions = $approvedScholarships + $approvedInsurance;
        $disapprovedDecisions = $disapprovedScholarships + $disapprovedInsurance;
        $decidedCount = $approvedDecisions + $disapprovedDecisions;
        $approvalPct = $decidedCount > 0 ? round(($approvedDecisions / $decidedCount) * 100, 1) : 0;

        $clearancePct = $totalDrugTests > 0 ? round(($negativeDrugTests / $totalDrugTests) * 100, 1) : 0;

        // 5. Combined Decision Mix & UAEB Summary
        $pendingTotal = $pendingScholarships + $pendingInsurance;
        $allRequestsTotal = $approvedDecisions + $disapprovedDecisions + $pendingTotal;

        $uaebCategories = UaebScholar::select('scholarship_category', DB::raw('count(*) as count'))
            ->groupBy('scholarship_category')
            ->orderByDesc('count')
            ->pluck('count', 'scholarship_category')
            ->toArray();

        $avgGpa = AcademicRecord::avg('gpa');
        $totalServiceHours = UaebParticipation::sum('hours_rendered');

        $charts = [
            'activity_trends' => [
                'labels' => $trendLabels,
                'requests' => $trendRequests,
                'screenings' => $trendScreenings,
                'total' => array_sum($trendRequests) + array_sum($trendScreenings),
            ],
            'program_distribution' => [
                'labels' => $programLabels,
                'full_names' => $programFullNames,
                'values' => $programValues,
                'peak_index' => $peakIndex,
                'peak_value' => $peakValue,
                'rows' => $programRows,
            ],
            'locker_breakdown' => $lockerBreakdown,
            'compliance_gauges' => [
                'docs_pct' => $docsPct,
                'docs_total' => $totalDocuments,
                'docs_expected' => $expectedDocs,
                'approval_pct' => $approvalPct,
                'approved_count' => $approvedDecisions,
                'decided_count' => $decidedCount,
                'clearance_pct' => $clearancePct,
                'negative_tests' => $negativeDrugTests,
                'total_tests' => $totalDrugTests,
            ],
            'decision_mix' => [
                'approved' => $approvedDecisions,
                'pending' => $pendingTotal,
                'disapproved' => $disapprovedDecisions,
                'total' => $allRequestsTotal,
            ],
            'uaeb_summary' => [
                'categories' => $uaebCategories,
                'avg_gpa' => $avgGpa !== null ? round($avgGpa, 2) : 0,
                'total_hours' => round($totalServiceHours ?? 0, 1),
                'active_scholars' => $uaebScholarsCount,
            ],
            'interventions_summary' => [
                'ongoing' => $activeInterventions,
                'completed' => $completedInterventions,
                'dropped' => $droppedInterventions,
            ],
        ];

        // Recent applications needing action
        $recent_scholarships = ScholarshipApplication::with('student')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Recent insurance claims
        $recent_claims = InsuranceClaim::with('student')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Active interventions
        $recent_interventions = Intervention::with('student')
            ->where('status', 'ongoing')
            ->latest()
            ->take(4)
            ->get();

        return view('dashboard', compact(
            'stats',
            'charts',
            'recent_scholarships',
            'recent_claims',
            'recent_interventions'
        ));
    }
}
