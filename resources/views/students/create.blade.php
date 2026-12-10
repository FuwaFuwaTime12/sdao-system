@extends('layouts.app')

@section('page_title', 'Add New Student')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="mb-3">
            <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Student List
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-user-plus me-2 text-primary"></i>Register New Student</h5>
            </div>
            <div class="card-body p-4">

                {{-- Validation Errors --}}
                @if($errors->any())
                    <div class="alert alert-danger border-0 mb-4">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="alert alert-info border-0 py-2 small mb-4">
                    <i class="fas fa-info-circle me-1"></i>
                    <strong>Note:</strong> Student ID numbers must be unique. Students may share the same name, but the ID number must be different for each individual.
                </div>

                <form action="{{ route('students.store') }}" method="POST">
                    @csrf

                    <div class="row g-3">
                        {{-- Student Number --}}
                        <div class="col-12">
                            <label class="form-label fw-bold">Student ID Number <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="student_number"
                                class="form-control @error('student_number') is-invalid @enderror"
                                placeholder="e.g. 2024-1022571"
                                value="{{ old('student_number') }}"
                                required
                                maxlength="30"
                            >
                            @error('student_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">Format: YYYY-NNNNNNN (e.g. 2024-1022571) — must be unique across the system.</div>
                        </div>

                        {{-- First Name --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold">First Name <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="first_name"
                                class="form-control @error('first_name') is-invalid @enderror"
                                placeholder="e.g. Juan"
                                value="{{ old('first_name') }}"
                                required
                                maxlength="100"
                            >
                            @error('first_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Last Name --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Last Name <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="last_name"
                                class="form-control @error('last_name') is-invalid @enderror"
                                placeholder="e.g. Dela Cruz"
                                value="{{ old('last_name') }}"
                                required
                                maxlength="100"
                            >
                            @error('last_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted">Students may share the same name — uniqueness is based on ID number, not name.</div>
                        </div>

                        {{-- Email --}}
                        <div class="col-12">
                            <label class="form-label fw-bold">Email Address <span class="text-danger">*</span></label>
                            <input
                                type="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                placeholder="e.g. boocdwp@students.nu-laguna.edu.ph"
                                value="{{ old('email') }}"
                                required
                                maxlength="191"
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Program --}}
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Program <span class="text-danger">*</span></label>
                            <select name="program" class="form-select @error('program') is-invalid @enderror" required>
                                <option value="">-- Select Program --</option>
                                @foreach([
                                    'BS Computer Science',
                                    'BS Information Technology',
                                    'BS Nursing',
                                    'BS Accountancy',
                                    'BS Psychology',
                                    'BS Business Administration',
                                    'BSED',
                                    'BEED',
                                ] as $program)
                                    <option value="{{ $program }}" {{ old('program') === $program ? 'selected' : '' }}>{{ $program }}</option>
                                @endforeach
                            </select>
                            @error('program')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Year Level --}}
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Year Level <span class="text-danger">*</span></label>
                            <select name="year_level" class="form-select @error('year_level') is-invalid @enderror" required>
                                <option value="">--</option>
                                @foreach([1, 2, 3, 4, 5] as $year)
                                    <option value="{{ $year }}" {{ old('year_level') == $year ? 'selected' : '' }}>Year {{ $year }}</option>
                                @endforeach
                            </select>
                            @error('year_level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('documents.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary fw-bold">
                            <i class="fas fa-user-plus me-1"></i> Add Student
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
