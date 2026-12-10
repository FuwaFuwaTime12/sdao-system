@extends('layouts.app')

@section('page_title', 'Student Assistant Descriptive Analytics')
@section('page_subtitle', 'Monthly service hours trends, office distribution & quota utilization • NU Laguna')

@section('page_actions')
    <a href="{{ route('student-assistants.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Roster
    </a>
    <a href="{{ route('student-assistants.analytics.report.pdf', request()->only('office', 'year', 'status')) }}" class="btn btn-sm btn-primary">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
@endsection

@push('styles')
<style>
    .min-w-0 { min-width: 0 !important; }

    .sa-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 13px 14px;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 11px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .sa-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }
    .sa-kpi-label {
        font-size: 0.67rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 2px;
    }
    .sa-kpi-val {
        font-size: 1.32rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.1;
    }
    .sa-kpi-unit {
        font-size: 0.8rem;
        font-weight: 500;
        color: #64748b;
    }
    .sa-kpi-sub {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 2px;
    }

    .bg-soft-blue { background-color: #eff6ff; color: #2563eb; }
    .bg-soft-slate { background-color: #f1f5f9; color: #1b2453; }
    .bg-soft-green { background-color: #ecfdf5; color: #059669; }
    .bg-soft-amber { background-color: #fffbeb; color: #d97706; }

    .sa-scope-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
    }
    .sa-scope-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sa-scope-bar .form-select {
        height: 34px;
        font-size: 0.8rem;
        font-weight: 500;
        color: #1e293b;
        background-color: #f8fafc;
        border-color: #e2e8f0;
        border-radius: 8px;
        padding-right: 28px;
        width: auto;
        min-width: 150px;
    }
    .sa-scope-source {
        font-size: 0.75rem;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .sa-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .sa-panel-title {
        font-size: 0.96rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
    }
    .sa-panel-sub {
        font-size: 0.75rem;
        color: #64748b;
        margin: 2px 0 0;
    }

    .cat-body-layout {
        display: flex;
        align-items: center;
        gap: 16px;
        margin: auto 0;
        padding: 6px 0;
    }
    .donut-wrap {
        position: relative;
        width: 126px;
        height: 126px;
        flex-shrink: 0;
    }
    .cat-legend-list {
        flex: 1 1 0;
        min-width: 0;
    }
    .donut-center-label {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .donut-center-kicker {
        font-size: 0.69rem;
        color: #64748b;
        font-weight: 500;
        line-height: 1.1;
    }
    .donut-center-val {
        font-size: 1.4rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.15;
    }
    .cat-legend-item + .cat-legend-item {
        margin-top: 10px;
    }
    .cat-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .mini-track {
        width: 100%;
        height: 4px;
        background-color: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 4px;
    }
    .mini-fill {
        height: 100%;
        border-radius: 999px;
    }

    .rank-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 7px 0;
    }
    .rank-badge {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 700;
        flex-shrink: 0;
        background-color: #f1f5f9;
        color: #475569;
    }
    .rank-badge.is-top {
        background-color: #1b2453;
        color: #ffffff;
    }
    .rank-info {
        width: 170px;
        min-width: 135px;
        flex-shrink: 0;
    }
    .rank-name {
        font-size: 0.82rem;
        font-weight: 600;
        color: #0f172a;
        text-decoration: none;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rank-name:hover {
        color: var(--nu-royal);
        text-decoration: underline;
    }
    .rank-meta {
        font-size: 0.71rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rank-bar-track {
        flex: 1;
        height: 7px;
        background-color: #f1f5f9;
        border-radius: 999px;
        overflow: hidden;
        min-width: 60px;
    }
    .rank-bar-fill {
        height: 100%;
        background-color: #10b981;
        border-radius: 999px;
    }
    .rank-metric {
        width: 96px;
        text-align: right;
        font-size: 0.78rem;
        flex-shrink: 0;
        white-space: nowrap;
    }

    .sa-footer-pill {
        margin-top: auto;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: 0.74rem;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
</style>
@endpush

@section('content')
@php
    $kpis = $analytics['kpis'];
    $filters = $analytics['filters'];
    $monthlyTrend = $analytics['monthly_trend'];
    $officeBreakdown = $analytics['office_breakdown'];
    $utilizationBands = $analytics['utilization_bands'];
    $saRankings = $analytics['sa_rankings'];
@endphp

{{-- 1. KPI Strip --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3">
        <div class="sa-kpi-card">
            <div class="sa-kpi-icon bg-soft-blue">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="min-w-0">
                <div class="sa-kpi-label">SA Cohort</div>
                <div class="sa-kpi-val">
                    {{ $kpis['active_assistants'] }} <span class="sa-kpi-unit">active / {{ $kpis['total_assistants'] }}</span>
                </div>
                <div class="sa-kpi-sub">{{ $kpis['office_count'] }} {{ \Illuminate\Support\Str::plural('office', $kpis['office_count']) }} served</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="sa-kpi-card">
            <div class="sa-kpi-icon bg-soft-green">
                <i class="far fa-clock"></i>
            </div>
            <div class="min-w-0">
                <div class="sa-kpi-label">Service Hours Rendered</div>
                <div class="sa-kpi-val">{{ number_format($kpis['total_hours'], 1) }}h</div>
                <div class="sa-kpi-sub">{{ $kpis['total_logs'] }} encoded DTR {{ \Illuminate\Support\Str::plural('log', $kpis['total_logs']) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="sa-kpi-card">
            <div class="sa-kpi-icon bg-soft-slate">
                <i class="fas fa-gauge-high"></i>
            </div>
            <div class="min-w-0">
                <div class="sa-kpi-label">Avg Quota Utilization</div>
                <div class="sa-kpi-val">{{ $kpis['avg_utilization_pct'] }}%</div>
                <div class="sa-kpi-sub">{{ number_format($kpis['avg_hours_per_sa'], 1) }}h avg rendered / SA</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="sa-kpi-card">
            <div class="sa-kpi-icon bg-soft-amber">
                <i class="fas fa-award"></i>
            </div>
            <div class="min-w-0">
                <div class="sa-kpi-label">Quota Met (100%+)</div>
                <div class="sa-kpi-val">
                    {{ $kpis['quota_met_count'] }} <span class="sa-kpi-unit">/ {{ $kpis['total_assistants'] }}</span>
                </div>
                <div class="sa-kpi-sub">{{ $kpis['near_quota_count'] }} near quota &bull; {{ $kpis['low_utilization_count'] }} low util.</div>
            </div>
        </div>
    </div>
</div>

{{-- 2. Scope Toolbar --}}
<form method="GET" action="{{ route('student-assistants.analytics') }}" class="sa-scope-bar mb-3">
    <div class="sa-scope-controls">
        <span class="small fw-semibold text-secondary me-1">Filter Scope:</span>

        <select name="office" class="form-select form-select-sm" aria-label="Filter by Office" onchange="this.form.submit()">
            <option value="all" {{ empty($filters['office']) ? 'selected' : '' }}>All Offices</option>
            @foreach($filters['available_offices'] as $office)
                <option value="{{ $office }}" {{ $filters['office'] === $office ? 'selected' : '' }}>{{ $office }}</option>
            @endforeach
        </select>

        <select name="year" class="form-select form-select-sm" aria-label="Filter by Year" onchange="this.form.submit()">
            <option value="all" {{ empty($filters['year']) ? 'selected' : '' }}>All Years</option>
            @foreach($filters['available_years'] as $yr)
                <option value="{{ $yr }}" {{ (int) $filters['year'] === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
            @endforeach
        </select>

        <select name="status" class="form-select form-select-sm" aria-label="Filter by Status" onchange="this.form.submit()">
            <option value="all" {{ empty($filters['status']) ? 'selected' : '' }}>All Status</option>
            <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
            <option value="completed" {{ $filters['status'] === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
        </select>

        @if($filters['office'] || $filters['year'] || $filters['status'])
            <a href="{{ route('student-assistants.analytics') }}" class="btn btn-sm btn-link text-decoration-none text-secondary px-2">Reset</a>
        @endif
    </div>

    <div class="sa-scope-source">
        <i class="fas fa-clipboard-list"></i>
        <span>Source: Physical DTR / Log Sheets (Staff-Encoded)</span>
    </div>
</form>

{{-- 3. Row 1: Quota Utilization Distribution (Donut) + Monthly Service Hours Trend --}}
<div class="row g-3 mb-3">
    <div class="col-lg-5 col-xl-4">
        <div class="sa-panel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="sa-panel-title">Quota Utilization Distribution</h6>
                <span class="small text-secondary">{{ $kpis['total_assistants'] }} SAs</span>
            </div>

            @if($kpis['total_assistants'] > 0)
                <div class="cat-body-layout">
                    <div class="donut-wrap">
                        <canvas id="utilizationDonutChart"></canvas>
                        <div class="donut-center-label">
                            <span class="donut-center-kicker">Cohort</span>
                            <span class="donut-center-val">{{ $kpis['total_assistants'] }}</span>
                        </div>
                    </div>

                    <div class="cat-legend-list">
                        @foreach($utilizationBands as $band)
                            <div class="cat-legend-item">
                                <div class="d-flex justify-content-between align-items-center gap-2" style="font-size: 0.74rem;">
                                    <span class="d-inline-flex align-items-center gap-1 fw-semibold text-dark min-w-0">
                                        <span class="cat-dot" style="background-color: {{ $band['color'] }};"></span>
                                        <span class="text-truncate">{{ $band['label'] }}</span>
                                    </span>
                                    <span class="text-secondary flex-shrink-0">{{ $band['count'] }} ({{ $band['pct'] }}%)</span>
                                </div>
                                <div class="mini-track">
                                    <div class="mini-fill" style="width: {{ $band['pct'] }}%; background-color: {{ $band['color'] }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No Student Assistants match the current filter scope.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-7 col-xl-8">
        <div class="sa-panel">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="sa-panel-title">Monthly Service Hours Trend</h6>
                    <p class="sa-panel-sub">Total rendered service hours encoded from physical DTRs per month</p>
                </div>
                <span class="badge bg-light text-dark border px-3 py-2">
                    {{ number_format($kpis['total_hours'], 1) }} hrs total
                </span>
            </div>

            @if(!empty($monthlyTrend['labels']))
                <div class="position-relative flex-grow-1" style="min-height: 215px;">
                    <canvas id="monthlyHoursChart"></canvas>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No DTR service logs recorded for the selected scope.</div>
            @endif
        </div>
    </div>
</div>

{{-- 4. Row 2: Hours by Office / Department (Chart.js Horizontal Bar) + Top SA Capacity Ranking --}}
<div class="row g-3">
    <div class="col-lg-7">
        <div class="sa-panel">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="sa-panel-title">Service Hours by Office / Department</h6>
                    <p class="sa-panel-sub">Cumulative rendered hours distributed across NU Laguna offices</p>
                </div>
                <span class="small text-secondary">{{ count($officeBreakdown) }} {{ \Illuminate\Support\Str::plural('office', count($officeBreakdown)) }}</span>
            </div>

            @if(!empty($officeBreakdown))
                <div class="position-relative flex-grow-1" style="min-height: 250px;">
                    <canvas id="officeHoursChart"></canvas>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No office deployment data available for the current filter.</div>
            @endif

            <div class="sa-footer-pill mt-3">
                <span>Hours reflect staff-verified physical DTR submissions</span>
                <strong class="text-dark">{{ number_format($kpis['avg_hours_per_sa'], 1) }}h avg / SA</strong>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="sa-panel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="sa-panel-title">Workload Capacity Leaderboard</h6>
                <span class="small text-secondary">Top {{ count($saRankings) }} SAs</span>
            </div>

            @forelse(array_slice($saRankings, 0, 6) as $idx => $row)
                <div class="rank-row">
                    <span class="rank-badge {{ $idx === 0 ? 'is-top' : '' }}">{{ $idx + 1 }}</span>
                    <div class="rank-info">
                        <a href="{{ route('student-assistants.show', $row['id']) }}" class="rank-name">{{ $row['name'] }}</a>
                        <div class="rank-meta">{{ $row['office'] }}</div>
                    </div>
                    <div class="rank-bar-track">
                        <div class="rank-bar-fill" style="width: {{ $row['utilization_pct'] }}%; background-color: {{ $row['utilization_pct'] >= 100 ? '#1b2453' : ($row['utilization_pct'] >= 75 ? '#10b981' : '#2563eb') }};"></div>
                    </div>
                    <div class="rank-metric">
                        <strong class="text-dark">{{ number_format($row['rendered_hours'], 1) }}h</strong>
                        <span class="text-secondary">({{ $row['utilization_pct'] }}%)</span>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-5 my-auto small">No Student Assistants found for the selected scope.</div>
            @endforelse

            <div class="sa-footer-pill mt-3">
                <span>{{ $kpis['low_utilization_count'] }} {{ \Illuminate\Support\Str::plural('SA', $kpis['low_utilization_count']) }} below 40% quota for staff follow-up</span>
                <a href="{{ route('student-assistants.index') }}" class="fw-semibold text-decoration-none" style="color: var(--nu-royal);">
                    View Roster &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Quota Utilization Distribution Donut
        const bands = @json($utilizationBands);
        const donutCanvas = document.getElementById('utilizationDonutChart');
        if (donutCanvas && bands.some(b => b.count > 0)) {
            new Chart(donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: bands.map(b => b.label),
                    datasets: [{
                        data: bands.map(b => b.count),
                        backgroundColor: bands.map(b => b.color),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ` ${ctx.label}: ${ctx.raw} SAs`
                            }
                        }
                    }
                }
            });
        }

        // 2. Monthly Service Hours Trend Bar Chart
        const monthlyTrend = @json($monthlyTrend);
        const monthlyCanvas = document.getElementById('monthlyHoursChart');
        if (monthlyCanvas && monthlyTrend.labels && monthlyTrend.labels.length > 0) {
            const values = monthlyTrend.values.map(Number);
            const maxVal = Math.max(...values);
            const peakIdx = values.lastIndexOf(maxVal);

            const valueLabelsPlugin = {
                id: 'saMonthlyLabels',
                afterDatasetsDraw(chart) {
                    const { ctx } = chart;
                    const meta = chart.getDatasetMeta(0);
                    ctx.save();
                    ctx.font = '600 11px Inter, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    meta.data.forEach((bar, index) => {
                        const val = values[index];
                        ctx.fillStyle = index === peakIdx ? '#1b2453' : '#475569';
                        ctx.fillText(val.toFixed(1) + 'h', bar.x, bar.y - 5);
                    });
                    ctx.restore();
                }
            };

            new Chart(monthlyCanvas, {
                type: 'bar',
                data: {
                    labels: monthlyTrend.labels,
                    datasets: [{
                        label: 'Service Hours',
                        data: values,
                        backgroundColor: values.map((_, idx) => idx === peakIdx ? '#1b2453' : '#93c5fd'),
                        borderRadius: { topLeft: 6, topRight: 6 },
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 22 } },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ` ${Number(ctx.raw).toFixed(1)} hours rendered`
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#64748b', font: { size: 11, weight: '500' } }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 11 },
                                callback: v => v + 'h'
                            },
                            grid: { color: '#f1f5f9' }
                        }
                    }
                },
                plugins: [valueLabelsPlugin]
            });
        }

        // 3. Hours by Office / Department Horizontal Bar Chart
        const officeData = @json($officeBreakdown);
        const officeCanvas = document.getElementById('officeHoursChart');
        if (officeCanvas && officeData.length > 0) {
            new Chart(officeCanvas, {
                type: 'bar',
                data: {
                    labels: officeData.map(o => o.office.length > 30 ? o.office.slice(0, 29) + '…' : o.office),
                    datasets: [{
                        label: 'Total Hours',
                        data: officeData.map(o => Number(o.total_hours)),
                        backgroundColor: officeData.map(o => o.color),
                        borderRadius: 6,
                        maxBarThickness: 24
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: items => officeData[items[0].dataIndex]?.office || '',
                                label: ctx => {
                                    const row = officeData[ctx.dataIndex];
                                    return ` ${Number(ctx.raw).toFixed(1)}h across ${row.sa_count} SA(s) (${row.avg_utilization_pct}% avg util.)`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            border: { display: false },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 11 },
                                callback: v => v + 'h'
                            },
                            grid: { color: '#f1f5f9' }
                        },
                        y: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: '#334155', font: { size: 11, weight: '500' } }
                        }
                    }
                }
            });
        }
    })();
</script>
@endpush
