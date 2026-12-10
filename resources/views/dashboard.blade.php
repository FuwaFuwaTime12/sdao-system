@extends('layouts.app')

@section('page_title', 'Dashboards')
@section('page_subtitle', 'Welcome, ' . Auth::user()->name . ' • Student Development and Activities Office Overview')

@section('page_actions')
    <a href="{{ route('lockers.index') }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-boxes-stacked"></i> Lockers
    </a>
    <a href="{{ route('uaeb.analytics') }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-chart-pie"></i> Full Analytics
    </a>
    <a href="{{ route('scholarships.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus"></i> Record Application
    </a>
@endsection

@section('content')
<style>
    /* Slim Top KPI Strip */
    .kpi-pill-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
        color: inherit;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    }
    .kpi-pill-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
        border-color: #cbd5e1;
        color: inherit;
    }
    .kpi-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }
    .kpi-label {
        font-size: 0.69rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 1px;
    }
    .kpi-val {
        font-size: 1.25rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.1;
    }

    /* Soft Icon Tints */
    .bg-soft-blue { background-color: #eff6ff; color: #2563eb; }
    .bg-soft-green { background-color: #ecfdf5; color: #059669; }
    .bg-soft-purple { background-color: #f5f3ff; color: #7c3aed; }
    .bg-soft-amber { background-color: #fffbeb; color: #d97706; }
    .bg-soft-orange { background-color: #fff7ed; color: #ea580c; }
    .bg-soft-rose { background-color: #fff1f2; color: #e11d48; }

    /* Analytical Dashboard Cards */
    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        height: 100%;
        min-width: 0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .dash-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }
    .dash-card-title {
        font-size: 0.92rem;
        font-weight: 600;
        color: #475569;
        margin: 0;
    }
    .dash-headline-val {
        font-size: 1.55rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.15;
        letter-spacing: -0.5px;
    }
    .dash-headline-sub {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 2px;
    }

    /* Card Tabs (Charts | Tables) */
    .card-tab-group {
        display: inline-flex;
        align-items: center;
        gap: 14px;
    }
    .card-tab-btn {
        background: none;
        border: none;
        border-bottom: 2.5px solid transparent;
        padding: 0 0 5px;
        font-size: 0.9rem;
        font-weight: 600;
        color: #94a3b8;
        cursor: pointer;
    }
    .card-tab-btn:hover {
        color: #334155;
    }
    .card-tab-btn.active {
        color: #2563eb;
        border-bottom: 2.5px solid #2563eb;
    }

    /* Legend Dots */
    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 6px;
        flex-shrink: 0;
    }

    /* Donut Center Text */
    .donut-wrap {
        position: relative;
        width: 142px;
        height: 142px;
        flex-shrink: 0;
    }
    .donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
    }

    /* Action Queue List Rows */
    .queue-filter-group {
        display: inline-flex;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 2px;
    }
    .queue-filter-btn {
        border: none;
        background: transparent;
        font-size: 0.72rem;
        font-weight: 600;
        color: #64748b;
        padding: 4px 9px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .queue-filter-btn.active {
        background: #ffffff;
        color: var(--nu-blue);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .queue-list {
        max-height: 222px;
        overflow-y: auto;
        margin: 0 -4px;
        padding: 0 4px;
    }
    .queue-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .queue-row:last-child {
        border-bottom: none;
    }

    /* Spotlight Banner inside Efficiency Card */
    .tat-spotlight {
        background: linear-gradient(135deg, #232d65 0%, #2563eb 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 13px 16px;
        position: relative;
        overflow: hidden;
    }
    .tat-spotlight::after {
        content: "";
        position: absolute;
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: rgba(245, 166, 35, 0.16);
        top: -36px;
        right: -28px;
        pointer-events: none;
    }

    /* Slide Controls */
    .slide-nav-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .slide-nav-btn:hover {
        background: #f1f5f9;
        color: var(--nu-blue);
    }
    .slide-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #cbd5e1;
        border: none;
        padding: 0;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .slide-dot.active {
        background: #2563eb;
        width: 18px;
        border-radius: 999px;
    }

    /* Mini Ring Gauges */
    .mini-ring-wrap {
        position: relative;
        width: 96px;
        height: 96px;
        margin: 0 auto 10px;
    }
    .mini-ring-center {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.05rem;
        color: #0f172a;
        pointer-events: none;
    }
</style>

<!-- 1. COMPACT KPI SUMMARY STRIP -->
<div class="row g-3 mb-3">
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('documents.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-blue"><i class="fas fa-users"></i></div>
            <div>
                <div class="kpi-label">Students</div>
                <div class="kpi-val">{{ $stats['students'] ?? 0 }}</div>
            </div>
        </a>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('lockers.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-green"><i class="fas fa-boxes-stacked"></i></div>
            <div>
                <div class="kpi-label">Lockers</div>
                <div class="kpi-val">{{ $stats['lockers_available'] ?? 0 }}<span class="text-muted fw-normal" style="font-size: 0.78rem;">/{{ $stats['lockers_total'] ?? 40 }}</span></div>
            </div>
        </a>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('uaeb.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-purple"><i class="fas fa-graduation-cap"></i></div>
            <div>
                <div class="kpi-label">Scholars</div>
                <div class="kpi-val">{{ $stats['uaeb_scholars'] ?? 0 }}</div>
            </div>
        </a>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('scholarships.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-amber"><i class="fas fa-award"></i></div>
            <div>
                <div class="kpi-label">CHED / INR</div>
                <div class="kpi-val">{{ $stats['pending_scholarships'] ?? 0 }} <span class="text-warning fw-normal" style="font-size: 0.72rem;">pending</span></div>
            </div>
        </a>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('insurance.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-orange"><i class="fas fa-file-shield"></i></div>
            <div>
                <div class="kpi-label">Insurance</div>
                <div class="kpi-val">{{ $stats['pending_insurance'] ?? 0 }} <span class="text-warning fw-normal" style="font-size: 0.72rem;">claims</span></div>
            </div>
        </a>
    </div>
    <div class="col-xl-2 col-md-4 col-sm-6">
        <a href="{{ route('interventions.index') }}" class="kpi-pill-card">
            <div class="kpi-icon-box bg-soft-rose"><i class="fas fa-hands-holding-child"></i></div>
            <div>
                <div class="kpi-label">Interventions</div>
                <div class="kpi-val">{{ $stats['active_interventions'] ?? 0 }}</div>
            </div>
        </a>
    </div>
</div>

<!-- 2. MAIN HOME GRAPHS & INSIGHTS GRID (ROW 1: 3 CHARTS) -->
<div class="row g-3 mb-3">
    <!-- Card 1: Activity & Screening Trends (Smooth Area/Line Chart) -->
    <div class="col-xl-4 col-lg-6">
        <div class="dash-card">
            <div class="dash-card-header">
                <h6 class="dash-card-title">Activity Statistics</h6>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-link text-muted p-0 border-0" data-bs-toggle="dropdown" aria-label="Activity links">
                        <i class="fas fa-ellipsis-h"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('scholarships.index') }}">Scholarship Applications</a></li>
                        <li><a class="dropdown-item" href="{{ route('insurance.index') }}">Insurance Claims</a></li>
                        <li><a class="dropdown-item" href="{{ route('drug-tests.index') }}">Drug Testing Records</a></li>
                    </ul>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="dash-headline-val">{{ $charts['activity_trends']['total'] }}</div>
                    <div class="dash-headline-sub">Submissions &amp; Screenings</div>
                </div>
                <div class="d-flex flex-column gap-1 text-end" style="font-size: 0.78rem; color: #475569;">
                    <div class="d-flex align-items-center justify-content-end">
                        <span class="legend-dot" style="background: #2563eb;"></span> Requests
                    </div>
                    <div class="d-flex align-items-center justify-content-end">
                        <span class="legend-dot" style="background: #f5a623;"></span> Drug Tests
                    </div>
                </div>
            </div>

            <div class="flex-grow-1" style="height: 175px; min-height: 175px; position: relative;">
                <canvas id="activityTrendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Card 2: Students by Program (Bar Chart + Charts/Tables Toggle) -->
    <div class="col-xl-4 col-lg-6">
        <div class="dash-card">
            <div class="dash-card-header">
                <div class="card-tab-group" role="tablist">
                    <button type="button" class="card-tab-btn active" id="tabProgramCharts" data-program-tab="charts">Charts</button>
                    <button type="button" class="card-tab-btn" id="tabProgramTables" data-program-tab="tables">Tables</button>
                </div>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-link text-muted p-0 border-0" data-bs-toggle="dropdown" aria-label="Program links">
                        <i class="fas fa-ellipsis-h"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('documents.index') }}">Enrollment Docs Matrix</a></li>
                        <li><a class="dropdown-item" href="{{ route('students.create') }}">Register New Student</a></li>
                    </ul>
                </div>
            </div>

            <div class="mb-2">
                <div class="d-flex align-items-baseline gap-2">
                    <span class="dash-headline-val">{{ $stats['students'] ?? 0 }}</span>
                    <span class="badge rounded-pill bg-success-subtle text-success fw-semibold" style="font-size: 0.74rem;">
                        <i class="fas fa-file-check me-1"></i> {{ $charts['compliance_gauges']['docs_pct'] }}% forms archived
                    </span>
                </div>
                <div class="dash-headline-sub">Students by Academic Program</div>
            </div>

            <div id="programChartPane" class="flex-grow-1" style="height: 175px; min-height: 175px; position: relative;">
                <canvas id="programBarChart"></canvas>
            </div>

            <div id="programTablePane" class="flex-grow-1 d-none" style="max-height: 175px; overflow-y: auto;">
                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Program</th>
                            <th class="text-end">Students</th>
                            <th class="text-end">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($charts['program_distribution']['rows'] as $row)
                            <tr>
                                <td class="fw-medium text-dark">{{ $row['name'] }}</td>
                                <td class="text-end fw-bold">{{ $row['count'] }}</td>
                                <td class="text-end text-muted">{{ $row['share'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-3">No students recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Card 3: Locker Capacity Breakdown (Donut Chart + 3 Bottom Metrics) -->
    <div class="col-xl-4 col-lg-12">
        <div class="dash-card">
            <div class="dash-card-header">
                <h6 class="dash-card-title">Locker Capacity</h6>
                <a href="{{ route('lockers.index') }}" class="text-decoration-none small fw-semibold" style="color: #2563eb;">
                    Manage <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="flex-grow-1 d-flex align-items-center justify-content-around gap-3 my-1">
                <div class="donut-wrap">
                    <canvas id="lockerDonutChart"></canvas>
                    <div class="donut-center">
                        <span class="text-muted" style="font-size: 0.72rem; font-weight: 500;">Total Lockers</span>
                        <span class="fw-bold text-dark" style="font-size: 1.5rem; line-height: 1.1;">{{ $charts['locker_breakdown']['total'] }}</span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2" style="font-size: 0.82rem; color: #334155;">
                    <div class="d-flex align-items-center">
                        <span class="legend-dot" style="background: #2563eb;"></span>
                        <span class="fw-semibold me-1">{{ $charts['locker_breakdown']['available_pct'] }}%</span>
                        <span class="text-muted">Available</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="legend-dot" style="background: #232d65;"></span>
                        <span class="fw-semibold me-1">{{ $charts['locker_breakdown']['occupied_pct'] }}%</span>
                        <span class="text-muted">Occupied</span>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="legend-dot" style="background: #f5a623;"></span>
                        <span class="fw-semibold me-1">{{ $charts['locker_breakdown']['maintenance_pct'] }}%</span>
                        <span class="text-muted">Maint.</span>
                    </div>
                </div>
            </div>

            <div class="row text-center g-0 border-top pt-3 mt-2">
                <div class="col-4 border-end">
                    <div class="fw-bold fs-5 text-dark">{{ $charts['locker_breakdown']['available'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Available</div>
                </div>
                <div class="col-4 border-end">
                    <div class="fw-bold fs-5 text-dark">{{ $charts['locker_breakdown']['occupied'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Occupied</div>
                </div>
                <div class="col-4">
                    <div class="fw-bold fs-5 text-dark">{{ $charts['locker_breakdown']['maintenance'] }}</div>
                    <div class="text-muted" style="font-size: 0.74rem;">Maintenance</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. ROW 2: ACTION QUEUE, EFFICIENCY & UAEB SLIDER, COMPLIANCE RINGS -->
<div class="row g-3">
    <!-- Card 4: Action Queue (Pending Reviews List) -->
    <div class="col-xl-4 col-lg-6">
        <div class="dash-card">
            <div class="dash-card-header">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="dash-card-title">Action Queue</h6>
                    <span class="badge bg-warning-subtle text-dark border" style="font-size: 0.7rem;">
                        {{ ($stats['pending_scholarships'] ?? 0) + ($stats['pending_insurance'] ?? 0) }} pending
                    </span>
                </div>
                <div class="queue-filter-group">
                    <button type="button" class="queue-filter-btn active" data-queue-filter="all">All</button>
                    <button type="button" class="queue-filter-btn" data-queue-filter="scholarship">Grants</button>
                    <button type="button" class="queue-filter-btn" data-queue-filter="claim">Claims</button>
                </div>
            </div>

            <div class="queue-list flex-grow-1" id="actionQueueList">
                @php $hasQueueItems = false; @endphp

                @foreach($recent_scholarships as $app)
                    @php $hasQueueItems = true; @endphp
                    <div class="queue-row" data-queue-type="scholarship">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <div class="kpi-icon-box bg-soft-amber" style="width: 36px; height: 36px; font-size: 0.88rem;">
                                <i class="fas fa-award"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;">
                                    {{ $app->student->name ?? 'Student #' . $app->student_id }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    {{ str_replace('_', ' ', $app->scholarship_type) }} &bull; {{ $app->academic_year }}
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('scholarships.show', $app->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2 flex-shrink-0" style="font-size: 0.74rem;">
                            Review
                        </a>
                    </div>
                @endforeach

                @foreach($recent_claims as $claim)
                    @php $hasQueueItems = true; @endphp
                    <div class="queue-row" data-queue-type="claim">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <div class="kpi-icon-box bg-soft-orange" style="width: 36px; height: 36px; font-size: 0.88rem;">
                                <i class="fas fa-file-shield"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;">
                                    {{ $claim->student->name ?? 'Student #' . $claim->student_id }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    {{ \Carbon\Carbon::parse($claim->incident_date)->format('M d') }} &bull; {{ Str::limit($claim->incident_description, 26) }}
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('insurance.show', $claim->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2 flex-shrink-0" style="font-size: 0.74rem;">
                            Review
                        </a>
                    </div>
                @endforeach

                @if(!$hasQueueItems)
                    <div class="text-center text-muted py-5 small">
                        <i class="fas fa-check-circle text-success fs-4 d-block mb-2"></i>
                        No pending items awaiting review.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Card 5: Processing Efficiency & UAEB Insights (Interactive 2-Slide Card) -->
    <div class="col-xl-4 col-lg-6">
        <div class="dash-card">
            <div class="dash-card-header">
                <h6 class="dash-card-title" id="insightCardTitle">Turnaround &amp; Outcomes</h6>
                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;" id="insightCardBadge">
                    {{ $stats['total_processed_requests'] ?? 0 }} evaluated
                </span>
            </div>

            <!-- Slide 1: Processing Efficiency & Request Breakdown -->
            <div id="insightSlide0" class="flex-grow-1 d-flex flex-column justify-content-between">
                <div class="tat-spotlight mb-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-uppercase opacity-75 fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.7px;">
                                Avg Turnaround Time
                            </div>
                            <div class="fw-bold mt-1" style="font-size: 1.75rem; line-height: 1.1;">
                                <i class="fas fa-bolt text-warning me-1" style="font-size: 1.25rem;"></i>{{ $stats['avg_turnaround_time'] ?? 'N/A' }}
                            </div>
                            <div class="opacity-75 mt-1" style="font-size: 0.74rem;">
                                Submission to SDAO decision approval
                            </div>
                        </div>
                        <span class="badge bg-white text-dark fw-bold" style="font-size: 0.72rem;">
                            {{ $stats['total_processed_requests'] ?? 0 }} logs
                        </span>
                    </div>
                </div>

                @php
                    $mixTotal = max(1, $charts['decision_mix']['total']);
                    $appPctBar = round(($charts['decision_mix']['approved'] / $mixTotal) * 100);
                    $penPctBar = round(($charts['decision_mix']['pending'] / $mixTotal) * 100);
                    $disPctBar = max(0, 100 - $appPctBar - $penPctBar);
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold text-dark">Requests Decision Split</span>
                        <span class="text-muted">{{ $charts['decision_mix']['total'] }} total</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 999px;">
                        <div class="progress-bar bg-success" style="width: {{ $appPctBar }}%" title="Approved"></div>
                        <div class="progress-bar bg-warning" style="width: {{ $penPctBar }}%" title="Pending"></div>
                        <div class="progress-bar bg-danger" style="width: {{ $disPctBar }}%" title="Disapproved"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-2" style="font-size: 0.74rem; color: #64748b;">
                        <span><i class="fas fa-circle text-success me-1"></i> {{ $charts['decision_mix']['approved'] }} Approved</span>
                        <span><i class="fas fa-circle text-warning me-1"></i> {{ $charts['decision_mix']['pending'] }} Pending</span>
                        <span><i class="fas fa-circle text-danger me-1"></i> {{ $charts['decision_mix']['disapproved'] }} Denied</span>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light border">
                    <span class="small fw-semibold text-dark">
                        <i class="fas fa-hands-holding-child text-danger me-1"></i>
                        {{ $charts['interventions_summary']['ongoing'] }} Active 6-Mo Interventions
                    </span>
                    <a href="{{ route('interventions.index') }}" class="text-decoration-none small fw-semibold" style="color: #2563eb;">
                        Track &rarr;
                    </a>
                </div>
            </div>

            <!-- Slide 2: UAEB Scholars Category Mini Graph -->
            <div id="insightSlide1" class="flex-grow-1 d-none flex-column justify-content-between">
                <div class="row g-2 mb-2 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark">{{ $charts['uaeb_summary']['active_scholars'] }}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Scholars</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark">{{ number_format($charts['uaeb_summary']['avg_gpa'], 2) }}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Avg GPA</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="fw-bold text-dark">{{ $charts['uaeb_summary']['total_hours'] }}h</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Service Hrs</div>
                        </div>
                    </div>
                </div>

                <div style="height: 140px; position: relative;">
                    <canvas id="uaebMiniChart"></canvas>
                </div>

                <div class="text-end mt-2">
                    <a href="{{ route('uaeb.analytics') }}" class="text-decoration-none small fw-semibold" style="color: #2563eb;">
                        Open Full UAEB Analytics <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            <!-- Slide Switcher Footer -->
            <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top">
                <button type="button" class="slide-nav-btn" id="insightPrev" aria-label="Previous insight slide">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="slide-dot active" data-slide-to="0" aria-label="Turnaround Overview"></button>
                    <button type="button" class="slide-dot" data-slide-to="1" aria-label="UAEB Scholars Overview"></button>
                </div>
                <button type="button" class="slide-nav-btn" id="insightNext" aria-label="Next insight slide">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Card 6: Compliance & Health Rates (3 Mini Donut Progress Rings) -->
    <div class="col-xl-4 col-lg-12">
        <div class="dash-card">
            <div class="dash-card-header">
                <h6 class="dash-card-title">Proportion per category</h6>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-link text-muted p-0 border-0" data-bs-toggle="dropdown" aria-label="Compliance links">
                        <i class="fas fa-ellipsis-h"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('documents.index') }}">Enrollment Documents</a></li>
                        <li><a class="dropdown-item" href="{{ route('scholarships.index') }}">Scholarships (CHED/INR)</a></li>
                        <li><a class="dropdown-item" href="{{ route('drug-tests.index') }}">Drug Testing Records</a></li>
                    </ul>
                </div>
            </div>

            <div class="flex-grow-1 d-flex align-items-center">
                <div class="row w-100 g-2 text-center align-items-center">
                    <div class="col-4">
                        <div class="mini-ring-wrap">
                            <canvas id="ringDocs"></canvas>
                            <div class="mini-ring-center">{{ $charts['compliance_gauges']['docs_pct'] }}%</div>
                        </div>
                        <div class="text-muted mb-1" style="font-size: 0.72rem;">
                            {{ $charts['compliance_gauges']['docs_total'] }}/{{ $charts['compliance_gauges']['docs_expected'] }} forms
                        </div>
                        <div class="d-inline-flex align-items-center fw-medium text-dark" style="font-size: 0.76rem;">
                            <span class="legend-dot" style="background: #2563eb;"></span> Docs
                        </div>
                    </div>

                    <div class="col-4">
                        <div class="mini-ring-wrap">
                            <canvas id="ringApproval"></canvas>
                            <div class="mini-ring-center">{{ $charts['compliance_gauges']['approval_pct'] }}%</div>
                        </div>
                        <div class="text-muted mb-1" style="font-size: 0.72rem;">
                            {{ $charts['compliance_gauges']['approved_count'] }}/{{ $charts['compliance_gauges']['decided_count'] }} decided
                        </div>
                        <div class="d-inline-flex align-items-center fw-medium text-dark" style="font-size: 0.76rem;">
                            <span class="legend-dot" style="background: #f5a623;"></span> Approved
                        </div>
                    </div>

                    <div class="col-4">
                        <div class="mini-ring-wrap">
                            <canvas id="ringClearance"></canvas>
                            <div class="mini-ring-center">{{ $charts['compliance_gauges']['clearance_pct'] }}%</div>
                        </div>
                        <div class="text-muted mb-1" style="font-size: 0.72rem;">
                            {{ $charts['compliance_gauges']['negative_tests'] }}/{{ $charts['compliance_gauges']['total_tests'] }} cleared
                        </div>
                        <div class="d-inline-flex align-items-center fw-medium text-dark" style="font-size: 0.76rem;">
                            <span class="legend-dot" style="background: #7c3aed;"></span> Screened
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-nowrap gap-2 px-3 py-2 mt-3 rounded-3 bg-light border" style="font-size: 0.78rem;">
                <span class="fw-semibold text-dark text-truncate" style="white-space: nowrap;">
                    <i class="fas fa-user-clock text-primary me-1"></i>{{ $stats['active_assistants'] ?? 0 }} Active SAs &bull; {{ number_format($stats['total_sa_hours'] ?? 0, 1) }}h logged
                </span>
                <div class="d-flex align-items-center gap-2 flex-shrink-0" style="white-space: nowrap;">
                    <a href="{{ route('student-assistants.analytics') }}" class="text-decoration-none fw-semibold text-secondary">Analytics</a>
                    <span class="text-muted opacity-50">|</span>
                    <a href="{{ route('student-assistants.index') }}" class="text-decoration-none fw-semibold" style="color: #2563eb;">Manage &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartData = @json($charts);

    // 1. Activity & Screening Trends (Smooth Dual-Line Area Chart)
    const trendCanvas = document.getElementById('activityTrendChart');
    if (trendCanvas) {
        const ctx = trendCanvas.getContext('2d');
        const blueGradient = ctx.createLinearGradient(0, 0, 0, 210);
        blueGradient.addColorStop(0, 'rgba(37, 99, 235, 0.24)');
        blueGradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.activity_trends.labels,
                datasets: [
                    {
                        label: 'Requests (Grants & Claims)',
                        data: chartData.activity_trends.requests,
                        borderColor: '#2563eb',
                        backgroundColor: blueGradient,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.42,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#2563eb',
                        pointBorderWidth: 2
                    },
                    {
                        label: 'Drug Screenings',
                        data: chartData.activity_trends.screenings,
                        borderColor: '#f5a623',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.42,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#f5a623',
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 8,
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 12 }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#94a3b8', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { precision: 0, color: '#94a3b8', font: { size: 11 } }
                    }
                }
            }
        });
    }

    // 2. Program Bar Chart + Peak Callout Badge
    const peakIndex = chartData.program_distribution.peak_index;
    const peakBadgePlugin = {
        id: 'peakBadgePlugin',
        afterDatasetsDraw(chart) {
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data || !meta.data[peakIndex]) return;
            const bar = meta.data[peakIndex];
            const val = chart.data.datasets[0].data[peakIndex];
            if (!val) return;

            const { ctx } = chart;
            const text = String(val);
            ctx.save();
            ctx.font = '600 11px Inter, sans-serif';
            const padX = 8;
            const boxW = ctx.measureText(text).width + padX * 2;
            const boxH = 22;
            const x = bar.x - boxW / 2;
            const y = bar.y - boxH - 8;

            ctx.fillStyle = '#ffffff';
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.roundRect(x, y, boxW, boxH, 6);
            ctx.fill();
            ctx.stroke();

            ctx.fillStyle = '#0f172a';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(text, bar.x, y + boxH / 2);
            ctx.restore();
        }
    };

    let programBarChart = null;
    const programCanvas = document.getElementById('programBarChart');
    if (programCanvas) {
        const values = chartData.program_distribution.values;
        const maxVal = values.length ? Math.max(...values) : 5;

        programBarChart = new Chart(programCanvas, {
            type: 'bar',
            data: {
                labels: chartData.program_distribution.labels,
                datasets: [{
                    label: 'Students',
                    data: values,
                    backgroundColor: values.map((_, idx) => idx === peakIndex ? '#232d65' : '#60a5fa'),
                    borderRadius: 6,
                    barPercentage: 0.56,
                    categoryPercentage: 0.8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 24, right: 12, left: 2 }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title(items) {
                                const idx = items[0]?.dataIndex ?? 0;
                                return chartData.program_distribution.full_names[idx] || items[0].label;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#64748b', font: { size: 10, weight: '500' } }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxVal + Math.max(2, Math.ceil(maxVal * 0.3)),
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { precision: 0, color: '#94a3b8', font: { size: 11 } }
                    }
                }
            },
            plugins: [peakBadgePlugin]
        });
    }

    // Charts | Tables Toggle in Card 2
    const chartPane = document.getElementById('programChartPane');
    const tablePane = document.getElementById('programTablePane');
    document.querySelectorAll('[data-program-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-program-tab]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.getAttribute('data-program-tab');
            if (tab === 'tables') {
                chartPane.classList.add('d-none');
                tablePane.classList.remove('d-none');
            } else {
                tablePane.classList.add('d-none');
                chartPane.classList.remove('d-none');
                if (programBarChart) programBarChart.resize();
            }
        });
    });

    // 3. Locker Capacity Donut Chart
    const lockerCanvas = document.getElementById('lockerDonutChart');
    if (lockerCanvas) {
        const lb = chartData.locker_breakdown;
        new Chart(lockerCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Available', 'Occupied', 'Maintenance'],
                datasets: [{
                    data: lb.total > 0 ? [lb.available, lb.occupied, lb.maintenance] : [1, 0, 0],
                    backgroundColor: ['#2563eb', '#232d65', '#f5a623'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '73%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        padding: 8,
                        cornerRadius: 8
                    }
                }
            }
        });
    }

    // 4. Action Queue Filter Pills
    document.querySelectorAll('[data-queue-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-queue-filter]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const filter = btn.getAttribute('data-queue-filter');
            document.querySelectorAll('#actionQueueList .queue-row').forEach(function (row) {
                if (filter === 'all' || row.getAttribute('data-queue-type') === filter) {
                    row.style.display = 'flex';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });

    // 5. Card 5 Interactive Slide Switcher + Lazy UAEB Mini Chart
    let currentSlide = 0;
    let uaebMiniChart = null;
    const slide0 = document.getElementById('insightSlide0');
    const slide1 = document.getElementById('insightSlide1');
    const cardTitle = document.getElementById('insightCardTitle');
    const cardBadge = document.getElementById('insightCardBadge');
    const dots = document.querySelectorAll('.slide-dot');

    function renderUaebMiniChart() {
        const uaebCanvas = document.getElementById('uaebMiniChart');
        if (!uaebCanvas) return;
        if (uaebMiniChart) {
            uaebMiniChart.resize();
            return;
        }
        const cats = chartData.uaeb_summary.categories || {};
        const labels = Object.keys(cats).length ? Object.keys(cats) : ['Academic Excellence', "Dean's List", 'Leadership'];
        const values = Object.keys(cats).length ? Object.values(cats) : [0, 0, 0];

        uaebMiniChart = new Chart(uaebCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Scholars',
                    data: values,
                    backgroundColor: ['#2563eb', '#232d65', '#f5a623'],
                    borderRadius: 6,
                    barThickness: 16
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { right: 12 } },
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        beginAtZero: true,
                        suggestedMax: (values.length ? Math.max(...values) : 5) + 1,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { precision: 0, font: { size: 10 }, color: '#94a3b8' }
                    },
                    y: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { size: 10, weight: '600' }, color: '#475569' }
                    }
                }
            }
        });
    }

    function setInsightSlide(index) {
        currentSlide = index;
        dots.forEach((d, idx) => d.classList.toggle('active', idx === index));
        if (index === 0) {
            slide1.classList.add('d-none');
            slide1.classList.remove('d-flex');
            slide0.classList.remove('d-none');
            slide0.classList.add('d-flex');
            cardTitle.textContent = 'Turnaround & Outcomes';
            cardBadge.textContent = '{{ $stats["total_processed_requests"] ?? 0 }} evaluated';
        } else {
            slide0.classList.add('d-none');
            slide0.classList.remove('d-flex');
            slide1.classList.remove('d-none');
            slide1.classList.add('d-flex');
            cardTitle.textContent = 'UAEB Scholars Snapshot';
            cardBadge.textContent = chartData.uaeb_summary.active_scholars + ' active';
            renderUaebMiniChart();
        }
    }

    document.getElementById('insightPrev')?.addEventListener('click', () => setInsightSlide(currentSlide === 0 ? 1 : 0));
    document.getElementById('insightNext')?.addEventListener('click', () => setInsightSlide(currentSlide === 1 ? 0 : 1));
    dots.forEach(d => d.addEventListener('click', () => setInsightSlide(Number(d.getAttribute('data-slide-to')))));

    // 6. Three Circular Progress Ring Gauges
    function createRingGauge(canvasId, percentage, color) {
        const el = document.getElementById(canvasId);
        if (!el) return;
        const pct = Math.max(0, Math.min(100, Number(percentage) || 0));
        new Chart(el, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [pct, Math.max(0, 100 - pct)],
                    backgroundColor: [color, '#e2e8f0'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '76%',
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                }
            }
        });
    }

    createRingGauge('ringDocs', chartData.compliance_gauges.docs_pct, '#2563eb');
    createRingGauge('ringApproval', chartData.compliance_gauges.approval_pct, '#f5a623');
    createRingGauge('ringClearance', chartData.compliance_gauges.clearance_pct, '#7c3aed');
});
</script>
@endpush
