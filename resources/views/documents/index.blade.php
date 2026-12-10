@extends('layouts.app')

@section('page_title', 'Enrollment Document Archiving')
@section('page_subtitle', 'Track, archive, and preview mandatory student compliance waivers & contracts')

@section('page_actions')
    <a href="{{ route('documents.report.pdf', request()->only('search', 'program', 'year_level', 'compliance')) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="documents-pdf-report">
        <i class="fas fa-file-pdf"></i> Download PDF Report
    </a>
    @if(request('compliance') === 'incomplete')
        <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-secondary" data-live-sync-href="documents-queue-toggle">
            <i class="fas fa-list"></i> Show All Students
        </a>
    @else
        <a href="{{ route('documents.index', ['compliance' => 'incomplete']) }}" class="btn btn-sm btn-outline-primary" data-live-sync-href="documents-queue-toggle">
            <i class="fas fa-file-circle-exclamation"></i> Incomplete Queue ({{ $summary['incomplete_students'] }})
        </a>
    @endif
    <a href="{{ route('students.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-user-plus"></i> Add New Student
    </a>
@endsection

@include('documents.partials.styles')

@section('content')
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
        <div class="d-flex align-items-start gap-2">
            <i class="fas fa-exclamation-triangle mt-1"></i>
            <div>
                <div class="fw-semibold small">Document upload could not be completed:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Top Compliance KPI Strip (4 equal cards on lg+ viewports) --}}
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('documents.index') }}" class="doc-kpi-card">
            <div class="doc-kpi-icon bg-soft-blue">
                <i class="fas fa-users"></i>
            </div>
            <div class="min-w-0">
                <div class="doc-kpi-label">Total Students</div>
                <div class="doc-kpi-val">{{ $summary['total_students'] }}</div>
                <div class="doc-kpi-sub">{{ $summary['total_archived'] }} / {{ $summary['expected_total'] }} forms archived</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('documents.index', array_merge(request()->except('page', 'compliance'), ['compliance' => 'complete'])) }}"
           class="doc-kpi-card {{ request('compliance') === 'complete' ? 'kpi-active' : '' }}">
            <div class="doc-kpi-icon bg-soft-green">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="min-w-0">
                <div class="doc-kpi-label">Compliant (3/3)</div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="doc-kpi-val">{{ $summary['compliant_students'] }}</span>
                    <span class="badge rounded-pill bg-soft-green" style="font-size: 0.68rem;">{{ $summary['compliance_rate'] }}%</span>
                </div>
                <div class="doc-kpi-sub">All 3 forms submitted</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('documents.index', array_merge(request()->except('page', 'compliance'), ['compliance' => 'incomplete'])) }}"
           class="doc-kpi-card {{ request('compliance') === 'incomplete' ? 'kpi-active' : '' }}">
            <div class="doc-kpi-icon bg-soft-rose">
                <i class="fas fa-file-circle-exclamation"></i>
            </div>
            <div class="min-w-0">
                <div class="doc-kpi-label">Action Required</div>
                <div class="doc-kpi-val">{{ $summary['incomplete_students'] }}</div>
                <div class="doc-kpi-sub">{{ $summary['partial_students'] }} partial &bull; {{ $summary['missing_students'] }} zero</div>
            </div>
        </a>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="doc-kpi-card flex-column align-items-stretch justify-content-center gap-1 py-2 px-3">
            <div class="doc-kpi-label mb-1">Coverage by Form</div>
            @foreach($summary['per_form'] as $formMeta)
                <div class="mb-1">
                    <div class="d-flex justify-content-between align-items-center" style="font-size: 0.71rem; line-height: 1.25;">
                        <span class="fw-medium text-dark text-truncate me-1">{{ $formMeta['short'] }}</span>
                        <span class="fw-bold text-secondary flex-shrink-0">{{ $formMeta['pct'] }}%</span>
                    </div>
                    <div class="progress mt-1" style="height: 4px; background-color: #f1f5f9;">
                        <div class="progress-bar" role="progressbar"
                             style="width: {{ $formMeta['pct'] }}%; background-color: {{ $formMeta['bar_color'] }}; border-radius: 999px;"
                             aria-valuenow="{{ $formMeta['pct'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Search & Multi-Facet Filter Bar --}}
<div class="archive-panel mb-3 p-3">
    <form action="{{ route('documents.index') }}" method="GET" class="archive-filter-bar">
        <div class="archive-search-wrap">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text"
                       name="search"
                       class="form-control border-start-0 ps-0"
                       placeholder="Search name or ID..."
                       value="{{ request('search') }}">
            </div>
        </div>

        <div class="archive-select-program">
            <select name="program" class="form-select" aria-label="Filter by program">
                <option value="">All Programs</option>
                @foreach($programs as $program)
                    <option value="{{ $program }}" {{ request('program') === $program ? 'selected' : '' }}>
                        {{ $program }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="archive-select-year">
            <select name="year_level" class="form-select" aria-label="Filter by year level">
                <option value="">All Years</option>
                @for($yr = 1; $yr <= 5; $yr++)
                    <option value="{{ $yr }}" {{ (string) request('year_level') === (string) $yr ? 'selected' : '' }}>
                        Year {{ $yr }}
                    </option>
                @endfor
            </select>
        </div>

        <div class="archive-select-status">
            <select name="compliance" class="form-select" aria-label="Filter by compliance status">
                <option value="">All Status</option>
                <option value="complete" {{ request('compliance') === 'complete' ? 'selected' : '' }}>Complete (3/3)</option>
                <option value="incomplete" {{ request('compliance') === 'incomplete' ? 'selected' : '' }}>Incomplete (&lt;3)</option>
                <option value="partial" {{ request('compliance') === 'partial' ? 'selected' : '' }}>Partial (1–2/3)</option>
                <option value="missing" {{ request('compliance') === 'missing' ? 'selected' : '' }}>Missing (0/3)</option>
            </select>
        </div>

        <div class="archive-filter-actions">
            <button type="submit" class="btn btn-primary" style="height: 38px;">
                <i class="fas fa-filter"></i> Filter
            </button>
            @if(request('search') || request('program') || request('year_level') || request('compliance'))
                <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary" style="height: 38px;" title="Reset Filters">
                    <i class="fas fa-times"></i> Reset
                </a>
            @endif
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
        <div class="filter-chip-group">
            @php $baseFilters = request()->except('page', 'compliance'); @endphp
            <a href="{{ route('documents.index', $baseFilters) }}" class="filter-chip {{ !request('compliance') ? 'active' : '' }}">
                All Students <span class="filter-chip-count">{{ $summary['total_students'] }}</span>
            </a>
            <a href="{{ route('documents.index', array_merge($baseFilters, ['compliance' => 'complete'])) }}" class="filter-chip {{ request('compliance') === 'complete' ? 'active' : '' }}">
                Complete (3/3) <span class="filter-chip-count">{{ $summary['compliant_students'] }}</span>
            </a>
            <a href="{{ route('documents.index', array_merge($baseFilters, ['compliance' => 'partial'])) }}" class="filter-chip {{ request('compliance') === 'partial' ? 'active' : '' }}">
                Partial (1–2/3) <span class="filter-chip-count">{{ $summary['partial_students'] }}</span>
            </a>
            <a href="{{ route('documents.index', array_merge($baseFilters, ['compliance' => 'missing'])) }}" class="filter-chip {{ request('compliance') === 'missing' ? 'active' : '' }}">
                Missing All <span class="filter-chip-count">{{ $summary['missing_students'] }}</span>
            </a>
        </div>

        <div class="d-none d-lg-flex align-items-center gap-3 small text-muted">
            <span><i class="fas fa-eye text-success me-1"></i> Click <strong>Archived</strong> to preview</span>
            <span><i class="fas fa-upload text-danger me-1"></i> Click <strong>Missing</strong> to upload</span>
        </div>
    </div>
</div>

{{-- Student Document Compliance Matrix Table --}}
<div data-live-results>
<div class="archive-panel">
    <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 bg-white">
        <div class="d-flex align-items-center gap-2">
            <h6 class="mb-0 fw-bold text-dark">Student Document Matrix</h6>
            <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">
                @if($students->total() > 0)
                    Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }}
                @else
                    0 results
                @endif
            </span>
        </div>
        <span class="text-muted small d-none d-md-inline">
            Drug Waiver &bull; Photo Consent &bull; Non-Frat Contract
        </span>
    </div>

    <div class="table-responsive">
        <table class="table archive-table mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Program &amp; Year</th>
                    <th>Progress</th>
                    <th class="text-center">Drug Waiver</th>
                    <th class="text-center">Photo Consent</th>
                    <th class="text-center">Non-Frat</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $avatarTints = ['bg-soft-blue', 'bg-soft-purple', 'bg-soft-green', 'bg-soft-amber'];
                @endphp
                @forelse($students as $student)
                    @php
                        $docCount = min(count($formDefinitions), (int) $student->enrollment_documents_count);
                        $pct = count($formDefinitions) > 0 ? (int) round(($docCount / count($formDefinitions)) * 100) : 0;
                        $avatarTint = $avatarTints[$student->id % count($avatarTints)];
                        $compClass = $docCount === 3 ? 'bg-soft-green' : ($docCount > 0 ? 'bg-soft-amber' : 'bg-soft-rose');
                        $barColor = $docCount === 3 ? '#059669' : ($docCount > 0 ? '#d97706' : '#e11d48');
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="student-avatar {{ $avatarTint }}">{{ $student->initials }}</span>
                                <div class="min-w-0">
                                    <a href="{{ route('documents.show', $student->id) }}" class="fw-semibold text-dark text-decoration-none d-block text-truncate" style="max-width: 170px;">
                                        {{ $student->name }}
                                    </a>
                                    <div class="text-muted font-monospace" style="font-size: 0.72rem;">
                                        {{ $student->student_number }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="fw-medium text-dark" style="font-size: 0.81rem; line-height: 1.25;">{{ $student->program }}</div>
                            <span class="text-muted" style="font-size: 0.71rem;">Year {{ $student->year_level }}</span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge rounded-pill {{ $compClass }}" style="font-size: 0.69rem;">{{ $docCount }}/3</span>
                            </div>
                            <div class="progress" style="height: 4px; width: 64px; background-color: #f1f5f9;">
                                <div class="progress-bar" role="progressbar"
                                     style="width: {{ $pct }}%; background-color: {{ $barColor }}; border-radius: 999px;"
                                     aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </td>

                        @foreach($formDefinitions as $formKey => $meta)
                            @php $doc = $student->getDocument($formKey); @endphp
                            <td class="text-center">
                                @if($doc)
                                    <button type="button"
                                            class="doc-pill doc-pill-ok js-preview-doc"
                                            title="Preview {{ $meta['label'] }} ({{ $doc->original_filename }})"
                                            data-preview-url="{{ route('documents.preview', $doc->id) }}"
                                            data-download-url="{{ route('documents.download', $doc->id) }}"
                                            data-doc-label="{{ $meta['label'] }}"
                                            data-student-name="{{ $student->name }}"
                                            data-student-number="{{ $student->student_number }}"
                                            data-filename="{{ $doc->original_filename }}"
                                            data-uploaded-at="{{ $doc->created_at?->format('M d, Y') ?? '—' }}"
                                            data-is-image="{{ $doc->isImage() ? '1' : '0' }}">
                                        <i class="fas fa-check-circle"></i>
                                        <span>Archived</span>
                                    </button>
                                @else
                                    <button type="button"
                                            class="doc-pill doc-pill-missing js-quick-upload"
                                            title="Upload {{ $meta['label'] }} for {{ $student->name }}"
                                            data-student-id="{{ $student->id }}"
                                            data-student-name="{{ $student->name }}"
                                            data-student-number="{{ $student->student_number }}"
                                            data-form-type="{{ $formKey }}"
                                            data-doc-label="{{ $meta['label'] }}"
                                            data-doc-desc="{{ $meta['description'] }}">
                                        <i class="fas fa-times-circle"></i>
                                        <span>Missing</span>
                                    </button>
                                @endif
                            </td>
                        @endforeach

                        <td class="text-end">
                            <a href="{{ route('documents.show', $student->id) }}" class="btn btn-sm btn-outline-primary px-2 py-1">
                                <i class="fas fa-folder-open"></i> Manage
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="doc-kpi-icon bg-soft-slate mx-auto mb-2" style="width: 48px; height: 48px;">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <div class="fw-semibold text-dark">No matching student records found</div>
                            <p class="text-muted small mb-3">Try clearing or adjusting your search query and filters.</p>
                            <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-rotate-left"></i> Reset Filters
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())
        <div class="px-3 py-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                Showing {{ $students->firstItem() }} to {{ $students->lastItem() }} of {{ $students->total() }} students
            </div>
            <div>
                {{ $students->links() }}
            </div>
        </div>
    @endif
</div>
</div>

@push('modals')
{{-- Quick Upload Modal (triggered by clicking any "Missing" pill in the matrix) --}}
<div class="modal doc-modal-clean" id="quickUploadModal" tabindex="-1" aria-labelledby="quickUploadTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="student_id" id="quickUploadStudentId">
                <input type="hidden" name="form_type" id="quickUploadFormType">

                <div class="modal-header bg-white border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="doc-kpi-icon bg-soft-blue" style="width: 38px; height: 38px;">
                            <i class="fas fa-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0 text-dark" id="quickUploadTitle">Upload Enrollment Document</h5>
                            <div class="small text-muted" id="quickUploadStudentInfo">Select file to archive</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 rounded-3 mb-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                        <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.68rem;">Document Form Type</div>
                        <div class="fw-bold text-dark" id="quickUploadDocLabel">—</div>
                        <div class="small text-muted" id="quickUploadDocDesc">—</div>
                    </div>

                    <label class="doc-dropzone mb-0">
                        <div class="doc-dropzone-icon">
                            <i class="fas fa-file-arrow-up"></i>
                        </div>
                        <div class="fw-semibold text-dark small mb-1">Click to browse or drag &amp; drop signed scan</div>
                        <div class="text-muted mb-2" style="font-size: 0.74rem;">Accepted: PDF, JPG, PNG (max 5 MB)</div>
                        <div class="js-dropzone-filename small text-muted">No file selected</div>
                        <input type="file" name="file" class="d-none js-dropzone-input" required accept=".pdf,.jpg,.jpeg,.png">
                    </label>
                </div>

                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-check me-1"></i> Archive Document
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

@include('documents.partials.preview-modal')

@push('scripts')
<script>
    (function () {
        const uploadModalEl = document.getElementById('quickUploadModal');
        if (!uploadModalEl) return;

        const uploadModal = bootstrap.Modal.getOrCreateInstance(uploadModalEl);
        const studentIdInput = document.getElementById('quickUploadStudentId');
        const formTypeInput = document.getElementById('quickUploadFormType');
        const studentInfoEl = document.getElementById('quickUploadStudentInfo');
        const docLabelEl = document.getElementById('quickUploadDocLabel');
        const docDescEl = document.getElementById('quickUploadDocDesc');
        const fileInput = uploadModalEl.querySelector('.js-dropzone-input');
        const filenameEl = uploadModalEl.querySelector('.js-dropzone-filename');
        const dropzoneEl = uploadModalEl.querySelector('.doc-dropzone');

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-quick-upload');
            if (!btn) return;

            studentIdInput.value = btn.getAttribute('data-student-id');
            formTypeInput.value = btn.getAttribute('data-form-type');
            studentInfoEl.textContent = btn.getAttribute('data-student-name') + ' • ' + btn.getAttribute('data-student-number');
            docLabelEl.textContent = btn.getAttribute('data-doc-label');
            docDescEl.textContent = btn.getAttribute('data-doc-desc');

            if (fileInput) fileInput.value = '';
            if (filenameEl) filenameEl.textContent = 'No file selected';
            if (dropzoneEl) dropzoneEl.classList.remove('has-file');

            uploadModal.show();
        });
    })();
</script>
@endpush
@endsection
