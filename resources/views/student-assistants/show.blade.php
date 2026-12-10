@extends('layouts.app')

@section('page_title', 'Student Assistant Profile')
@section('page_subtitle', 'Cumulative service hours, workload capacity & scanned NU Laguna SA Log Sheet encoding')

@section('page_actions')
    <a href="{{ route('student-assistants.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Roster
    </a>
    <a href="{{ route('student-assistants.analytics') }}" class="btn btn-sm btn-outline-primary">
        <i class="fas fa-chart-pie"></i> SA Analytics
    </a>
@endsection

@push('styles')
<style>
    .sa-step-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .sa-step-badge {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background-color: var(--nu-blue);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .sa-step-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .sa-upload-dropzone {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        background-color: #f8fafc;
        padding: 14px 12px;
        text-align: center;
        transition: border-color 0.15s ease, background-color 0.15s ease;
        cursor: pointer;
    }
    .sa-upload-dropzone:hover,
    .sa-upload-dropzone.has-file {
        border-color: var(--nu-royal);
        background-color: #eff6ff;
    }
    .sa-inline-preview-box {
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow: hidden;
        background: #f1f5f9;
    }
    .sa-inline-preview-box iframe {
        width: 100%;
        height: 280px;
        border: 0;
        display: block;
    }
    .sa-inline-preview-box img {
        width: 100%;
        max-height: 280px;
        object-fit: contain;
        display: block;
        background: #ffffff;
    }
</style>
@endpush

@section('content')
@php
    $rendered = $studentAssistant->total_hours_rendered;
    $termQuota = (float) $studentAssistant->term_quota_hours;
    $remaining = $studentAssistant->remaining_hours;
    $pct = $studentAssistant->quota_progress_pct;
    $barClass = $pct >= 100 ? 'bg-primary' : ($pct >= 75 ? 'bg-success' : ($pct >= 40 ? 'bg-info' : 'bg-warning'));
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
@endphp

{{-- Hero Profile Banner --}}
<div class="card shadow-sm border-0 mb-4 text-white" style="background: linear-gradient(135deg, var(--nu-blue) 0%, var(--nu-blue-light) 100%);">
    <div class="card-body row align-items-center p-4">
        <div class="col-md-8">
            <h3 class="mb-1 fw-bold">{{ $studentAssistant->student->name }}</h3>
            <p class="mb-1 fs-6">{{ $studentAssistant->student->student_number }} &bull; {{ $studentAssistant->student->program }}</p>
            <p class="mb-0 opacity-75 small">
                Assigned Office: <strong>{{ $studentAssistant->assigned_office }}</strong>
                &bull; Start Date: <strong>{{ $studentAssistant->start_date?->format('M d, Y') }}</strong>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <span class="badge bg-{{ $studentAssistant->status === 'active' ? 'success' : ($studentAssistant->status === 'completed' ? 'info text-dark' : 'secondary') }} fs-6 px-3 py-2">
                {{ ucfirst($studentAssistant->status) }}
            </span>
        </div>
    </div>
</div>

{{-- Row 1: Quota Progress & Update Profile --}}
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100 mb-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-gauge-high me-2"></i>Quota &amp; Workload Capacity Progress
                </h6>
                <span class="badge bg-light text-dark border">{{ $studentAssistant->capacity_band }}</span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Hours Rendered</div>
                            <div class="fs-4 fw-bold text-dark">{{ number_format($rendered, 1) }}h</div>
                            <div class="small text-muted">{{ $studentAssistant->logs->count() }} DTR log {{ \Illuminate\Support\Str::plural('entry', $studentAssistant->logs->count()) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Term Quota</div>
                            <div class="fs-4 fw-bold text-dark">{{ number_format($termQuota, 1) }}h</div>
                            <div class="small text-muted">Monthly target: {{ number_format($studentAssistant->monthly_quota_hours, 1) }}h</div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted fw-semibold text-uppercase" style="font-size: 0.7rem;">Remaining Capacity</div>
                            <div class="fs-4 fw-bold text-dark">{{ number_format($remaining, 1) }}h</div>
                            <div class="small text-muted">{{ $pct }}% of term quota met</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-1 small">
                    <span class="fw-semibold text-dark">Cumulative Term Progress</span>
                    <span class="fw-bold text-primary">{{ number_format($rendered, 1) }}h / {{ number_format($termQuota, 1) }}h ({{ $pct }}%)</span>
                </div>
                <div class="progress mb-3" style="height: 12px; border-radius: 999px;">
                    <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                @if($studentAssistant->remarks)
                    <div class="small text-secondary bg-light rounded-2 p-2 px-3 border">
                        <strong>Assignment Notes:</strong> {{ $studentAssistant->remarks }}
                    </div>
                @endif

                @if($monthlyTotals->isNotEmpty())
                    <div class="mt-3">
                        <div class="small fw-semibold text-secondary mb-2">Monthly Summary Breakdown</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($monthlyTotals as $mt)
                                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                                    <strong>{{ $mt['period'] }}:</strong> {{ number_format($mt['hours'], 1) }}h
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100 mb-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-user-cog me-2"></i>Update SA Assignment
                </h6>
            </div>
            <div class="card-body">
                <form action="{{ route('student-assistants.update', $studentAssistant->id) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="mb-2">
                        <label class="form-label fw-semibold small">Assigned Office</label>
                        <select name="assigned_office" class="form-select form-select-sm" required>
                            @foreach($offices as $office)
                                <option value="{{ $office }}" {{ $studentAssistant->assigned_office === $office ? 'selected' : '' }}>{{ $office }}</option>
                            @endforeach
                            @if(!in_array($studentAssistant->assigned_office, $offices, true))
                                <option value="{{ $studentAssistant->assigned_office }}" selected>{{ $studentAssistant->assigned_office }}</option>
                            @endif
                        </select>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Monthly Quota (h)</label>
                            <input type="number" step="0.5" min="1" name="monthly_quota_hours" class="form-control form-control-sm" value="{{ old('monthly_quota_hours', $studentAssistant->monthly_quota_hours) }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Term Quota (h)</label>
                            <input type="number" step="0.5" min="1" name="term_quota_hours" class="form-control form-control-sm" value="{{ old('term_quota_hours', $studentAssistant->term_quota_hours) }}" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Status</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="active" {{ $studentAssistant->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="completed" {{ $studentAssistant->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="inactive" {{ $studentAssistant->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold small">Start Date</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ old('start_date', $studentAssistant->start_date?->format('Y-m-d')) }}">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control form-control-sm">{{ old('remarks', $studentAssistant->remarks) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="fas fa-save me-1"></i> Save Profile Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Row 2: DTR Monthly Log Table + 2-Step Upload & Encode Form --}}
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 mb-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-calendar-check me-2"></i>Encoded Monthly Service Hours (Physical DTR)
                </h6>
                <span class="badge bg-light text-secondary border">{{ $studentAssistant->logs->count() }} {{ \Illuminate\Support\Str::plural('entry', $studentAssistant->logs->count()) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Period</th>
                            <th>DTR Ref &amp; Coordinator</th>
                            <th>Hours</th>
                            <th>Scanned Log Sheet</th>
                            <th>Remarks</th>
                            <th>Encoded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studentAssistant->logs as $log)
                            @php
                                $ext = $log->dtr_file_name ? strtolower(pathinfo($log->dtr_file_name, PATHINFO_EXTENSION)) : '';
                                $isImg = in_array($ext, ['jpg', 'jpeg', 'png'], true);
                            @endphp
                            <tr>
                                <td class="fw-semibold text-nowrap">{{ $log->period_label }}</td>
                                <td>
                                    @if($log->dtr_reference)
                                        <span class="badge bg-light text-dark border font-monospace">{{ $log->dtr_reference }}</span>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                    @if($log->office_coordinator)
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            <i class="fas fa-user-check me-1"></i>{{ $log->office_coordinator }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        {{ number_format($log->hours_rendered, 1) }} hrs
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    @if($log->dtr_file_path)
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 js-preview-scan-btn"
                                                    data-preview-url="{{ route('student-assistants.logs.preview', $log->id) }}"
                                                    data-download-url="{{ route('student-assistants.logs.download', $log->id) }}"
                                                    data-file-name="{{ $log->dtr_file_name ?: 'SA Log Sheet' }}"
                                                    data-period="{{ $log->period_label }}"
                                                    data-is-image="{{ $isImg ? '1' : '0' }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#dtrScanPreviewModal">
                                                <i class="fas fa-eye"></i> Preview
                                            </button>
                                            <a href="{{ route('student-assistants.logs.download', $log->id) }}"
                                               class="btn btn-sm btn-outline-secondary py-0 px-2"
                                               title="Download {{ $log->dtr_file_name ?: 'Scanned Log Sheet' }}">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    @else
                                        <span class="badge bg-light text-muted border fw-normal">No scan</span>
                                    @endif
                                </td>
                                <td class="small text-secondary">{{ $log->remarks ?: '—' }}</td>
                                <td class="small text-muted text-nowrap">
                                    {{ $log->recorder?->name ?? 'SDAO Staff' }}
                                    <div style="font-size: 0.7rem;">{{ $log->created_at?->format('M d, Y') }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No monthly DTR logs encoded yet. Upload a scanned SA Log Sheet and encode details on the right.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 2-Step Upload & Encode Form --}}
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 mb-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold" style="color: var(--nu-blue);">
                    <i class="fas fa-file-arrow-up me-2"></i>Upload Scan &amp; Encode DTR Hours
                </h6>
            </div>
            <div class="card-body">
                <form action="{{ route('student-assistants.logs.store', $studentAssistant->id) }}"
                      method="POST"
                      enctype="multipart/form-data">
                    @csrf

                    {{-- STEP 1: Upload Scanned SA Log Sheet --}}
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="sa-step-header">
                            <span class="sa-step-badge">1</span>
                            <h6 class="sa-step-title">Upload Scanned SA Log Sheet</h6>
                        </div>

                        <label for="dtrFileInput" class="sa-upload-dropzone w-100 mb-2" id="dtrDropzone">
                            <i class="fas fa-file-pdf text-primary fs-4 mb-1 d-block"></i>
                            <div class="small fw-semibold text-dark" id="dtrDropzoneLabel">Click to attach scanned SA Log Sheet</div>
                            <div class="text-muted" style="font-size: 0.72rem;">PDF, JPG, or PNG (max 5 MB)</div>
                        </label>
                        <input type="file"
                               name="dtr_file"
                               id="dtrFileInput"
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="d-none @error('dtr_file') is-invalid @enderror">
                        @error('dtr_file')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        <div id="selectedFileControls" class="d-none mt-2">
                            <div class="d-flex align-items-center justify-content-between gap-2 bg-light border rounded-2 px-2 py-1 mb-2">
                                <span class="small text-truncate fw-medium text-dark" id="selectedFileName"></span>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" id="toggleLocalPreviewBtn">
                                        <i class="fas fa-eye"></i> Preview Selected File
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="clearLocalFileBtn" title="Remove file">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>

                            <div id="localPreviewContainer" class="sa-inline-preview-box d-none">
                                <iframe id="localPreviewPdf" class="d-none" title="Selected SA Log Sheet PDF Preview"></iframe>
                                <img id="localPreviewImg" class="d-none" alt="Selected SA Log Sheet Image Preview">
                            </div>
                        </div>
                    </div>

                    {{-- STEP 2: Encode Log Sheet Details --}}
                    <div>
                        <div class="sa-step-header">
                            <span class="sa-step-badge">2</span>
                            <h6 class="sa-step-title">Encode Log Sheet Details</h6>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label for="dtrMonthSelect" class="form-label fw-semibold small">Month</label>
                                <select name="month" id="dtrMonthSelect" class="form-select form-select-sm @error('month') is-invalid @enderror" required>
                                    @foreach($months as $num => $label)
                                        <option value="{{ $num }}" {{ (int) old('month', date('n')) === $num ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('month')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-5">
                                <label for="dtrYearInput" class="form-label fw-semibold small">Year</label>
                                <input type="number"
                                       name="year"
                                       id="dtrYearInput"
                                       min="2020"
                                       max="2100"
                                       class="form-control form-control-sm @error('year') is-invalid @enderror"
                                       value="{{ old('year', date('Y')) }}"
                                       required>
                                @error('year')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="dtrHoursInput" class="form-label fw-semibold small">Total Hours Rendered</label>
                            <div class="input-group input-group-sm">
                                <input type="number"
                                       step="0.5"
                                       min="0.5"
                                       max="300"
                                       name="hours_rendered"
                                       id="dtrHoursInput"
                                       class="form-control @error('hours_rendered') is-invalid @enderror"
                                       placeholder="e.g. 38.5"
                                       value="{{ old('hours_rendered') }}"
                                       required>
                                <span class="input-group-text">hours</span>
                                @error('hours_rendered')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Monthly target: {{ number_format($studentAssistant->monthly_quota_hours, 1) }} hours.</div>
                        </div>

                        <div class="mb-3">
                            <label for="officeCoordinatorInput" class="form-label fw-semibold small">Office Coordinator <span class="text-muted fw-normal">(Reviewed &amp; Approved by)</span></label>
                            <input type="text"
                                   name="office_coordinator"
                                   id="officeCoordinatorInput"
                                   class="form-control form-control-sm @error('office_coordinator') is-invalid @enderror"
                                   placeholder="e.g. Ms. Elena Villanueva"
                                   value="{{ old('office_coordinator') }}">
                            @error('office_coordinator')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="dtrRefInput" class="form-label fw-semibold small">DTR Reference No. <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="text"
                                   name="dtr_reference"
                                   id="dtrRefInput"
                                   class="form-control form-control-sm @error('dtr_reference') is-invalid @enderror"
                                   placeholder="e.g. DTR-2026-12-001"
                                   value="{{ old('dtr_reference') }}">
                            @error('dtr_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="dtrRemarksInput" class="form-label fw-semibold small">Remarks <span class="text-muted fw-normal">(Optional)</span></label>
                            <textarea name="remarks"
                                      id="dtrRemarksInput"
                                      rows="2"
                                      class="form-control form-control-sm @error('remarks') is-invalid @enderror"
                                      placeholder="e.g., Signed and verified by office coordinator...">{{ old('remarks') }}</textarea>
                            @error('remarks')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="fas fa-check me-1"></i> Save DTR Log &amp; Scan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('modals')
<div class="modal fade" id="dtrScanPreviewModal" tabindex="-1" aria-labelledby="dtrScanPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="dtrScanPreviewTitle" style="color: var(--nu-blue);">Scanned SA Log Sheet</h6>
                    <div class="small text-muted" id="dtrScanPreviewSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-light" style="min-height: 70vh;">
                <iframe id="modalScanPdfFrame" class="w-100 d-none" style="height: 72vh; border: 0;" title="Scanned SA Log Sheet PDF"></iframe>
                <div id="modalScanImgWrap" class="d-none text-center p-3">
                    <img id="modalScanImg" src="" alt="Scanned SA Log Sheet" class="img-fluid rounded shadow-sm" style="max-height: 68vh;">
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="modalScanDownloadBtn" class="btn btn-sm btn-primary">
                    <i class="fas fa-download me-1"></i> Download File
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    (function () {
        // 1. Live client-side preview for Step 1 file upload
        const fileInput = document.getElementById('dtrFileInput');
        const dropzone = document.getElementById('dtrDropzone');
        const dropzoneLabel = document.getElementById('dtrDropzoneLabel');
        const controls = document.getElementById('selectedFileControls');
        const fileNameEl = document.getElementById('selectedFileName');
        const toggleBtn = document.getElementById('toggleLocalPreviewBtn');
        const clearBtn = document.getElementById('clearLocalFileBtn');
        const previewBox = document.getElementById('localPreviewContainer');
        const previewPdf = document.getElementById('localPreviewPdf');
        const previewImg = document.getElementById('localPreviewImg');

        let currentObjectUrl = null;

        function revokeCurrentUrl() {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
        }

        function resetLocalFile() {
            revokeCurrentUrl();
            if (fileInput) fileInput.value = '';
            if (dropzone) dropzone.classList.remove('has-file');
            if (dropzoneLabel) dropzoneLabel.textContent = 'Click to attach scanned SA Log Sheet';
            if (controls) controls.classList.add('d-none');
            if (previewBox) previewBox.classList.add('d-none');
            if (previewPdf) { previewPdf.src = ''; previewPdf.classList.add('d-none'); }
            if (previewImg) { previewImg.src = ''; previewImg.classList.add('d-none'); }
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    resetLocalFile();
                    return;
                }

                revokeCurrentUrl();
                currentObjectUrl = URL.createObjectURL(file);

                dropzone.classList.add('has-file');
                dropzoneLabel.textContent = 'Change scanned SA Log Sheet';
                fileNameEl.textContent = file.name;
                controls.classList.remove('d-none');

                const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                if (isPdf) {
                    previewImg.classList.add('d-none');
                    previewImg.src = '';
                    previewPdf.src = currentObjectUrl;
                    previewPdf.classList.remove('d-none');
                } else {
                    previewPdf.classList.add('d-none');
                    previewPdf.src = '';
                    previewImg.src = currentObjectUrl;
                    previewImg.classList.remove('d-none');
                }

                // Auto-open preview so staff can read the log sheet while filling Step 2
                previewBox.classList.remove('d-none');
                toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Preview';
            });
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const hidden = previewBox.classList.toggle('d-none');
                toggleBtn.innerHTML = hidden
                    ? '<i class="fas fa-eye"></i> Preview Selected File'
                    : '<i class="fas fa-eye-slash"></i> Hide Preview';
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', resetLocalFile);
        }

        // 2. Saved DTR scan preview modal
        const modalEl = document.getElementById('dtrScanPreviewModal');
        const modalTitle = document.getElementById('dtrScanPreviewTitle');
        const modalSubtitle = document.getElementById('dtrScanPreviewSubtitle');
        const modalPdf = document.getElementById('modalScanPdfFrame');
        const modalImgWrap = document.getElementById('modalScanImgWrap');
        const modalImg = document.getElementById('modalScanImg');
        const modalDownload = document.getElementById('modalScanDownloadBtn');

        document.querySelectorAll('.js-preview-scan-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const previewUrl = btn.getAttribute('data-preview-url');
                const downloadUrl = btn.getAttribute('data-download-url');
                const fileName = btn.getAttribute('data-file-name');
                const period = btn.getAttribute('data-period');
                const isImage = btn.getAttribute('data-is-image') === '1';

                modalTitle.textContent = 'Scanned SA Log Sheet — ' + period;
                modalSubtitle.textContent = fileName;
                modalDownload.setAttribute('href', downloadUrl);

                if (isImage) {
                    modalPdf.classList.add('d-none');
                    modalPdf.src = '';
                    modalImg.src = previewUrl;
                    modalImgWrap.classList.remove('d-none');
                } else {
                    modalImgWrap.classList.add('d-none');
                    modalImg.src = '';
                    modalPdf.src = previewUrl;
                    modalPdf.classList.remove('d-none');
                }
            });
        });

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                modalPdf.src = '';
                modalImg.src = '';
            });
        }
    })();
</script>
@endpush
