@extends('layouts.app')

@section('page_title', 'Register Student Assistant')
@section('page_subtitle', 'Assign an NU Laguna student to an office with monthly and term service hour quotas')

@section('page_actions')
    <a href="{{ route('student-assistants.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Roster
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0" style="overflow: visible;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold" style="color: var(--nu-blue);">New Student Assistant Assignment</h5>
                <span class="badge bg-light text-secondary border">Staff-Only Module</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('student-assistants.store') }}" method="POST" novalidate>
                    @csrf

                    @include('partials.student-combobox', [
                        'students' => $students,
                        'label' => 'Select Student',
                        'labelClass' => 'form-label fw-semibold',
                        'inputId' => 'saStudentSearch',
                    ])

                    <div class="mb-3">
                        <label for="assignedOfficeSelect" class="form-label fw-semibold">Assigned Office / Department</label>
                        <select name="assigned_office"
                                id="assignedOfficeSelect"
                                class="form-select @error('assigned_office') is-invalid @enderror"
                                required>
                            <option value="">-- Select Assigned Office --</option>
                            @foreach($offices as $office)
                                <option value="{{ $office }}" {{ old('assigned_office') === $office ? 'selected' : '' }}>{{ $office }}</option>
                            @endforeach
                        </select>
                        @error('assigned_office')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="monthlyQuotaInput" class="form-label fw-semibold">Monthly Quota Hours</label>
                            <div class="input-group">
                                <input type="number"
                                       step="0.5"
                                       min="1"
                                       max="250"
                                       name="monthly_quota_hours"
                                       id="monthlyQuotaInput"
                                       class="form-control @error('monthly_quota_hours') is-invalid @enderror"
                                       value="{{ old('monthly_quota_hours', 40) }}"
                                       required>
                                <span class="input-group-text">hrs / mo</span>
                                @error('monthly_quota_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="termQuotaInput" class="form-label fw-semibold">Term Quota Hours</label>
                            <div class="input-group">
                                <input type="number"
                                       step="0.5"
                                       min="1"
                                       max="1000"
                                       name="term_quota_hours"
                                       id="termQuotaInput"
                                       class="form-control @error('term_quota_hours') is-invalid @enderror"
                                       value="{{ old('term_quota_hours', 160) }}"
                                       required>
                                <span class="input-group-text">hrs / term</span>
                                @error('term_quota_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="startDateInput" class="form-label fw-semibold">Start Date</label>
                            <input type="date"
                                   name="start_date"
                                   id="startDateInput"
                                   class="form-control @error('start_date') is-invalid @enderror"
                                   value="{{ old('start_date', date('Y-m-d')) }}"
                                   required>
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="statusSelect" class="form-label fw-semibold">Assignment Status</label>
                            <select name="status" id="statusSelect" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="remarksInput" class="form-label fw-semibold">Assignment Notes / Remarks <span class="text-muted fw-normal">(Optional)</span></label>
                        <textarea name="remarks"
                                  id="remarksInput"
                                  rows="3"
                                  class="form-control @error('remarks') is-invalid @enderror"
                                  placeholder="e.g., Front-desk document support, morning shift schedule...">{{ old('remarks') }}</textarea>
                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('student-assistants.index') }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-1"></i> Save SA Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
