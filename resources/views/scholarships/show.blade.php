@extends('layouts.app')

@section('page_title', 'Review Scholarship Application')
@section('page_subtitle', 'Verify applicant eligibility and record approval or disapproval decisions')

@section('page_actions')
    <a href="{{ route('scholarships.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Applications
    </a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-file-alt text-primary me-2"></i>Application Details</span>
                @if($scholarship->status === 'pending')
                    <span class="badge rounded-pill badge-soft-amber">Pending</span>
                @elseif($scholarship->status === 'approved')
                    <span class="badge rounded-pill badge-soft-green">Approved</span>
                @else
                    <span class="badge rounded-pill badge-soft-rose">Disapproved</span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">{{ $scholarship->student->name }}</h5>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="sdao-id-pill">{{ $scholarship->student->student_number }}</span>
                            <span class="small text-muted">{{ $scholarship->student->program }} &bull; Year {{ $scholarship->student->year_level }}</span>
                        </div>
                    </div>
                    <span class="badge rounded-pill {{ $scholarship->scholarship_type === 'CHED' ? 'badge-soft-navy' : 'badge-soft-green' }}">
                        {{ $scholarship->type_label }}
                    </span>
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Term Applied</div>
                        <div class="fw-semibold text-dark">{{ $scholarship->semester }} Semester, A.Y. {{ $scholarship->academic_year }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Date Filed</div>
                        <div class="fw-semibold text-dark">{{ $scholarship->created_at->format('F d, Y h:i A') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">School Email</div>
                        <div class="fw-medium text-dark">{{ $scholarship->student->email ?: 'Not on file' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Eligibility Standing</div>
                        <div class="d-flex align-items-center flex-wrap gap-1">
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
                                <span class="badge rounded-pill badge-soft-navy">
                                    <i class="fas fa-shield-check me-1"></i>Verified
                                </span>
                            @endif
                        </div>
                    </div>
                    @if($scholarship->eligibility_notes)
                    <div class="col-12">
                        <div class="text-muted mb-1">Eligibility Notes</div>
                        <div class="p-3 rounded-3 bg-light border text-dark">{{ $scholarship->eligibility_notes }}</div>
                    </div>
                    @endif
                    @if($scholarship->decided_at)
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Decision Date</div>
                        <div class="fw-semibold text-dark">{{ $scholarship->decided_at->format('F d, Y h:i A') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Turnaround Time</div>
                        <span class="badge rounded-pill badge-soft-slate">
                            <i class="fas fa-stopwatch text-primary me-1"></i>{{ $scholarship->turnaround_time }}
                        </span>
                    </div>
                    @endif
                </div>

                @if($scholarship->status === 'disapproved')
                <div class="alert alert-danger border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-times-circle fs-5 me-3 text-danger mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Reason for Disapproval</div>
                        <p class="mb-0 small">{{ $scholarship->remarks ?: 'No specific reason recorded.' }}</p>
                    </div>
                </div>
                @elseif($scholarship->status === 'pending' && $scholarship->remarks)
                <div class="alert alert-warning border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-exclamation-triangle fs-5 me-3 text-warning mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Pending Status Remarks / Action Item</div>
                        <p class="mb-0 small">{{ $scholarship->remarks }}</p>
                    </div>
                </div>
                @elseif($scholarship->status === 'approved' && $scholarship->remarks)
                <div class="alert alert-success border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-check-circle fs-5 me-3 text-success mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Approval Notes</div>
                        <p class="mb-0 small">{{ $scholarship->remarks }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-clipboard-check text-primary me-2"></i>Applicant Eligibility Check
            </div>
            <div class="card-body p-4">
                <form action="{{ route('scholarships.eligibility', $scholarship->id) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label">Eligibility Status</label>
                        <select name="eligibility_status" class="form-select @error('eligibility_status') is-invalid @enderror" required>
                            <option value="pending" {{ old('eligibility_status', $scholarship->eligibility_status ?? 'pending') === 'pending' ? 'selected' : '' }}>Pending Check</option>
                            <option value="eligible" {{ old('eligibility_status', $scholarship->eligibility_status) === 'eligible' ? 'selected' : '' }}>Eligible</option>
                            <option value="incomplete" {{ old('eligibility_status', $scholarship->eligibility_status) === 'incomplete' ? 'selected' : '' }}>Incomplete Documents</option>
                            <option value="ineligible" {{ old('eligibility_status', $scholarship->eligibility_status) === 'ineligible' ? 'selected' : '' }}>Ineligible</option>
                        </select>
                        @error('eligibility_status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-3">
                        <input type="hidden" name="eligibility_verified" value="0">
                        <input class="form-check-input" type="checkbox" value="1" id="showEligibilityVerified" name="eligibility_verified" {{ old('eligibility_verified', $scholarship->eligibility_verified) ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium text-dark" for="showEligibilityVerified">
                            Applicant eligibility requirements verified
                        </label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Eligibility Checklist Notes</label>
                        <textarea name="eligibility_notes" class="form-control @error('eligibility_notes') is-invalid @enderror" rows="3" placeholder="Record verified requirements (COR, grades, residency, income proof, etc.)...">{{ old('eligibility_notes', $scholarship->eligibility_notes) }}</textarea>
                        @error('eligibility_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="fas fa-clipboard-check"></i> Save Eligibility Check
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-gavel text-primary me-2"></i>Update Status Decision
            </div>
            <div class="card-body p-4">
                <div class="p-3 rounded-3 bg-light border small text-muted mb-3">
                    <i class="fas fa-envelope text-primary me-1"></i>
                    Updating status to <strong>Approved</strong> or <strong>Disapproved</strong> sends an email notification to the student's NU Laguna email.
                </div>

                <form action="{{ route('scholarships.update', $scholarship->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Status Decision</label>
                        <select name="status" id="statusSelect" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="pending" {{ $scholarship->status == 'pending' ? 'selected' : '' }}>Pending (Awaiting Requirement/Review)</option>
                            <option value="approved" {{ $scholarship->status == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="disapproved" {{ $scholarship->status == 'disapproved' ? 'selected' : '' }}>Disapproved</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label" id="remarksLabel">
                            Remarks / Justification <span class="text-danger" id="remarksRequiredAsterisk">*</span>
                        </label>
                        <textarea name="remarks" id="remarksTextarea" class="form-control @error('remarks') is-invalid @enderror" rows="4" placeholder="Enter reason or note (required if Pending or Disapproved)...">{{ old('remarks', $scholarship->remarks) }}</textarea>
                        <div class="form-text text-muted small" id="remarksHelp">
                            Remarks are required when marking an application Pending or Disapproved.
                        </div>
                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2">
                        <i class="fas fa-save"></i> Save &amp; Record Decision
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
