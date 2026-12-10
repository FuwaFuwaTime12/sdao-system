@extends('layouts.app')

@section('page_title', $student->name)
@section('page_subtitle', 'Student Compliance Document Vault • ' . $student->student_number)

@section('page_actions')
    <a href="{{ route('documents.student.report.pdf', $student->id) }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-file-pdf"></i> Download PDF Summary
    </a>
    <a href="{{ route('documents.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Document Matrix
    </a>
@endsection

@include('documents.partials.styles')

@section('content')
@php
    $requiredCount = count($formDefinitions);
    $archivedCount = $student->enrollmentDocuments
        ->filter(fn ($d) => array_key_exists($d->form_type, $formDefinitions))
        ->unique('form_type')
        ->count();
    $completionPct = $requiredCount > 0 ? (int) round(($archivedCount / $requiredCount) * 100) : 0;

    if ($archivedCount >= $requiredCount) {
        $statusBadgeClass = 'bg-soft-green border-success-subtle';
        $statusLabel = 'Fully Compliant';
        $barColor = '#059669';
    } elseif ($archivedCount > 0) {
        $statusBadgeClass = 'bg-soft-amber border-warning-subtle';
        $statusLabel = 'Partial Compliance';
        $barColor = '#d97706';
    } else {
        $statusBadgeClass = 'bg-soft-rose border-danger-subtle';
        $statusLabel = 'No Documents Archived';
        $barColor = '#e11d48';
    }
@endphp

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

{{-- Student Compliance Profile Header Card --}}
<div class="archive-panel p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-4">
        <div class="d-flex align-items-center gap-3 min-w-0">
            <span class="student-avatar student-avatar-lg bg-soft-blue">{{ $student->initials }}</span>
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <h4 class="mb-0 fw-bold text-dark">{{ $student->name }}</h4>
                    <span class="badge rounded-pill border {{ $statusBadgeClass }}" style="font-size: 0.74rem;">
                        {{ $statusLabel }}
                    </span>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2 small text-muted">
                    <span class="student-id-pill">{{ $student->student_number }}</span>
                    <span><i class="fas fa-graduation-cap me-1 text-primary"></i>{{ $student->program }}</span>
                    <span>&bull; Year {{ $student->year_level }}</span>
                    @if($student->email)
                        <span class="d-none d-lg-inline">&bull; <i class="far fa-envelope me-1"></i>{{ $student->email }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div style="min-width: 245px;">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
                <span class="small fw-semibold text-muted">Compliance Progress</span>
                <span class="small fw-bold text-dark flex-shrink-0">{{ $archivedCount }} / {{ $requiredCount }} Archived ({{ $completionPct }}%)</span>
            </div>
            <div class="progress" style="height: 8px; background-color: #f1f5f9;">
                <div class="progress-bar" role="progressbar"
                     style="width: {{ $completionPct }}%; background-color: {{ $barColor }}; border-radius: 999px;"
                     aria-valuenow="{{ $completionPct }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    </div>
</div>

{{-- 3 Mandatory Document Vault Cards --}}
<div class="row g-3 g-lg-4">
    @foreach($formDefinitions as $type => $meta)
        @php
            $document = $student->getDocument($type);
            $tintClass = 'bg-soft-' . $meta['tint'];
        @endphp
        <div class="col-md-6 col-lg-4">
            <div class="archive-panel h-100 d-flex flex-column {{ $document ? 'border-success-subtle' : '' }}">
                <div class="p-3 border-bottom bg-white">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <span class="text-muted font-monospace fw-semibold" style="font-size: 0.69rem;">FORM {{ $meta['code'] }}</span>
                        @if($document)
                            <span class="badge rounded-pill bg-soft-green border border-success-subtle flex-shrink-0" style="font-size: 0.69rem;">
                                <i class="fas fa-check-circle me-1"></i>Archived
                            </span>
                        @else
                            <span class="badge rounded-pill bg-soft-rose border border-danger-subtle flex-shrink-0" style="font-size: 0.69rem;">
                                <i class="fas fa-clock me-1"></i>Missing
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="doc-kpi-icon {{ $tintClass }}" style="width: 34px; height: 34px; font-size: 0.9rem;">
                            <i class="fas {{ $meta['icon'] }}"></i>
                        </div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.94rem; line-height: 1.25;">{{ $meta['label'] }}</h6>
                    </div>
                </div>

                <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between gap-3">
                    <p class="small text-muted mb-0">{{ $meta['description'] }}</p>

                    @if($document)
                        {{-- Interactive Inline Document Preview Card --}}
                        <div class="doc-preview-stage js-preview-doc"
                             role="button"
                             tabindex="0"
                             title="Click to open full preview"
                             data-preview-url="{{ route('documents.preview', $document->id) }}"
                             data-download-url="{{ route('documents.download', $document->id) }}"
                             data-doc-label="{{ $meta['label'] }}"
                             data-student-name="{{ $student->name }}"
                             data-student-number="{{ $student->student_number }}"
                             data-filename="{{ $document->original_filename }}"
                             data-uploaded-at="{{ $document->created_at?->format('M d, Y') ?? '—' }}"
                             data-is-image="{{ $document->isImage() ? '1' : '0' }}">
                            @if($document->isImage())
                                <img src="{{ route('documents.preview', $document->id) }}" alt="{{ $meta['label'] }}">
                            @else
                                <div class="doc-kpi-icon bg-soft-rose mb-2" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                    <i class="fas fa-file-pdf"></i>
                                </div>
                                <div class="fw-semibold text-dark small px-3 text-truncate w-100 text-center">
                                    {{ $document->original_filename }}
                                </div>
                                <span class="text-muted mt-1" style="font-size: 0.72rem;">Click to preview PDF</span>
                            @endif
                            <div class="doc-stage-overlay">
                                <i class="fas fa-expand"></i> Open Full Preview
                            </div>
                        </div>

                        <div class="p-2 rounded-3 small" style="background-color: #f8fafc; border: 1px solid #f1f5f9;">
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <span class="text-muted flex-shrink-0">File:</span>
                                <span class="fw-medium text-dark text-truncate" title="{{ $document->original_filename }}">
                                    {{ $document->original_filename }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between gap-2 mb-1">
                                <span class="text-muted flex-shrink-0">Archived:</span>
                                <span class="fw-medium text-dark">{{ $document->created_at?->format('M d, Y') ?? '—' }}</span>
                            </div>
                            <div class="d-flex justify-content-between gap-2">
                                <span class="text-muted flex-shrink-0">Verified By:</span>
                                <span class="fw-medium text-dark text-truncate">{{ $document->uploader->name ?? 'SDAO Staff' }}</span>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 pt-1">
                            <button type="button"
                                    class="btn btn-sm btn-primary flex-grow-1 js-preview-doc"
                                    data-preview-url="{{ route('documents.preview', $document->id) }}"
                                    data-download-url="{{ route('documents.download', $document->id) }}"
                                    data-doc-label="{{ $meta['label'] }}"
                                    data-student-name="{{ $student->name }}"
                                    data-student-number="{{ $student->student_number }}"
                                    data-filename="{{ $document->original_filename }}"
                                    data-uploaded-at="{{ $document->created_at?->format('M d, Y') ?? '—' }}"
                                    data-is-image="{{ $document->isImage() ? '1' : '0' }}">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                            <a href="{{ route('documents.download', $document->id) }}" class="btn btn-sm btn-outline-primary" title="Download File">
                                <i class="fas fa-download"></i>
                            </a>
                            <form action="{{ route('documents.destroy', $document->id) }}" method="POST" onsubmit="return confirm('Remove this archived document from the vault?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete archived file">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3 flex-grow-1 justify-content-end">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <input type="hidden" name="form_type" value="{{ $type }}">

                            <label class="doc-dropzone flex-grow-1 mb-0">
                                <div class="doc-dropzone-icon">
                                    <i class="fas fa-cloud-arrow-up"></i>
                                </div>
                                <div class="fw-semibold text-dark small mb-1">Choose or drop signed copy</div>
                                <div class="text-muted mb-2" style="font-size: 0.72rem;">PDF, JPG, PNG &bull; Max 5 MB</div>
                                <div class="js-dropzone-filename small text-muted">No file selected</div>
                                <input class="d-none js-dropzone-input" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png">
                            </label>

                            <button type="submit" class="btn btn-sm btn-primary w-100 py-2">
                                <i class="fas fa-upload me-1"></i> Upload &amp; Archive
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

@include('documents.partials.preview-modal')
@endsection
