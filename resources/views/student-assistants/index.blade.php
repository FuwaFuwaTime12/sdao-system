@extends('layouts.app')

@section('page_title', 'Student Assistant Management')
@section('page_subtitle', 'Staff-encoded physical DTR service hours, office assignments & workload capacity • NU Laguna')

@section('page_actions')
    <a href="{{ route('student-assistants.report.pdf', request()->only('search', 'office', 'status')) }}"
       data-live-sync-href="sa-pdf-report"
       class="btn btn-sm btn-outline-primary">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
    <a href="{{ route('student-assistants.analytics') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-chart-pie"></i> Analytics
    </a>
    <a href="{{ route('student-assistants.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus"></i> Register SA
    </a>
@endsection

@push('styles')
<style>
    .sa-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 13px 15px;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 12px;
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
        font-size: 1.28rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.15;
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

    .sa-progress-track {
        width: 100%;
        height: 7px;
        background-color: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }
    .sa-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.25s ease;
    }
</style>
@endpush

@section('content')
<div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 mb-3 small text-secondary">
    <i class="fas fa-clipboard-list text-primary"></i>
    <span><strong>Staff-Only DTR Tracking:</strong> Service hours are encoded by SDAO staff from physical Daily Time Records (DTR / Log Sheets).</span>
</div>

{{-- Filter Bar (Live Search Enabled) --}}
<div class="card shadow-sm border-0 mb-3">
    <div class="card-body py-3">
        <form action="{{ route('student-assistants.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text"
                           name="search"
                           class="form-control border-start-0"
                           placeholder="Search by NU ID, student name, program, or office..."
                           value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-4">
                <select name="office" class="form-select form-select-sm" aria-label="Filter by Assigned Office">
                    <option value="">All Offices / Departments</option>
                    @foreach($availableOffices as $office)
                        <option value="{{ $office }}" {{ request('office') === $office ? 'selected' : '' }}>{{ $office }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" aria-label="Filter by Status">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-1 d-flex gap-1 justify-content-end">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Apply filters">
                    <i class="fas fa-filter"></i>
                </button>
                @if(request()->filled('search') || request()->filled('office') || request()->filled('status'))
                    <a href="{{ route('student-assistants.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset filters">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div data-live-results>
    {{-- KPI Summary Strip --}}
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-lg-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-icon bg-soft-blue"><i class="fas fa-user-clock"></i></div>
                <div>
                    <div class="sa-kpi-label">Total Student Assistants</div>
                    <div class="sa-kpi-val">{{ $totalAssistants }}</div>
                    <div class="sa-kpi-sub">Matching current scope</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-icon bg-soft-green"><i class="fas fa-user-check"></i></div>
                <div>
                    <div class="sa-kpi-label">Active SAs</div>
                    <div class="sa-kpi-val">{{ $activeAssistants }}</div>
                    <div class="sa-kpi-sub">Currently deployed to offices</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-icon bg-soft-slate"><i class="far fa-clock"></i></div>
                <div>
                    <div class="sa-kpi-label">Cumulative Service Hours</div>
                    <div class="sa-kpi-val">{{ number_format($totalHoursRendered, 1) }}h</div>
                    <div class="sa-kpi-sub">Encoded from physical DTRs</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="sa-kpi-card">
                <div class="sa-kpi-icon bg-soft-amber"><i class="fas fa-gauge-high"></i></div>
                <div>
                    <div class="sa-kpi-label">Avg Quota Utilization</div>
                    <div class="sa-kpi-val">{{ $avgUtilizationPct }}%</div>
                    <div class="sa-kpi-sub">Rendered vs. term quota</div>
                </div>
            </div>
        </div>
    </div>

    {{-- SA Roster Table --}}
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student No.</th>
                        <th>Student Assistant</th>
                        <th>Assigned Office</th>
                        <th style="min-width: 210px;">Quota &amp; Workload Progress</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assistants as $assistant)
                        @php
                            $pct = $assistant->quota_progress_pct;
                            $barColor = $pct >= 100 ? '#1b2453' : ($pct >= 75 ? '#10b981' : ($pct >= 40 ? '#2563eb' : '#f5a623'));
                        @endphp
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $assistant->student->student_number }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $assistant->student->name }}</div>
                                <div class="small text-muted">{{ $assistant->student->program }} &bull; Started {{ $assistant->start_date?->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <span class="small fw-medium text-dark">{{ $assistant->assigned_office }}</span>
                                <div class="text-muted" style="font-size: 0.72rem;">Monthly target: {{ number_format($assistant->monthly_quota_hours, 1) }}h</div>
                            </td>
                            <td>
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem;">
                                    <span class="fw-semibold text-dark">{{ number_format($assistant->total_hours_rendered, 1) }}h / {{ number_format($assistant->term_quota_hours, 1) }}h</span>
                                    <span class="fw-bold" style="color: {{ $barColor }};">{{ $pct }}%</span>
                                </div>
                                <div class="sa-progress-track">
                                    <div class="sa-progress-fill" style="width: {{ $pct }}%; background-color: {{ $barColor }};"></div>
                                </div>
                            </td>
                            <td>
                                @if($assistant->status === 'active')
                                    <span class="badge bg-success">Active</span>
                                @elseif($assistant->status === 'completed')
                                    <span class="badge bg-primary">Completed</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('student-assistants.show', $assistant->id) }}" class="btn btn-sm btn-outline-primary">
                                    View &amp; Log DTR
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No Student Assistant records match the selected criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $assistants->links() }}
    </div>
</div>
@endsection
