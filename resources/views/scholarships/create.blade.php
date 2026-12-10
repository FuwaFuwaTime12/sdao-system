@extends('layouts.app')

@section('page_title', 'Record Scholarship Application')
@section('page_subtitle', 'Log a new CHED or Iskolar ni Rizal (INR) external scholarship application')

@section('page_actions')
    <a href="{{ route('scholarships.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Applications
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card" style="overflow: visible;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-graduation-cap text-primary me-2"></i>Application Details</span>
                <span class="badge rounded-pill badge-soft-navy">CHED / INR</span>
            </div>
            <div class="card-body p-4">
                @if($errors->any())
                    <div class="alert alert-danger border-0 mb-4">
                        <div class="fw-semibold small mb-1">Please fix the following before submitting:</div>
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('scholarships.store') }}" method="POST">
                    @csrf

                    <div class="mb-4">
                        <div class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                            Student &amp; Program Information
                        </div>

                        @include('partials.student-combobox', [
                            'students' => $students,
                            'label' => 'Student',
                            'labelClass' => 'form-label',
                            'inputId' => 'scholarshipStudentSearch',
                        ])

                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="form-label">Scholarship Type</label>
                                <select name="scholarship_type" class="form-select" required>
                                    <option value="CHED" {{ old('scholarship_type') == 'CHED' ? 'selected' : '' }}>CHED</option>
                                    <option value="INR" {{ in_array(old('scholarship_type'), ['INR', 'Iskolar_ni_Rizal'], true) ? 'selected' : '' }}>Iskolar ni Rizal (INR)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Semester</label>
                                <select name="semester" class="form-select" required>
                                    <option value="1st" {{ old('semester') == '1st' ? 'selected' : '' }}>1st Semester</option>
                                    <option value="2nd" {{ old('semester') == '2nd' ? 'selected' : '' }}>2nd Semester</option>
                                    <option value="Summer" {{ old('semester') == 'Summer' ? 'selected' : '' }}>Summer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Academic Year</label>
                                <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year', '2026-2027') }}" placeholder="e.g. 2026-2027" required>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="mb-4">
                        <div class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                            Initial Applicant Eligibility Check <span class="text-muted fw-normal text-none">(Optional)</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Eligibility Status</label>
                                <select name="eligibility_status" class="form-select">
                                    <option value="pending" {{ old('eligibility_status', 'pending') == 'pending' ? 'selected' : '' }}>Pending Check</option>
                                    <option value="eligible" {{ old('eligibility_status') == 'eligible' ? 'selected' : '' }}>Eligible</option>
                                    <option value="incomplete" {{ old('eligibility_status') == 'incomplete' ? 'selected' : '' }}>Incomplete Documents</option>
                                    <option value="ineligible" {{ old('eligibility_status') == 'ineligible' ? 'selected' : '' }}>Ineligible</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input type="hidden" name="eligibility_verified" value="0">
                                    <input class="form-check-input" type="checkbox" value="1" id="eligibilityVerifiedCheck" name="eligibility_verified" {{ old('eligibility_verified') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-medium text-dark" for="eligibilityVerifiedCheck">
                                        Initial eligibility requirements verified
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Eligibility Notes</label>
                                <textarea name="eligibility_notes" class="form-control" rows="2" placeholder="Optional notes on submitted documents, GPA, or residency proof...">{{ old('eligibility_notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('scholarships.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check"></i> Record Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
