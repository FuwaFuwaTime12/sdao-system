@extends('layouts.app')

@section('page_title', 'UAEB Scholar Profile')
@section('page_subtitle', 'Academic performance records, SDAO / COL activity participation, and scholar details')

@section('page_actions')
    <a href="{{ route('uaeb.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Scholars
    </a>
    <a href="{{ route('uaeb.analytics') }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-chart-pie me-1"></i> Analytics
    </a>
@endsection

@section('content')
@php
    $categoryDisplay = in_array($scholar->category, ['Deans List Scholar', "Dean's List Scholar"], true)
        ? "Dean's List Scholar"
        : $scholar->category;
    $statusBadgeClass = match($scholar->status) {
        'active' => 'badge-soft-green',
        'inactive' => 'badge-soft-rose',
        default => 'badge-soft-slate',
    };
    $totalHours = round((float) $scholar->participationRecords->sum('hours_rendered'), 1);
    $avgGpa = $scholar->academicRecords->count() > 0
        ? number_format((float) $scholar->academicRecords->avg('gpa'), 2)
        : '—';
@endphp

<div class="row g-4 mb-4">
    <!-- Scholar Summary Card -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                        <div>
                            <h4 class="fw-bold text-dark mb-1">{{ $scholar->student->name }}</h4>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="sdao-id-pill">{{ $scholar->student->student_number }}</span>
                                <span class="text-secondary small">{{ $scholar->student->program }}</span>
                                @if($scholar->student->year_level)
                                    <span class="text-muted small">&bull; Year {{ $scholar->student->year_level }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="{{ $statusBadgeClass }}">{{ ucfirst($scholar->status) }}</span>
                    </div>

                    <div class="row g-3 pt-3 border-top">
                        <div class="col-sm-4">
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.4px;">Scholarship Track</div>
                            <div class="mt-1">
                                <span class="badge-soft-navy">{{ $categoryDisplay }}</span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.4px;">Year Granted</div>
                            <div class="fw-semibold text-dark mt-1">{{ $scholar->year_granted }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem; letter-spacing: 0.4px;">Institutional Email</div>
                            <div class="text-secondary small mt-1 text-truncate" title="{{ $scholar->student->email }}">{{ $scholar->student->email }}</div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-3 pt-3 border-top">
                    <div class="col-6 col-sm-4">
                        <div class="p-2 px-3 rounded-3 bg-light border">
                            <div class="text-muted" style="font-size: 0.7rem;">Average GPA</div>
                            <div class="fw-bold text-dark fs-5">{{ $avgGpa }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="p-2 px-3 rounded-3 bg-light border">
                            <div class="text-muted" style="font-size: 0.7rem;">NUIS Terms Logged</div>
                            <div class="fw-bold text-dark fs-5">{{ $scholar->academicRecords->count() }}</div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="p-2 px-3 rounded-3 bg-light border">
                            <div class="text-muted" style="font-size: 0.7rem;">SDAO &amp; COL Hours</div>
                            <div class="fw-bold text-dark fs-5">{{ number_format($totalHours, 1) }}h</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Scholar Profile Card -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-user-cog me-2"></i>Update Scholar Profile
                </h6>
            </div>
            <div class="card-body">
                <form action="{{ route('uaeb.update', $scholar->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label">Scholarship Category</label>
                        <select name="scholarship_category" class="form-select">
                            <option value="Academic Excellence" {{ $scholar->scholarship_category == 'Academic Excellence' ? 'selected' : '' }}>Academic Excellence</option>
                            <option value="Deans List Scholar" {{ in_array($scholar->scholarship_category, ['Deans List Scholar', "Dean's List Scholar"], true) ? 'selected' : '' }}>Dean's List Scholar</option>
                            <option value="Leadership Scholar" {{ $scholar->scholarship_category == 'Leadership Scholar' ? 'selected' : '' }}>Leadership Scholar</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Scholar Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ $scholar->status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $scholar->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="graduated" {{ $scholar->status == 'graduated' ? 'selected' : '' }}>Graduated</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Academic Records -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-book me-2"></i>Academic Records (NUIS)
                </h6>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addAcademicModal">
                    <i class="fas fa-plus me-1"></i> Add Record
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table sdao-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Term</th>
                                <th>GPA</th>
                                <th>Standing</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($scholar->academicRecords as $record)
                            @php
                                $standingLabel = $record->academic_standing === 'Deans List' ? "Dean's List" : $record->academic_standing;
                                $standingClass = match($standingLabel) {
                                    "Dean's List" => 'badge-soft-navy',
                                    'Good Standing' => 'badge-soft-green',
                                    'Academic Warning' => 'badge-soft-amber',
                                    'Probation' => 'badge-soft-rose',
                                    default => 'badge-soft-slate',
                                };
                            @endphp
                            <tr>
                                <td class="fw-medium text-dark">{{ $record->semester }} Sem, {{ $record->academic_year }}</td>
                                <td class="fw-bold text-dark">{{ number_format($record->gpa, 2) }}</td>
                                <td>
                                    <span class="{{ $standingClass }}">{{ $standingLabel }}</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No academic records yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Participation Records -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-hands-helping me-2"></i>SDAO &amp; COL Participation
                </h6>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addParticipationModal">
                    <i class="fas fa-plus me-1"></i> Add Activity
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table sdao-table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>Date</th>
                                <th class="text-end">Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($scholar->participationRecords as $record)
                            <tr>
                                <td class="fw-medium text-dark">{{ $record->activity_name }}</td>
                                <td class="text-secondary text-nowrap">{{ \Carbon\Carbon::parse($record->activity_date)->format('M d, Y') }}</td>
                                <td class="text-end text-nowrap">
                                    <span class="badge-soft-blue">{{ $record->hours_rendered }} hrs</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No participation records yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Academic Record Modal -->
<div class="modal fade" id="addAcademicModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('uaeb.academic-records.store', $scholar->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Academic Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="1st">1st Semester</option>
                            <option value="2nd">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Academic Year</label>
                        <input type="text" name="academic_year" class="form-control" value="2026-2027" placeholder="e.g. 2026-2027" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">GPA</label>
                        <input type="number" step="0.01" name="gpa" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Standing</label>
                        <select name="standing" class="form-select" required>
                            <option value="Good Standing">Good Standing</option>
                            <option value="Deans List">Dean's List</option>
                            <option value="Academic Warning">Academic Warning</option>
                            <option value="Probation">Probation</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Participation Record Modal -->
<div class="modal fade" id="addParticipationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('uaeb.participation-records.store', $scholar->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Participation Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Activity Name</label>
                        <input type="text" name="activity_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Activity Date</label>
                        <input type="date" name="activity_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Hours Rendered</label>
                        <input type="number" step="0.5" name="hours" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-sm">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
