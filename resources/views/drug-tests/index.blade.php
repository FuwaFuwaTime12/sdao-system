@extends('layouts.app')

@section('page_title', 'Drug Testing Management')
@section('page_subtitle', 'Schedule student drug tests, record official results, and track mandatory interventions')

@section('page_actions')
    <a href="{{ route('drug-tests.report.pdf', request()->only('search', 'status', 'result')) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="drug-tests-pdf-report">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
    <a href="{{ route('drug-tests.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus"></i> Schedule / Record Test
    </a>
@endsection

@section('content')
<div class="sdao-privacy-bar d-flex align-items-start gap-2 mb-3" role="note">
    <i class="fas fa-shield-alt mt-1 text-primary"></i>
    <div>
        <strong class="text-dark">RA 10173 Data Privacy Act Compliance:</strong> Drug testing schedules and results are strictly confidential sensitive personal information restricted to authorized NU Laguna SDAO personnel. Detailed substance findings are withheld from summary tables and general reports.
    </div>
</div>

<form action="{{ route('drug-tests.index') }}" method="GET" class="sdao-filter-bar">
    <input type="text" name="search" class="form-control sdao-filter-search" placeholder="Search student name or NU ID..." value="{{ request('search') }}">
    <select name="status" class="form-select sdao-filter-select">
        <option value="">All Statuses</option>
        <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
    </select>
    <select name="result" class="form-select sdao-filter-select">
        <option value="">All Results</option>
        <option value="negative" {{ request('result') === 'negative' ? 'selected' : '' }}>Negative</option>
        <option value="positive" {{ request('result') === 'positive' ? 'selected' : '' }}>Positive</option>
    </select>
    <button type="submit" class="btn btn-primary" style="height: 38px;">
        <i class="fas fa-search"></i> Filter
    </button>
    @if(request()->hasAny(['search', 'status', 'result']) && (request('search') || request('status') || request('result')))
        <a href="{{ route('drug-tests.index') }}" class="btn btn-outline-secondary" style="height: 38px;">Reset</a>
    @endif
    <div class="ms-auto text-muted small fw-medium">
        {{ $tests->total() }} confidential {{ \Illuminate\Support\Str::plural('record', $tests->total()) }}
    </div>
</form>

<div data-live-results>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sdao-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Status</th>
                        <th>Schedule / Test Date</th>
                        <th>Result</th>
                        <th>Recorded By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tests as $test)
                    @php
                        $isScheduled = $test->status === 'scheduled';
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $test->student->name }}</div>
                            <span class="sdao-id-pill mt-1">{{ $test->student->student_number }}</span>
                        </td>
                        <td>
                            @if($isScheduled)
                                <span class="badge-soft-blue"><i class="fas fa-calendar-alt me-1"></i> Scheduled</span>
                            @else
                                <span class="badge-soft-slate"><i class="fas fa-check-circle me-1"></i> Completed</span>
                            @endif
                        </td>
                        <td>
                            @if($isScheduled)
                                <div class="fw-semibold text-dark">
                                    {{ $test->scheduled_date ? $test->scheduled_date->format('M d, Y') : 'TBD' }}
                                </div>
                                <div class="small text-muted">Scheduled Date</div>
                            @else
                                <div class="fw-medium text-dark">
                                    {{ $test->test_date ? $test->test_date->format('M d, Y') : 'N/A' }}
                                </div>
                                @if($test->scheduled_date)
                                    <div class="small text-muted">Sched: {{ $test->scheduled_date->format('M d, Y') }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if($isScheduled || !$test->result)
                                <span class="badge-soft-amber"><i class="fas fa-clock me-1"></i> Pending</span>
                            @elseif($test->result === 'negative')
                                <span class="badge-soft-green"><i class="fas fa-minus-circle me-1"></i> Negative</span>
                            @else
                                <span class="badge-soft-rose"><i class="fas fa-plus-circle me-1"></i> Positive</span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $test->recordedBy->name ?? 'System' }}</td>
                        <td class="text-end">
                            <a href="{{ route('drug-tests.show', $test->id) }}" class="btn btn-sm {{ $isScheduled ? 'btn-primary' : 'btn-outline-primary' }}">
                                {{ $isScheduled ? 'Record Result' : 'Details' }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-vial fa-lg mb-2 d-block opacity-50"></i>
                            No drug test records match the current filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $tests->links() }}
    </div>
</div>
@endsection
