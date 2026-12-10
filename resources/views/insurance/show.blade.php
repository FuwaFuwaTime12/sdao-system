@extends('layouts.app')

@section('page_title', 'Review Insurance Claim')
@section('page_subtitle', 'Inspect incident details and record claim approval or disapproval decisions')

@section('page_actions')
    <a href="{{ route('insurance.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Claims
    </a>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-file-medical text-primary me-2"></i>Claim Details</span>
                @if($claim->status === 'pending')
                    <span class="badge rounded-pill badge-soft-amber">Pending</span>
                @elseif($claim->status === 'approved')
                    <span class="badge rounded-pill badge-soft-green">Approved</span>
                @else
                    <span class="badge rounded-pill badge-soft-rose">Disapproved</span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="pb-3 mb-3 border-bottom">
                    <h5 class="fw-bold text-dark mb-1">{{ $claim->student->name }}</h5>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="sdao-id-pill">{{ $claim->student->student_number }}</span>
                        @if($claim->student->program)
                            <span class="small text-muted">{{ $claim->student->program }} &bull; Year {{ $claim->student->year_level }}</span>
                        @endif
                    </div>
                </div>

                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Incident Date</div>
                        <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($claim->incident_date)->format('F d, Y') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Date Filed</div>
                        <div class="fw-semibold text-dark">{{ $claim->created_at->format('F d, Y h:i A') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">School Email</div>
                        <div class="fw-medium text-dark">{{ $claim->student->email ?: 'Not on file' }}</div>
                    </div>
                    @if($claim->decided_at)
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Decision Date</div>
                        <div class="fw-semibold text-dark">{{ $claim->decided_at->format('F d, Y h:i A') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted mb-1">Turnaround Time</div>
                        <span class="badge rounded-pill badge-soft-slate">
                            <i class="fas fa-stopwatch text-primary me-1"></i>{{ $claim->turnaround_time }}
                        </span>
                    </div>
                    @endif
                    <div class="col-12">
                        <div class="text-muted mb-1">Incident Description</div>
                        <div class="p-3 bg-light rounded-3 border text-dark">
                            {{ $claim->incident_description }}
                        </div>
                    </div>
                </div>

                @if($claim->status === 'disapproved')
                <div class="alert alert-danger border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-times-circle fs-5 me-3 text-danger mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Reason for Disapproval</div>
                        <p class="mb-0 small">{{ $claim->remarks ?: 'No specific reason recorded.' }}</p>
                    </div>
                </div>
                @elseif($claim->status === 'pending' && $claim->remarks)
                <div class="alert alert-warning border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-exclamation-triangle fs-5 me-3 text-warning mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Pending Status Remarks / Action Item</div>
                        <p class="mb-0 small">{{ $claim->remarks }}</p>
                    </div>
                </div>
                @elseif($claim->status === 'approved' && $claim->remarks)
                <div class="alert alert-success border-0 d-flex align-items-start mt-4 mb-0" role="alert">
                    <i class="fas fa-check-circle fs-5 me-3 text-success mt-1"></i>
                    <div>
                        <div class="fw-bold small mb-1">Approval Notes</div>
                        <p class="mb-0 small">{{ $claim->remarks }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-gavel text-primary me-2"></i>Update Claim Status
            </div>
            <div class="card-body p-4">
                <div class="p-3 rounded-3 bg-light border small text-muted mb-3">
                    <i class="fas fa-envelope text-primary me-1"></i>
                    Updating status to <strong>Approved</strong> or <strong>Disapproved</strong> sends an email notification to the student's NU Laguna email.
                </div>

                <form action="{{ route('insurance.update', $claim->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Status Decision</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="pending" {{ $claim->status == 'pending' ? 'selected' : '' }}>Pending (Awaiting Investigation/Review)</option>
                            <option value="approved" {{ $claim->status == 'approved' ? 'selected' : '' }}>Approved</option>
                            <option value="disapproved" {{ $claim->status == 'disapproved' ? 'selected' : '' }}>Disapproved</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            Remarks / Justification <span class="text-danger">*</span>
                        </label>
                        <textarea name="remarks" class="form-control @error('remarks') is-invalid @enderror" rows="4" placeholder="Enter reason or note (required if Pending or Disapproved)...">{{ old('remarks', $claim->remarks) }}</textarea>
                        <div class="form-text text-muted small">
                            Remarks are required when marking a claim Pending or Disapproved.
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
