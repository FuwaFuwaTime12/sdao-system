@extends('layouts.app')

@section('page_title', 'Enroll UAEB Scholar')
@section('page_subtitle', 'Assign an eligible NU Laguna student to a UAEB scholarship track')

@section('page_actions')
    <a href="{{ route('uaeb.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to UAEB Scholars
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0" style="overflow: visible;">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold" style="color: var(--nu-blue);">Enroll New UAEB Scholar</h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('uaeb.store') }}" method="POST" novalidate>
                    @csrf

                    @include('partials.student-combobox', [
                        'students' => $students,
                        'label' => 'Select Student',
                        'labelClass' => 'form-label fw-semibold',
                        'inputId' => 'uaebStudentSearch',
                    ])

                    <div class="mb-3">
                        <label for="scholarshipCategorySelect" class="form-label fw-semibold">Scholarship Category</label>
                        <select name="scholarship_category" id="scholarshipCategorySelect" class="form-select" required>
                            <option value="Academic Excellence" {{ old('scholarship_category') === 'Academic Excellence' ? 'selected' : '' }}>Academic Excellence</option>
                            <option value="Deans List Scholar" {{ old('scholarship_category') === 'Deans List Scholar' ? 'selected' : '' }}>Dean's List Scholar</option>
                            <option value="Leadership Scholar" {{ old('scholarship_category') === 'Leadership Scholar' ? 'selected' : '' }}>Leadership Scholar</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="yearGrantedInput" class="form-label fw-semibold">Year Granted</label>
                        <input type="text" name="year_granted" id="yearGrantedInput" class="form-control" value="{{ old('year_granted', date('Y')) }}" required>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('uaeb.index') }}" class="btn btn-light border">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-1"></i> Enroll Scholar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
