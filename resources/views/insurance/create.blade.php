@extends('layouts.app')

@section('page_title', 'Record Insurance Claim')
@section('page_subtitle', 'File a new student insurance claim with incident date and supporting details')

@section('page_actions')
    <a href="{{ route('insurance.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Claims
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card" style="overflow: visible;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-shield-heart text-primary me-2"></i>Insurance Claim Details</span>
                <span class="badge rounded-pill badge-soft-navy">Student Coverage</span>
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

                <form action="{{ route('insurance.store') }}" method="POST">
                    @csrf

                    <div class="mb-4">
                        <div class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                            Claimant Information
                        </div>

                        @include('partials.student-combobox', [
                            'students' => $students,
                            'label' => 'Student',
                            'labelClass' => 'form-label',
                            'inputId' => 'insuranceStudentSearch',
                        ])
                    </div>

                    <hr class="my-4">

                    <div class="mb-4">
                        <div class="text-uppercase text-muted fw-bold mb-3" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                            Incident Details
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Incident Date</label>
                            <input
                                type="date"
                                name="incident_date"
                                class="form-control @error('incident_date') is-invalid @enderror"
                                required
                                max="{{ date('Y-m-d') }}"
                                value="{{ old('incident_date') }}"
                            >
                            @error('incident_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted small">
                                <i class="fas fa-info-circle me-1"></i>Incident date cannot be a future date.
                            </div>
                        </div>

                        <div class="mb-0">
                            <label class="form-label">Incident Description</label>
                            <textarea
                                name="incident_description"
                                class="form-control @error('incident_description') is-invalid @enderror"
                                rows="5"
                                placeholder="Provide full details of the incident, location, and medical or support notes..."
                                required
                                maxlength="5000"
                            >{{ old('incident_description') }}</textarea>
                            @error('incident_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('insurance.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check"></i> Record Claim
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
