@extends('layouts.app')

@section('page_title', 'Student Insurance Claims')
@section('page_subtitle', 'Track student accident and medical insurance claims, decisions, and PDF reports')

@section('page_actions')
    <a href="{{ route('insurance.report.pdf', request()->only('search', 'status')) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="insurance-pdf-report">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
    <a href="{{ route('insurance.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus"></i> Record Claim
    </a>
@endsection

@section('content')
<form action="{{ route('insurance.index') }}" method="GET" class="sdao-filter-bar">
    <input
        type="text"
        name="search"
        class="form-control sdao-filter-search"
        placeholder="Search by student name or NU ID..."
        value="{{ request('search') }}"
    >
    <select name="status" class="form-select sdao-filter-select">
        <option value="">All Status</option>
        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
        <option value="disapproved" {{ request('status') == 'disapproved' ? 'selected' : '' }}>Disapproved</option>
    </select>
    <button type="submit" class="btn btn-primary" aria-label="Filter claims">
        <i class="fas fa-search"></i> Search
    </button>
    @if(request()->anyFilled(['search', 'status']))
        <a href="{{ route('insurance.index') }}" class="btn btn-outline-secondary">Reset</a>
    @endif
</form>

<div data-live-results>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover sdao-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Incident Date</th>
                        <th>Description</th>
                        <th>Date Filed</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($claims as $claim)
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $claim->student->name }}</div>
                            <span class="sdao-id-pill mt-1">{{ $claim->student->student_number }}</span>
                        </td>
                        <td class="text-nowrap fw-medium text-dark">
                            {{ \Carbon\Carbon::parse($claim->incident_date)->format('M d, Y') }}
                        </td>
                        <td>
                            <span class="d-inline-block text-truncate text-muted" style="max-width: 280px;">{{ $claim->description }}</span>
                        </td>
                        <td class="text-nowrap text-muted">{{ $claim->created_at->format('M d, Y') }}</td>
                        <td>
                            @if($claim->status === 'pending')
                                <span class="badge rounded-pill badge-soft-amber">Pending</span>
                            @elseif($claim->status === 'approved')
                                <span class="badge rounded-pill badge-soft-green">Approved</span>
                            @else
                                <span class="badge rounded-pill badge-soft-rose">Disapproved</span>
                            @endif
                            @if($claim->decided_at)
                                <div class="small text-muted mt-1 text-nowrap">
                                    <i class="fas fa-stopwatch text-primary me-1"></i>{{ $claim->turnaround_time }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('insurance.show', $claim->id) }}" class="btn btn-sm btn-outline-primary">
                                Review <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-shield-heart fa-2x mb-2 opacity-25 d-block"></i>
                            No insurance claims found matching your criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $claims->links() }}
    </div>
</div>
@endsection
