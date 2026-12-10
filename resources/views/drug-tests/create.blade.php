@extends('layouts.app')

@section('page_title', 'Schedule or Record Drug Test')
@section('page_subtitle', 'Encode an upcoming student drug test schedule or log a completed test result')

@section('page_actions')
    <a href="{{ route('drug-tests.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Records
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="sdao-privacy-bar d-flex align-items-start gap-2 mb-3" role="note">
            <i class="fas fa-shield-alt mt-1 text-primary"></i>
            <div>
                <strong class="text-dark">RA 10173 Confidentiality Notice:</strong> All drug testing schedules and results encoded in SDAOne are protected sensitive personal data restricted to authorized NU Laguna SDAO personnel.
            </div>
        </div>

        <div class="card" style="overflow: visible;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-vial me-2 text-primary"></i> Drug Test Entry Details</span>
                <span class="badge-soft-navy">Confidential</span>
            </div>
            <div class="card-body p-4">
                @if($errors->any())
                    <div class="alert alert-danger border-0 mb-4 small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('drug-tests.store') }}" method="POST" id="drugTestForm">
                    @csrf

                    <div class="mb-4">
                        @include('partials.student-combobox', [
                            'students' => $students,
                            'label' => 'Student',
                            'labelClass' => 'form-label',
                            'inputId' => 'drugTestStudentSearch',
                        ])
                    </div>

                    @php
                        $selectedMode = old('status', 'completed');
                    @endphp
                    <div class="mb-4">
                        <label class="form-label d-block">Entry Type</label>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="d-flex align-items-start gap-2 border rounded-3 p-3 bg-light h-100" for="modeScheduled" style="cursor: pointer;">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="status" id="modeScheduled" value="scheduled"
                                        {{ $selectedMode === 'scheduled' ? 'checked' : '' }}
                                        onchange="toggleEntryMode('scheduled')">
                                    <span>
                                        <span class="fw-semibold text-dark d-block">
                                            <i class="fas fa-calendar-plus me-1 text-primary"></i> Schedule Upcoming Test
                                        </span>
                                        <span class="small text-muted">Set an upcoming testing date and record results later.</span>
                                    </span>
                                </label>
                            </div>
                            <div class="col-sm-6">
                                <label class="d-flex align-items-start gap-2 border rounded-3 p-3 bg-light h-100" for="modeCompleted" style="cursor: pointer;">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="status" id="modeCompleted" value="completed"
                                        {{ $selectedMode !== 'scheduled' ? 'checked' : '' }}
                                        onchange="toggleEntryMode('completed')">
                                    <span>
                                        <span class="fw-semibold text-dark d-block">
                                            <i class="fas fa-clipboard-check me-1 text-primary"></i> Record Completed Result
                                        </span>
                                        <span class="small text-muted">Encode a completed drug test result immediately.</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4 opacity-25">

                    {{-- Schedule Section --}}
                    <div id="scheduleSection" style="{{ $selectedMode === 'scheduled' ? 'display:block' : 'display:none' }}">
                        <div class="mb-4">
                            <label class="form-label">Scheduled Test Date <span class="text-danger">*</span></label>
                            <input
                                type="date"
                                name="scheduled_date"
                                id="scheduledDateInput"
                                class="form-control @error('scheduled_date') is-invalid @enderror"
                                min="{{ date('Y-m-d') }}"
                                value="{{ old('scheduled_date', date('Y-m-d')) }}"
                            >
                            @error('scheduled_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">
                                <i class="fas fa-info-circle me-1"></i> Scheduled date can be today or a future date.
                            </div>
                        </div>
                    </div>

                    {{-- Completed Result Section --}}
                    <div id="completedSection" style="{{ $selectedMode !== 'scheduled' ? 'display:block' : 'display:none' }}">
                        <div class="mb-4">
                            <label class="form-label">Date of Testing <span class="text-danger">*</span></label>
                            <input
                                type="date"
                                name="test_date"
                                id="testDateInput"
                                class="form-control @error('test_date') is-invalid @enderror"
                                max="{{ date('Y-m-d') }}"
                                value="{{ old('test_date', date('Y-m-d')) }}"
                            >
                            @error('test_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">
                                <i class="fas fa-info-circle me-1"></i> Completed test date cannot be in the future.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label d-block">Test Result <span class="text-danger">*</span></label>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="d-flex align-items-center gap-2 border rounded-3 p-3 bg-light" for="resultNegative" style="cursor: pointer;">
                                        <input class="form-check-input mt-0" type="radio" name="result" id="resultNegative" value="negative"
                                            {{ old('result', 'negative') === 'negative' ? 'checked' : '' }}
                                            onchange="toggleSubstance(false)">
                                        <span class="fw-semibold text-success">
                                            <i class="fas fa-minus-circle me-1"></i> Negative
                                        </span>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <label class="d-flex align-items-center gap-2 border rounded-3 p-3 bg-light" for="resultPositive" style="cursor: pointer;">
                                        <input class="form-check-input mt-0" type="radio" name="result" id="resultPositive" value="positive"
                                            {{ old('result') === 'positive' ? 'checked' : '' }}
                                            onchange="toggleSubstance(true)">
                                        <span class="fw-semibold text-danger">
                                            <i class="fas fa-plus-circle me-1"></i> Positive
                                        </span>
                                    </label>
                                </div>
                            </div>
                            @error('result')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4" id="substanceContainer" style="{{ old('result') === 'positive' ? 'display:block' : 'display:none' }}">
                            <label class="form-label text-danger">Substance Flagged <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="substance_flagged"
                                id="substanceInput"
                                class="form-control border-danger @error('substance_flagged') is-invalid @enderror"
                                placeholder="e.g. THC, Methamphetamine"
                                value="{{ old('substance_flagged') }}"
                                maxlength="255"
                            >
                            @error('substance_flagged')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-danger mt-2">
                                <i class="fas fa-exclamation-triangle me-1"></i> Recording a positive result will automatically initiate a 6-month mandatory intervention record for this student.
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('drug-tests.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="submitBtn">Save Record</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleSubstance(isPositive) {
        const container = document.getElementById('substanceContainer');
        const input = document.getElementById('substanceInput');
        if (isPositive) {
            container.style.display = 'block';
            input.required = true;
        } else {
            container.style.display = 'none';
            input.required = false;
            input.value = '';
        }
    }

    function toggleEntryMode(mode) {
        const scheduleSection = document.getElementById('scheduleSection');
        const completedSection = document.getElementById('completedSection');
        const scheduledDateInput = document.getElementById('scheduledDateInput');
        const testDateInput = document.getElementById('testDateInput');
        const resultNegative = document.getElementById('resultNegative');
        const resultPositive = document.getElementById('resultPositive');
        const substanceInput = document.getElementById('substanceInput');
        const submitBtn = document.getElementById('submitBtn');

        if (mode === 'scheduled') {
            scheduleSection.style.display = 'block';
            completedSection.style.display = 'none';
            scheduledDateInput.disabled = false;
            scheduledDateInput.required = true;
            testDateInput.disabled = true;
            testDateInput.required = false;
            resultNegative.disabled = true;
            resultPositive.disabled = true;
            substanceInput.disabled = true;
            substanceInput.required = false;
            submitBtn.textContent = 'Save Schedule';
        } else {
            scheduleSection.style.display = 'none';
            completedSection.style.display = 'block';
            scheduledDateInput.disabled = true;
            scheduledDateInput.required = false;
            testDateInput.disabled = false;
            testDateInput.required = true;
            resultNegative.disabled = false;
            resultPositive.disabled = false;
            substanceInput.disabled = false;
            toggleSubstance(resultPositive.checked);
            submitBtn.textContent = 'Save Record';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const initialMode = document.getElementById('modeScheduled').checked ? 'scheduled' : 'completed';
        toggleEntryMode(initialMode);
    });
</script>
@endpush
@endsection
