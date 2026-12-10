@extends('layouts.app')

@section('page_title', 'External Scholarships')
@section('page_subtitle', 'Manage CHED and Iskolar ni Rizal (INR) applications, eligibility verification, and status updates')

@section('page_actions')
    <a href="{{ route('scholarships.report.pdf', request()->only('search', 'type', 'status', 'eligibility_status')) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="scholarships-pdf-report">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
    <a href="{{ route('scholarships.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus"></i> Record Application
    </a>
@endsection

@section('content')
<form action="{{ route('scholarships.index') }}" method="GET" class="sdao-filter-bar">
    <input
        type="text"
        name="search"
        class="form-control sdao-filter-search"
        placeholder="Search by student name or NU ID..."
        value="{{ request('search') }}"
    >
    <select name="type" class="form-select sdao-filter-select">
        <option value="">All Types</option>
        <option value="CHED" {{ request('type') == 'CHED' ? 'selected' : '' }}>CHED</option>
        <option value="INR" {{ in_array(request('type'), ['INR', 'Iskolar_ni_Rizal'], true) ? 'selected' : '' }}>Iskolar ni Rizal (INR)</option>
    </select>
    <select name="status" class="form-select sdao-filter-select">
        <option value="">All Status</option>
        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
        <option value="disapproved" {{ request('status') == 'disapproved' ? 'selected' : '' }}>Disapproved</option>
    </select>
    <select name="eligibility_status" class="form-select sdao-filter-select">
        <option value="">All Eligibility</option>
        <option value="pending" {{ request('eligibility_status') == 'pending' ? 'selected' : '' }}>Pending Check</option>
        <option value="eligible" {{ request('eligibility_status') == 'eligible' ? 'selected' : '' }}>Eligible</option>
        <option value="incomplete" {{ request('eligibility_status') == 'incomplete' ? 'selected' : '' }}>Incomplete</option>
        <option value="ineligible" {{ request('eligibility_status') == 'ineligible' ? 'selected' : '' }}>Ineligible</option>
    </select>
    <button type="submit" class="btn btn-primary" aria-label="Filter applications">
        <i class="fas fa-search"></i> Search
    </button>
    @if(request()->anyFilled(['search', 'type', 'status', 'eligibility_status']))
        <a href="{{ route('scholarships.index') }}" class="btn btn-outline-secondary">Reset</a>
    @endif
</form>

<div data-live-results>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover sdao-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Scholarship Type</th>
                        <th>Term &amp; A.Y.</th>
                        <th>Eligibility</th>
                        <th>Date Applied</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($scholarships as $scholarship)
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $scholarship->student->name }}</div>
                            <span class="sdao-id-pill mt-1">{{ $scholarship->student->student_number }}</span>
                        </td>
                        <td>
                            <span class="badge rounded-pill {{ $scholarship->scholarship_type === 'CHED' ? 'badge-soft-navy' : 'badge-soft-green' }}">
                                {{ $scholarship->type_label }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $scholarship->semester }}</div>
                            <div class="small text-muted">A.Y. {{ $scholarship->academic_year }}</div>
                        </td>
                        <td>
                            @if($scholarship->eligibility_status === 'eligible')
                                <span class="badge rounded-pill badge-soft-green">
                                    <i class="fas fa-check-circle me-1"></i>Eligible
                                </span>
                            @elseif($scholarship->eligibility_status === 'incomplete')
                                <span class="badge rounded-pill badge-soft-amber">
                                    <i class="fas fa-exclamation-circle me-1"></i>Incomplete
                                </span>
                            @elseif($scholarship->eligibility_status === 'ineligible')
                                <span class="badge rounded-pill badge-soft-rose">
                                    <i class="fas fa-times-circle me-1"></i>Ineligible
                                </span>
                            @else
                                <span class="badge rounded-pill badge-soft-slate">
                                    Pending Check
                                </span>
                            @endif
                            @if($scholarship->eligibility_verified)
                                <div class="small text-success fw-medium mt-1">
                                    <i class="fas fa-shield-check me-1"></i>Verified
                                </div>
                            @endif
                        </td>
                        <td class="text-nowrap text-muted">{{ $scholarship->created_at->format('M d, Y') }}</td>
                        <td>
                            @if($scholarship->status === 'pending')
                                <span class="badge rounded-pill badge-soft-amber">Pending</span>
                            @elseif($scholarship->status === 'approved')
                                <span class="badge rounded-pill badge-soft-green">Approved</span>
                            @else
                                <span class="badge rounded-pill badge-soft-rose">Disapproved</span>
                            @endif
                            @if($scholarship->decided_at)
                                <div class="small text-muted mt-1 text-nowrap">
                                    <i class="fas fa-stopwatch text-primary me-1"></i>{{ $scholarship->turnaround_time }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('scholarships.show', $scholarship->id) }}" class="btn btn-sm btn-outline-primary">
                                Review <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-graduation-cap fa-2x mb-2 opacity-25 d-block"></i>
                            No scholarship applications found matching your criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $scholarships->links() }}
    </div>
</div>
@endsection
