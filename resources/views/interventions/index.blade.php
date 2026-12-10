@extends('layouts.app')

@section('page_title', 'Intervention Programs')
@section('page_subtitle', 'Monitor 6-month mandatory counseling and intervention activities for flagged students')

@section('page_actions')
    <a href="{{ route('interventions.report.pdf', request()->only('search', 'status')) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="interventions-pdf-report">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
@endsection

@section('content')
<div class="sdao-privacy-bar d-flex align-items-start gap-2 mb-3" role="note">
    <i class="fas fa-shield-alt mt-1 text-primary"></i>
    <div>
        <strong class="text-dark">RA 10173 Data Privacy Act Compliance:</strong> Mandatory intervention records and counseling logs are strictly confidential sensitive personal information restricted to authorized NU Laguna SDAO personnel.
    </div>
</div>

<form action="{{ route('interventions.index') }}" method="GET" class="sdao-filter-bar">
    <input type="text" name="search" class="form-control sdao-filter-search" placeholder="Search student name or NU ID..." value="{{ request('search') }}">
    <select name="status" class="form-select sdao-filter-select" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <option value="ongoing" {{ request('status') === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
        <option value="dropped" {{ request('status') === 'dropped' ? 'selected' : '' }}>Dropped</option>
    </select>
    <button type="submit" class="btn btn-primary" style="height: 38px;">
        <i class="fas fa-search"></i> Filter
    </button>
    @if(request()->hasAny(['search', 'status']) && (request('search') || request('status')))
        <a href="{{ route('interventions.index') }}" class="btn btn-outline-secondary" style="height: 38px;">Reset</a>
    @endif
    <div class="ms-auto text-muted small fw-medium">
        {{ $interventions->total() }} confidential {{ \Illuminate\Support\Str::plural('program', $interventions->total()) }}
    </div>
</form>

<div data-live-results>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sdao-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Related Test Date</th>
                        <th>Start Date</th>
                        <th>Expected End</th>
                        <th class="text-center">Elapsed</th>
                        <th class="text-center">Remaining</th>
                        <th class="text-center">Activities</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($interventions as $intervention)
                    @php
                        $start = \Carbon\Carbon::parse($intervention->intervention_start_date);
                        $end = \Carbon\Carbon::parse($intervention->intervention_end_date);
                        $now = now();

                        $elapsedDays = $start->diffInDays($now < $end ? $now : $end);
                        if($start > $now) $elapsedDays = 0;

                        $remainingDays = $now < $end ? $now->diffInDays($end) : 0;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $intervention->student->name }}</div>
                            <span class="sdao-id-pill mt-1">{{ $intervention->student->student_number }}</span>
                        </td>
                        <td class="text-muted">{{ $intervention->drugTest && $intervention->drugTest->test_date ? \Carbon\Carbon::parse($intervention->drugTest->test_date)->format('M d, Y') : 'N/A' }}</td>
                        <td class="fw-medium text-dark">{{ $start->format('M d, Y') }}</td>
                        <td class="fw-medium text-dark">{{ $end->format('M d, Y') }}</td>
                        <td class="text-center fw-semibold text-dark">{{ $elapsedDays }}d</td>
                        <td class="text-center fw-semibold text-danger">{{ $remainingDays }}d</td>
                        <td class="text-center">
                            <span class="badge-soft-slate">{{ $intervention->activities_count ?? 0 }}</span>
                        </td>
                        <td>
                            @if($intervention->status === 'ongoing')
                                <span class="badge-soft-amber">Ongoing</span>
                            @elseif($intervention->status === 'completed')
                                <span class="badge-soft-green">Completed</span>
                            @else
                                <span class="badge-soft-slate">Dropped</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('interventions.show', $intervention->id) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fas fa-hands-helping fa-lg mb-2 d-block opacity-50"></i>
                            No interventions match the current filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $interventions->links() }}
    </div>
</div>
@endsection
