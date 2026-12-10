@extends('layouts.app')

@section('page_title', 'Drug Test Detail')
@section('page_subtitle', 'Confidential student drug testing record and result management')

@section('page_actions')
    @if($test->result === 'positive' && $test->intervention)
        <a href="{{ route('interventions.show', $test->intervention->id) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-hands-helping"></i> Manage Intervention
        </a>
    @endif
    <a href="{{ route('drug-tests.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Records
    </a>
@endsection

@section('content')
<div class="sdao-privacy-bar d-flex align-items-start gap-2 mb-3" role="note">
    <i class="fas fa-shield-alt mt-1 text-primary"></i>
    <div>
        <strong class="text-dark">RA 10173 Data Privacy Act Compliance:</strong> This record contains sensitive personal health information. Viewing, printing, or disclosing this record is restricted to authorized NU Laguna SDAO personnel.
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-file-medical me-2 text-primary"></i> Student & Test Record</span>
                @if($test->status === 'scheduled')
                    <span class="badge-soft-blue"><i class="fas fa-calendar-alt me-1"></i> Scheduled</span>
                @else
                    <span class="badge-soft-slate"><i class="fas fa-check-circle me-1"></i> Completed</span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">{{ $test->student->name }}</h5>
                        <span class="sdao-id-pill">{{ $test->student->student_number }}</span>
                        @if($test->student->program)
                            <span class="small text-muted ms-2">{{ $test->student->program }}</span>
                        @endif
                    </div>
                    <div>
                        @if($test->status === 'scheduled' || !$test->result)
                            <span class="badge-soft-amber"><i class="fas fa-clock me-1"></i> Pending Result</span>
                        @elseif($test->result === 'negative')
                            <span class="badge-soft-green"><i class="fas fa-minus-circle me-1"></i> Negative</span>
                        @else
                            <span class="badge-soft-rose"><i class="fas fa-plus-circle me-1"></i> Positive</span>
                        @endif
                    </div>
                </div>

                <dl class="row mb-0 small">
                    @if($test->scheduled_date)
                        <dt class="col-sm-4 text-muted py-2">Scheduled Date</dt>
                        <dd class="col-sm-8 fw-semibold text-dark py-2 mb-0">{{ $test->scheduled_date->format('F d, Y') }}</dd>
                    @endif

                    @if($test->test_date)
                        <dt class="col-sm-4 text-muted py-2">Date of Testing</dt>
                        <dd class="col-sm-8 fw-semibold text-dark py-2 mb-0">{{ $test->test_date->format('F d, Y') }}</dd>
                    @endif

                    <dt class="col-sm-4 text-muted py-2">Test Outcome</dt>
                    <dd class="col-sm-8 py-2 mb-0">
                        @if($test->status === 'scheduled' || !$test->result)
                            <span class="text-muted">Awaiting completion of scheduled test</span>
                        @elseif($test->result === 'negative')
                            <span class="fw-semibold text-success">Cleared (Negative)</span>
                        @else
                            <span class="fw-semibold text-danger">Flagged (Positive)</span>
                        @endif
                    </dd>

                    @if($test->result === 'positive')
                        <dt class="col-sm-4 text-muted py-2">Substance Flagged</dt>
                        <dd class="col-sm-8 fw-bold text-danger py-2 mb-0">{{ $test->substance_flagged }}</dd>
                    @endif

                    <dt class="col-sm-4 text-muted py-2">Recorded By</dt>
                    <dd class="col-sm-8 text-dark py-2 mb-0">
                        {{ $test->recordedBy->name ?? 'System' }}
                        <span class="text-muted">on {{ $test->created_at->format('M d, Y h:i A') }}</span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($test->status === 'scheduled')
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-clipboard-check me-2 text-primary"></i> Record Final Test Result</span>
                    <span class="badge-soft-amber">Action Required</span>
                </div>
                <div class="card-body p-4">
                    @if($errors->any())
                        <div class="alert alert-danger border-0 mb-3 small">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('drug-tests.record-result', $test->id) }}" method="POST">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label">Actual Date of Testing <span class="text-danger">*</span></label>
                            <input
                                type="date"
                                name="test_date"
                                class="form-control @error('test_date') is-invalid @enderror"
                                required
                                max="{{ date('Y-m-d') }}"
                                value="{{ old('test_date', date('Y-m-d')) }}"
                            >
                            @error('test_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">Test Result <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="d-flex align-items-center gap-2 border rounded-3 p-2 bg-light" for="finalNegative" style="cursor: pointer;">
                                        <input class="form-check-input mt-0" type="radio" name="result" id="finalNegative" value="negative"
                                            {{ old('result', 'negative') === 'negative' ? 'checked' : '' }}
                                            onchange="toggleFinalSubstance(false)">
                                        <span class="fw-semibold small text-success"><i class="fas fa-minus-circle me-1"></i> Negative</span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="d-flex align-items-center gap-2 border rounded-3 p-2 bg-light" for="finalPositive" style="cursor: pointer;">
                                        <input class="form-check-input mt-0" type="radio" name="result" id="finalPositive" value="positive"
                                            {{ old('result') === 'positive' ? 'checked' : '' }}
                                            onchange="toggleFinalSubstance(true)">
                                        <span class="fw-semibold small text-danger"><i class="fas fa-plus-circle me-1"></i> Positive</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4" id="finalSubstanceContainer" style="{{ old('result') === 'positive' ? 'display:block' : 'display:none' }}">
                            <label class="form-label text-danger">Substance Flagged <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="substance_flagged"
                                id="finalSubstanceInput"
                                class="form-control border-danger @error('substance_flagged') is-invalid @enderror"
                                placeholder="e.g. THC, Methamphetamine"
                                value="{{ old('substance_flagged') }}"
                                maxlength="255"
                            >
                            @error('substance_flagged')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-danger mt-2">
                                <i class="fas fa-exclamation-triangle me-1"></i> Marking this test as positive will automatically initiate a 6-month mandatory intervention program.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Save Final Result
                        </button>
                    </form>
                </div>
            </div>
        @elseif($test->result === 'positive' && $test->intervention)
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-hands-helping me-2 text-primary"></i> Linked Intervention Program</span>
                    @if($test->intervention->status === 'ongoing')
                        <span class="badge-soft-amber">Ongoing</span>
                    @elseif($test->intervention->status === 'completed')
                        <span class="badge-soft-green">Completed</span>
                    @else
                        <span class="badge-soft-slate">Dropped</span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">
                        This positive result automatically triggered a 6-month mandatory counseling and intervention program under SDAO monitoring.
                    </p>
                    <dl class="row small mb-4">
                        <dt class="col-5 text-muted py-1">Start Date</dt>
                        <dd class="col-7 fw-semibold text-dark py-1 mb-0">{{ \Carbon\Carbon::parse($test->intervention->start_date)->format('F d, Y') }}</dd>
                        <dt class="col-5 text-muted py-1">Expected End</dt>
                        <dd class="col-7 fw-semibold text-dark py-1 mb-0">{{ \Carbon\Carbon::parse($test->intervention->end_date)->format('F d, Y') }}</dd>
                    </dl>
                    <a href="{{ route('interventions.show', $test->intervention->id) }}" class="btn btn-primary w-100">
                        <i class="fas fa-arrow-right"></i> Manage Intervention Program
                    </a>
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-header">
                    <span><i class="fas fa-check-circle me-2 text-success"></i> Clearance Summary</span>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">
                        This student completed the scheduled drug test with a <strong>Negative</strong> result. No mandatory intervention program is required.
                    </p>
                    <div class="p-3 bg-light rounded-3 small text-secondary">
                        <i class="fas fa-lock me-1 text-primary"></i>
                        Record archived under NU Laguna SDAO confidentiality controls (RA 10173).
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@if($test->status === 'scheduled')
@push('scripts')
<script>
    function toggleFinalSubstance(isPositive) {
        const container = document.getElementById('finalSubstanceContainer');
        const input = document.getElementById('finalSubstanceInput');
        if (isPositive) {
            container.style.display = 'block';
            input.required = true;
        } else {
            container.style.display = 'none';
            input.required = false;
            input.value = '';
        }
    }
</script>
@endpush
@endif
@endsection
