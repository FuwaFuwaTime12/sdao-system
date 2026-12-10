@extends('layouts.app')

@section('page_title', 'UAEB Descriptive Analytics')
@section('page_subtitle', 'Monitoring academic standing & SDAO / COL activity participation • NU Laguna')

@section('page_actions')
    <a href="{{ route('uaeb.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Scholars
    </a>
    <a href="{{ route('uaeb.analytics.export', request()->only('academic_year', 'category')) }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-file-csv me-1"></i> Export CSV
    </a>
    <a href="{{ route('uaeb.analytics.report.pdf', request()->only('academic_year', 'category')) }}" class="btn btn-sm btn-primary">
        <i class="fas fa-file-pdf me-1"></i> Export PDF Report
    </a>
@endsection

@push('styles')
<style>
    .min-w-0 { min-width: 0 !important; }

    .uaeb-kpi-card {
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
    .uaeb-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }
    .uaeb-kpi-label {
        font-size: 0.67rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 2px;
    }
    .uaeb-kpi-val {
        font-size: 1.32rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.1;
    }
    .uaeb-kpi-unit {
        font-size: 0.8rem;
        font-weight: 500;
        color: #64748b;
    }
    .uaeb-kpi-sub {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 2px;
    }

    .bg-soft-blue { background-color: #eff6ff; color: #2563eb; }
    .bg-soft-slate { background-color: #f1f5f9; color: #1b2453; }
    .bg-soft-green { background-color: #ecfdf5; color: #059669; }
    .bg-soft-amber { background-color: #fffbeb; color: #d97706; }

    .uaeb-scope-bar {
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
    .uaeb-scope-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .uaeb-scope-bar .form-select {
        height: 34px;
        font-size: 0.8rem;
        font-weight: 500;
        color: #1e293b;
        background-color: #f8fafc;
        border-color: #e2e8f0;
        border-radius: 8px;
        padding-right: 28px;
        width: auto;
        min-width: 155px;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
    }
    .uaeb-scope-source {
        font-size: 0.75rem;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .uaeb-panel {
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
    .uaeb-panel-title {
        font-size: 0.96rem;
        font-weight: 600;
        color: #0f172a;
        margin: 0;
    }
    .uaeb-panel-sub {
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
        width: 120px;
        height: 120px;
        flex-shrink: 0;
    }
    @media (min-width: 1360px) {
        .donut-wrap {
            width: 136px;
            height: 136px;
        }
        .cat-body-layout {
            gap: 20px;
        }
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
        font-size: 1.45rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.15;
    }

    .cat-legend-item + .cat-legend-item {
        margin-top: 8px;
    }
    .cat-legend-btn {
        width: 100%;
        border: 1px solid transparent;
        background: transparent;
        border-radius: 9px;
        padding: 6px 8px;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        display: block;
    }
    .cat-legend-btn:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
    }
    .cat-legend-btn.is-active {
        background-color: #eff6ff;
        border-color: #93c5fd;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }
    .cat-scholars-scroll {
        max-height: 245px;
        overflow-y: auto;
        border: 1px solid #f1f5f9;
        border-radius: 10px;
    }
    .cat-scholars-table {
        margin-bottom: 0;
        font-size: 0.79rem;
    }
    .cat-scholars-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f8fafc;
        color: #64748b;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.35px;
        padding: 8px 10px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .cat-scholars-table tbody td {
        padding: 8px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .cat-scholars-table tbody tr:last-child td {
        border-bottom: none;
    }
    .cat-scholars-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .cat-reset-pill {
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        color: #334155;
        border-radius: 999px;
        padding: 2px 10px;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .cat-reset-pill:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .cat-count-pill {
        background-color: #f1f5f9;
        color: #1b2453;
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .standing-pill-deans { background-color: #eef2ff; color: #1b2453; }
    .standing-pill-good { background-color: #ecfdf5; color: #059669; }
    .standing-pill-warning { background-color: #fffbeb; color: #d97706; }
    .standing-pill-probation { background-color: #fff1f2; color: #be123c; }
    .standing-pill-none { background-color: #f1f5f9; color: #64748b; }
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
        margin-top: 5px;
    }
    .mini-fill {
        height: 100%;
        border-radius: 999px;
    }

    .ay-pill {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 4px 11px;
        font-size: 0.74rem;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .hours-badge {
        background-color: #ecfdf5;
        color: #059669;
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 0.72rem;
        font-weight: 600;
    }

    .uaeb-segmented {
        display: inline-flex;
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 2px;
    }
    .uaeb-seg-btn {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .uaeb-seg-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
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
        width: 185px;
        min-width: 150px;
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
        min-width: 70px;
    }
    .rank-bar-fill {
        height: 100%;
        background-color: #10b981;
        border-radius: 999px;
    }
    .rank-metric {
        width: 105px;
        text-align: right;
        font-size: 0.78rem;
        flex-shrink: 0;
        white-space: nowrap;
    }

    .uaeb-footer-pill {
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

    .standing-stacked-bar {
        display: flex;
        height: 10px;
        gap: 4px;
        width: 100%;
        margin: 12px 0 14px;
    }
    .standing-stacked-seg {
        height: 100%;
        border-radius: 999px;
        min-width: 6px;
    }
    .standing-pct-pill {
        font-size: 0.71rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        min-width: 40px;
        text-align: center;
        display: inline-block;
    }
</style>
@endpush

@section('content')
@php
    $kpis = $analytics['kpis'];
    $filters = $analytics['filters'];
    $categories = $analytics['category_breakdown'];
    $categoryScholars = $analytics['category_scholars'] ?? [];
    $scholarRankings = $analytics['scholar_rankings'];
    $activityBreakdown = $analytics['activity_breakdown'];
    $standings = $analytics['standings'];
    $totalStandingRecords = max(0, (int) $kpis['total_academic_records']);
@endphp

{{-- 1. KPI Strip (4 equal cards on lg+ viewports) --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3">
        <div class="uaeb-kpi-card">
            <div class="uaeb-kpi-icon bg-soft-blue">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="min-w-0">
                <div class="uaeb-kpi-label">UAEB Scholars Cohort</div>
                <div class="uaeb-kpi-val">
                    {{ $kpis['active_scholars'] }} <span class="uaeb-kpi-unit">active</span>
                </div>
                <div class="uaeb-kpi-sub">{{ $kpis['category_count'] }} scholarship {{ \Illuminate\Support\Str::plural('track', $kpis['category_count']) }} tracked</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="uaeb-kpi-card">
            <div class="uaeb-kpi-icon bg-soft-slate">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="min-w-0">
                <div class="uaeb-kpi-label">Cohort Avg GPA (NUIS)</div>
                <div class="uaeb-kpi-val">
                    {{ number_format($kpis['cohort_avg_gpa'], 2) }} <span class="uaeb-kpi-unit">/ 4.00</span>
                </div>
                <div class="uaeb-kpi-sub">{{ $kpis['total_academic_records'] }} imported semester {{ \Illuminate\Support\Str::plural('record', $kpis['total_academic_records']) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="uaeb-kpi-card">
            <div class="uaeb-kpi-icon bg-soft-green">
                <i class="far fa-clock"></i>
            </div>
            <div class="min-w-0">
                <div class="uaeb-kpi-label">SDAO &amp; COL Hours</div>
                <div class="uaeb-kpi-val">{{ number_format($kpis['total_participation_hours'], 1) }}h</div>
                <div class="uaeb-kpi-sub">{{ $kpis['total_participation_logs'] }} activity {{ \Illuminate\Support\Str::plural('participation', $kpis['total_participation_logs']) }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="uaeb-kpi-card">
            <div class="uaeb-kpi-icon bg-soft-amber">
                <i class="far fa-star"></i>
            </div>
            <div class="min-w-0">
                <div class="uaeb-kpi-label">Good &amp; Dean's List</div>
                <div class="uaeb-kpi-val">
                    {{ $kpis['good_or_deans_pct'] }}% <span class="uaeb-kpi-unit">({{ $kpis['good_or_deans_count'] }} / {{ $kpis['good_or_deans_total'] }})</span>
                </div>
                <div class="uaeb-kpi-sub">{{ $kpis['warning_count'] }} warning &bull; {{ $kpis['probation_count'] }} probation</div>
            </div>
        </div>
    </div>
</div>

{{-- 2. Scope Toolbar (Academic Year & Category + Data Source Provenance) --}}
<form method="GET" action="{{ route('uaeb.analytics') }}" class="uaeb-scope-bar mb-3">
    <div class="uaeb-scope-controls">
        <span class="small fw-semibold text-secondary me-1">Filter Scope:</span>

        <select name="academic_year" class="form-select form-select-sm" aria-label="Filter by Academic Year" onchange="this.form.submit()">
            <option value="all" {{ empty($filters['academic_year']) ? 'selected' : '' }}>All Academic Years</option>
            @foreach($filters['available_years'] as $year)
                <option value="{{ $year }}" {{ $filters['academic_year'] === $year ? 'selected' : '' }}>A.Y. {{ $year }}</option>
            @endforeach
        </select>

        <select name="category" class="form-select form-select-sm" aria-label="Filter by Scholarship Category" onchange="this.form.submit()">
            <option value="all" {{ empty($filters['category']) ? 'selected' : '' }}>All Categories</option>
            @foreach($filters['available_categories'] as $cat)
                <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ $cat === 'Deans List Scholar' ? "Dean's List Scholar" : $cat }}</option>
            @endforeach
        </select>

        @if($filters['academic_year'] || $filters['category'])
            <a href="{{ route('uaeb.analytics') }}" class="btn btn-sm btn-link text-decoration-none text-secondary px-2">Reset</a>
        @endif
    </div>

    <div class="uaeb-scope-source">
        <i class="fas fa-database"></i>
        <span>Source: NUIS Academic Records &amp; SDAO / COL Participation Logs</span>
    </div>
</form>

{{-- 3. Row 1: Scholars by Category (Interactive Donut) + Category Scholars Detail List --}}
<div class="row g-3 mb-3">
    <div class="col-lg-5 col-xl-4">
        <div class="uaeb-panel">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <div>
                    <h6 class="uaeb-panel-title">Scholars by Category</h6>
                    <p class="uaeb-panel-sub">Click a slice or category to view scholars</p>
                </div>
                <span class="small text-secondary flex-shrink-0">{{ $kpis['total_scholars'] }} total</span>
            </div>

            @if(count($categories) > 0)
                <div class="cat-body-layout">
                    <div class="donut-wrap">
                        <canvas id="categoryChart"></canvas>
                        <div class="donut-center-label">
                            <span class="donut-center-kicker">Cohort</span>
                            <span class="donut-center-val">{{ $kpis['total_scholars'] }}</span>
                        </div>
                    </div>

                    <div class="cat-legend-list">
                        @foreach($categories as $cat)
                            <div class="cat-legend-item">
                                <button type="button"
                                        class="cat-legend-btn js-category-filter"
                                        data-category-key="{{ $cat['key'] }}"
                                        data-category-label="{{ $cat['label'] }}"
                                        aria-pressed="false">
                                    <div class="d-flex justify-content-between align-items-center gap-2" style="font-size: 0.75rem;">
                                        <span class="d-inline-flex align-items-center gap-1 fw-semibold text-dark min-w-0">
                                            <span class="cat-dot" style="background-color: {{ $cat['color'] }};"></span>
                                            <span class="text-truncate">{{ $cat['label'] }}</span>
                                        </span>
                                        <span class="text-secondary flex-shrink-0">{{ $cat['count'] }} ({{ $cat['pct'] }}%)</span>
                                    </div>
                                    <div class="mini-track">
                                        <div class="mini-fill" style="width: {{ $cat['pct'] }}%; background-color: {{ $cat['color'] }};"></div>
                                    </div>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No UAEB scholars match the current scope.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-7 col-xl-8">
        <div class="uaeb-panel">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h6 class="uaeb-panel-title" id="categoryScholarsTitle">Category Scholars</h6>
                    <span class="cat-count-pill" id="categoryScholarsCount">
                        {{ count($categoryScholars) }} {{ \Illuminate\Support\Str::plural('scholar', count($categoryScholars)) }}
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="categoryScholarsReset" class="cat-reset-pill d-none">
                        <i class="fas fa-times me-1"></i>Show All
                    </button>
                    <span class="small text-muted d-none d-sm-inline" id="categoryScholarsHint">Showing all categories in scope</span>
                </div>
            </div>

            @if(count($categoryScholars) > 0)
                <div class="cat-scholars-scroll flex-grow-1">
                    <table class="table cat-scholars-table">
                        <thead>
                            <tr>
                                <th>Scholar</th>
                                <th>Program &amp; Year</th>
                                <th>Latest GPA &amp; Standing</th>
                                <th class="text-end">SDAO / COL</th>
                                <th class="text-end">Profile</th>
                            </tr>
                        </thead>
                        <tbody id="categoryScholarsBody">
                            @foreach($categoryScholars as $scholarRow)
                                @php
                                    $standingClass = match($scholarRow['latest_standing']) {
                                        "Dean's List" => 'standing-pill-deans',
                                        'Good Standing' => 'standing-pill-good',
                                        'Academic Warning' => 'standing-pill-warning',
                                        'Probation' => 'standing-pill-probation',
                                        default => 'standing-pill-none',
                                    };
                                @endphp
                                <tr data-category-key="{{ $scholarRow['category_key'] }}">
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 190px;">{{ $scholarRow['name'] }}</div>
                                        <div class="d-flex align-items-center gap-1 text-muted flex-nowrap" style="font-size: 0.71rem;">
                                            <span class="font-monospace flex-shrink-0" style="white-space: nowrap;">{{ $scholarRow['student_number'] }}</span>
                                            <span class="flex-shrink-0">&bull;</span>
                                            <span class="d-inline-flex align-items-center gap-1 min-w-0">
                                                <span class="cat-dot flex-shrink-0" style="width: 6px; height: 6px; background-color: {{ $scholarRow['category_color'] }};"></span>
                                                <span class="text-truncate" style="max-width: 115px;">{{ $scholarRow['category_label'] }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark">{{ $scholarRow['program'] }}</div>
                                        <div class="text-muted" style="font-size: 0.71rem;">
                                            {{ $scholarRow['year_level'] ? 'Year ' . $scholarRow['year_level'] : '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            @if($scholarRow['latest_gpa'] !== null)
                                                <strong class="text-dark">{{ $scholarRow['latest_gpa'] }}</strong>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                            <span class="standing-pct-pill {{ $standingClass }}" style="font-size: 0.67rem; padding: 1px 7px;">
                                                {{ $scholarRow['latest_standing'] }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <strong class="text-dark">{{ number_format($scholarRow['total_hours'], 1) }}h</strong>
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            {{ $scholarRow['event_count'] }} {{ \Illuminate\Support\Str::plural('event', $scholarRow['event_count']) }}
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ $scholarRow['profile_url'] }}" class="fw-semibold text-decoration-none" style="color: var(--nu-royal); font-size: 0.76rem;">
                                            Profile &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div id="categoryScholarsEmpty" class="text-center text-muted py-4 small d-none">
                        No scholars found in this category.
                    </div>
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No UAEB scholars found for the selected scope.</div>
            @endif
        </div>
    </div>
</div>

{{-- 4. Row 2: SDAO & COL Activity Participation + Academic Standing Distribution --}}
<div class="row g-3">
    <div class="col-lg-7">
        <div class="uaeb-panel">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="uaeb-panel-title">SDAO &amp; COL Activity Participation</h6>
                    <span class="hours-badge">{{ number_format($kpis['total_participation_hours'], 1) }} hrs total</span>
                </div>

                <div class="uaeb-segmented" role="tablist" aria-label="Participation view toggle">
                    <button type="button" class="uaeb-seg-btn active" id="toggleByScholar" onclick="switchParticipationView('scholar')">By Scholar</button>
                    <button type="button" class="uaeb-seg-btn" id="toggleByActivity" onclick="switchParticipationView('activity')">By Activity</button>
                </div>
            </div>

            {{-- View A: Top Scholars --}}
            <div id="participationByScholar">
                @forelse(array_slice($scholarRankings, 0, 5) as $idx => $row)
                    <div class="rank-row">
                        <span class="rank-badge {{ $idx === 0 ? 'is-top' : '' }}">{{ $idx + 1 }}</span>
                        <div class="rank-info">
                            @if(!empty($row['scholar_id']))
                                <a href="{{ route('uaeb.show', $row['scholar_id']) }}" class="rank-name">{{ $row['name'] }}</a>
                            @else
                                <span class="rank-name">{{ $row['name'] }}</span>
                            @endif
                            <div class="rank-meta">{{ $row['student_number'] }} &bull; {{ $row['category_label'] }}</div>
                        </div>
                        <div class="rank-bar-track">
                            <div class="rank-bar-fill" style="width: {{ $row['pct_of_top'] }}%;"></div>
                        </div>
                        <div class="rank-metric">
                            <strong class="text-dark">{{ number_format($row['total_hours'], 1) }}h</strong>
                            <span class="text-secondary">({{ $row['event_count'] }} {{ \Illuminate\Support\Str::plural('event', $row['event_count']) }})</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">No participation logs recorded for the current filter.</div>
                @endforelse
            </div>

            {{-- View B: By SDAO / COL Activity --}}
            <div id="participationByActivity" class="d-none">
                @forelse(array_slice($activityBreakdown, 0, 5) as $idx => $act)
                    <div class="rank-row">
                        <span class="rank-badge {{ $idx === 0 ? 'is-top' : '' }}">{{ $idx + 1 }}</span>
                        <div class="rank-info">
                            <span class="rank-name">{{ $act['activity_name'] }}</span>
                            <div class="rank-meta">{{ $act['scholar_count'] }} {{ \Illuminate\Support\Str::plural('scholar', $act['scholar_count']) }} &bull; {{ $act['event_count'] }} logs</div>
                        </div>
                        <div class="rank-bar-track">
                            <div class="rank-bar-fill" style="width: {{ $act['pct_of_top'] }}%;"></div>
                        </div>
                        <div class="rank-metric">
                            <strong class="text-dark">{{ number_format($act['total_hours'], 1) }}h</strong>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">No SDAO / COL activities recorded yet.</div>
                @endforelse
            </div>

            <div class="uaeb-footer-pill mt-3">
                <span class="text-truncate">Top SDAO / COL Events: {{ $analytics['top_events_summary'] }}</span>
                <strong class="text-dark flex-shrink-0">{{ number_format($kpis['avg_hours_per_scholar'], 1) }}h avg/scholar</strong>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="uaeb-panel">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="uaeb-panel-title">Academic Standing Distribution</h6>
                <span class="small text-secondary">{{ $totalStandingRecords }} {{ \Illuminate\Support\Str::plural('record', $totalStandingRecords) }}</span>
            </div>

            @if($totalStandingRecords > 0)
                <div class="standing-stacked-bar" aria-label="Academic standing proportions">
                    @foreach($standings as $row)
                        @if($row['count'] > 0)
                            <div class="standing-stacked-seg"
                                 style="width: {{ max(3, $row['pct']) }}%; background-color: {{ $row['color'] }};"
                                 title="{{ $row['label'] }}: {{ $row['count'] }} ({{ $row['pct'] }}%)"></div>
                        @endif
                    @endforeach
                </div>

                <div class="d-flex flex-column gap-3">
                    @foreach($standings as $row)
                        <div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="d-inline-flex align-items-center gap-2 small fw-semibold text-dark">
                                    <span class="cat-dot" style="background-color: {{ $row['color'] }};"></span>
                                    {{ $row['label'] }}
                                </span>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="small fw-semibold text-dark">{{ $row['count'] }} {{ \Illuminate\Support\Str::plural('record', $row['count']) }}</span>
                                    <span class="standing-pct-pill" style="background-color: {{ $row['soft_bg'] }}; color: {{ $row['text_color'] }};">
                                        {{ $row['pct'] }}%
                                    </span>
                                </span>
                            </div>
                            <div class="mini-track">
                                <div class="mini-fill" style="width: {{ $row['pct'] }}%; background-color: {{ $row['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center text-muted py-5 my-auto small">No academic standing records available.</div>
            @endif

            <div class="uaeb-footer-pill mt-3">
                <span>{{ $kpis['monitoring_count'] }} {{ \Illuminate\Support\Str::plural('record', $kpis['monitoring_count']) }} in Warning / Probation for staff monitoring</span>
                <a href="{{ route('uaeb.index') }}" class="fw-semibold text-decoration-none" style="color: var(--nu-royal);">
                    View Profiles &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function switchParticipationView(mode) {
        const scholarPane = document.getElementById('participationByScholar');
        const activityPane = document.getElementById('participationByActivity');
        const scholarBtn = document.getElementById('toggleByScholar');
        const activityBtn = document.getElementById('toggleByActivity');

        if (!scholarPane || !activityPane) return;

        if (mode === 'activity') {
            scholarPane.classList.add('d-none');
            activityPane.classList.remove('d-none');
            scholarBtn.classList.remove('active');
            activityBtn.classList.add('active');
        } else {
            activityPane.classList.add('d-none');
            scholarPane.classList.remove('d-none');
            activityBtn.classList.remove('active');
            scholarBtn.classList.add('active');
        }
    }

    (function () {
        const categories = @json($categories);
        const catCanvas = document.getElementById('categoryChart');
        const legendButtons = Array.from(document.querySelectorAll('.js-category-filter'));
        const scholarRows = Array.from(document.querySelectorAll('#categoryScholarsBody tr'));
        const titleEl = document.getElementById('categoryScholarsTitle');
        const countEl = document.getElementById('categoryScholarsCount');
        const resetBtn = document.getElementById('categoryScholarsReset');
        const hintEl = document.getElementById('categoryScholarsHint');
        const emptyEl = document.getElementById('categoryScholarsEmpty');

        let activeCategoryKey = null;

        function applyCategoryFilter(categoryKey) {
            activeCategoryKey = (activeCategoryKey === categoryKey) ? null : categoryKey;

            let visibleCount = 0;
            scholarRows.forEach(row => {
                const matches = !activeCategoryKey || row.dataset.categoryKey === activeCategoryKey;
                row.classList.toggle('d-none', !matches);
                if (matches) visibleCount++;
            });

            legendButtons.forEach(btn => {
                const isActive = activeCategoryKey !== null && btn.dataset.categoryKey === activeCategoryKey;
                btn.classList.toggle('is-active', isActive);
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

            const activeMeta = categories.find(c => c.key === activeCategoryKey);
            if (titleEl) {
                titleEl.textContent = activeMeta ? activeMeta.label : 'Category Scholars';
            }
            if (countEl) {
                countEl.textContent = `${visibleCount} ${visibleCount === 1 ? 'scholar' : 'scholars'}`;
            }
            if (resetBtn) {
                resetBtn.classList.toggle('d-none', !activeCategoryKey);
            }
            if (hintEl) {
                hintEl.textContent = activeMeta
                    ? `Filtered by ${activeMeta.label}`
                    : 'Showing all categories in scope';
            }
            if (emptyEl) {
                emptyEl.classList.toggle('d-none', visibleCount > 0);
            }
        }

        legendButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                applyCategoryFilter(btn.dataset.categoryKey);
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                activeCategoryKey = null;
                applyCategoryFilter(null);
            });
        }

        if (catCanvas && categories.length > 0) {
            new Chart(catCanvas, {
                type: 'doughnut',
                data: {
                    labels: categories.map(c => c.label),
                    datasets: [{
                        data: categories.map(c => c.count),
                        backgroundColor: categories.map(c => c.color),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '66%',
                    onHover: (event, elements) => {
                        if (event && event.native && event.native.target) {
                            event.native.target.style.cursor = elements.length > 0 ? 'pointer' : 'default';
                        }
                    },
                    onClick: (_event, elements) => {
                        if (elements.length > 0) {
                            const idx = elements[0].index;
                            if (categories[idx]) {
                                applyCategoryFilter(categories[idx].key);
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => ` ${ctx.label}: ${ctx.raw} scholars (click to filter)`
                            }
                        }
                    }
                }
            });
        }
    })();
</script>
@endpush
