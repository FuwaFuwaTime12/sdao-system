@extends('layouts.app')

@section('page_title', 'UAEB Scholars')
@section('page_subtitle', 'Manage UAEB scholar profiles, NUIS academic imports, and roster reports')

@section('page_actions')
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importNuisModal">
        <i class="fas fa-file-import me-1"></i> Import NUIS CSV
    </button>
    <a href="{{ route('uaeb.report.pdf', request()->only('search', 'status')) }}"
       class="btn btn-sm btn-outline-primary"
       data-live-sync-href="uaeb-pdf-report">
        <i class="fas fa-file-pdf me-1"></i> Download PDF Report
    </a>
    <a href="{{ route('uaeb.analytics') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-chart-pie me-1"></i> Analytics
    </a>
    <a href="{{ route('uaeb.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1"></i> Enroll Scholar
    </a>
@endsection

@section('content')
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form action="{{ route('uaeb.index') }}" method="GET" class="sdao-filter-bar">
    <div class="sdao-filter-search">
        <input type="text" name="search" class="form-control" style="height: 38px;" placeholder="Search scholar name or NU student ID..." value="{{ request('search') }}">
    </div>
    <select name="status" class="form-select sdao-filter-select" aria-label="Filter by status">
        <option value="">All Status</option>
        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
        <option value="graduated" {{ request('status') == 'graduated' ? 'selected' : '' }}>Graduated</option>
    </select>
    <button type="submit" class="btn btn-primary" style="height: 38px;">
        <i class="fas fa-search me-1"></i> Search
    </button>
    @if(request('search') || request('status'))
        <a href="{{ route('uaeb.index') }}" class="btn btn-outline-secondary" style="height: 38px; display: inline-flex; align-items: center;">
            <i class="fas fa-times me-1"></i> Reset
        </a>
    @endif
</form>

<div data-live-results>
<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table sdao-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student No.</th>
                    <th>Scholar Name</th>
                    <th>Program</th>
                    <th>Category</th>
                    <th>Year Granted</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scholars as $scholar)
                <tr>
                    <td><span class="sdao-id-pill">{{ $scholar->student->student_number }}</span></td>
                    <td class="fw-semibold text-dark">{{ $scholar->student->name }}</td>
                    <td class="text-secondary">{{ $scholar->student->program }}</td>
                    <td>
                        <span class="badge-soft-navy">
                            {{ $scholar->category === 'Deans List Scholar' ? "Dean's List Scholar" : $scholar->category }}
                        </span>
                    </td>
                    <td class="text-secondary">{{ $scholar->year_granted }}</td>
                    <td>
                        @if($scholar->status == 'active')
                            <span class="badge-soft-green">Active</span>
                        @elseif($scholar->status == 'inactive')
                            <span class="badge-soft-rose">Inactive</span>
                        @else
                            <span class="badge-soft-slate">Graduated</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('uaeb.show', $scholar->id) }}" class="btn btn-sm btn-outline-primary">
                            View Profile
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">No UAEB scholars found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $scholars->links() }}
</div>
</div>

@push('modals')
<div class="modal fade" id="importNuisModal" tabindex="-1" aria-labelledby="importNuisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('uaeb.import-nuis') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="importNuisModalLabel">
                        <i class="fas fa-file-import me-2 text-primary"></i>Import NUIS Academic Performance CSV
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Upload an exported NUIS academic performance CSV to batch-record semester GPA and academic standing for existing UAEB scholars. Rows for non-UAEB or unmatched student numbers are skipped cleanly.
                    </p>

                    <div class="mb-3">
                        <label for="nuisCsvFile" class="form-label fw-semibold">NUIS CSV File</label>
                        <input type="file" name="nuis_csv" id="nuisCsvFile" class="form-control" accept=".csv,.txt" required>
                    </div>

                    <div class="p-3 rounded-3 bg-light border small">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold text-dark">Required CSV Columns</span>
                            <a href="{{ route('uaeb.import-nuis.sample') }}" class="text-decoration-none fw-semibold">
                                <i class="fas fa-download me-1"></i>Download Sample NUIS CSV
                            </a>
                        </div>
                        <code class="d-block text-dark mb-1">student_number,academic_year,semester,gpa,academic_standing</code>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            Example: <code>2024-1022571,2026-2027,1st,3.85,Dean's List</code><br>
                            Accepted standings: Good Standing, Dean's List, Academic Warning, Probation.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-upload me-1"></i> Import NUIS Records
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush
@endsection
