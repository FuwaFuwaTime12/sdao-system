@extends('layouts.app')

@section('page_title', 'Intervention Details')
@section('page_subtitle', 'Track 6-month mandatory counseling progress, activity logs, and completion status')

@section('page_actions')
    @if($intervention->drugTest)
        <a href="{{ route('drug-tests.show', $intervention->drugTest->id) }}" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-vial"></i> View Linked Test
        </a>
    @endif
    <a href="{{ route('interventions.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Back to Interventions
    </a>
@endsection

@section('content')
<div class="sdao-privacy-bar d-flex align-items-start gap-2 mb-3" role="note">
    <i class="fas fa-shield-alt mt-1 text-primary"></i>
    <div>
        <strong class="text-dark">RA 10173 Data Privacy Act Compliance:</strong> This 6-month mandatory intervention file and its counseling activity logs are strictly confidential sensitive personal information for authorized NU Laguna SDAO personnel only.
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-user-shield me-2 text-primary"></i> Intervention Program Overview</span>
                @if($intervention->status === 'ongoing')
                    <span class="badge-soft-amber">Ongoing</span>
                @elseif($intervention->status === 'completed')
                    <span class="badge-soft-green">Completed</span>
                @else
                    <span class="badge-soft-slate">Dropped</span>
                @endif
            </div>
            <div class="card-body p-4">
                <div class="pb-3 mb-4 border-bottom">
                    <h5 class="fw-bold text-dark mb-1">{{ $intervention->student->name }}</h5>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="sdao-id-pill">{{ $intervention->student->student_number }}</span>
                        <span class="small text-muted">Program Duration: 6 Months Mandatory</span>
                    </div>
                </div>

                @php
                    $start = \Carbon\Carbon::parse($intervention->intervention_start_date);
                    $end = \Carbon\Carbon::parse($intervention->intervention_end_date);
                    $now = now();
                    $totalDays = max(1, $start->diffInDays($end));
                    $elapsedDays = $start->diffInDays($now < $end ? $now : $end);
                    if($start > $now) $elapsedDays = 0;

                    $percentage = min(100, round(($elapsedDays / $totalDays) * 100));
                    $barColor = $percentage < 50 ? 'bg-danger' : ($percentage < 90 ? 'bg-warning' : 'bg-success');
                    $isCompleted = $percentage >= 100;
                @endphp

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-dark">Timeline Progress</span>
                    <span class="small fw-bold text-primary">{{ $percentage }}%</span>
                </div>
                <div class="progress mb-2" style="height: 12px; border-radius: 999px; background-color: #f1f5f9;">
                    <div class="progress-bar {{ $barColor }}" role="progressbar"
                         style="width: {{ $percentage }}%; border-radius: 999px;"
                         aria-valuenow="{{ $percentage }}" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
                <div class="d-flex justify-content-between text-muted small fw-medium mb-3">
                    <span>Start: {{ $start->format('M d, Y') }}</span>
                    <span>End: {{ $end->format('M d, Y') }}</span>
                </div>

                @if(!$isCompleted && $intervention->status !== 'completed')
                    <div class="p-2 px-3 rounded-3 bg-light border small text-secondary mb-3">
                        <i class="fas fa-clock me-1 text-warning"></i>
                        <strong>Progress not yet complete.</strong> "Completed Successfully" unlocks once the end date (<strong>{{ $end->format('M d, Y') }}</strong>) has been reached.
                    </div>
                @endif

                <hr class="my-4 opacity-25">

                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted py-1">Linked Drug Test</dt>
                    <dd class="col-sm-8 text-dark py-1 mb-0">
                        @if($intervention->drugTest)
                            Positive for <strong class="text-danger">{{ $intervention->drugTest->substance_flagged }}</strong>
                            on {{ $intervention->drugTest->test_date ? \Carbon\Carbon::parse($intervention->drugTest->test_date)->format('F d, Y') : 'N/A' }}
                        @else
                            <span class="text-muted">No linked drug test record.</span>
                        @endif
                    </dd>
                </dl>

                @if($intervention->notes)
                    <hr class="my-4 opacity-25">
                    <div class="small fw-semibold text-dark mb-2">Program Notes</div>
                    <div class="p-3 bg-light rounded-3 small text-secondary">
                        {{ $intervention->notes }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Structured 6-Month Intervention Activity Timeline --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-stream me-2 text-primary"></i> 6-Month Intervention Activity Timeline</span>
                <span class="badge-soft-navy">{{ $intervention->activities->count() }} Logged</span>
            </div>
            <div class="card-body p-4">
                @forelse($intervention->activities as $activity)
                    <div class="p-3 mb-3 rounded-3 bg-white" style="border: 1px solid #e2e8f0;">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <div class="fw-semibold text-dark">{{ $activity->activity_title }}</div>
                                <div class="small text-muted">
                                    <i class="far fa-calendar me-1"></i>
                                    {{ $activity->activity_date ? $activity->activity_date->format('F d, Y') : 'N/A' }}
                                </div>
                            </div>
                            <div>
                                @if($activity->status === 'completed')
                                    <span class="badge-soft-green">Completed</span>
                                @elseif($activity->status === 'missed')
                                    <span class="badge-soft-rose">Missed</span>
                                @else
                                    <span class="badge-soft-blue">Scheduled</span>
                                @endif
                            </div>
                        </div>
                        @if($activity->notes)
                            <div class="small text-secondary bg-light rounded-3 p-2 mt-2">
                                {{ $activity->notes }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-clipboard-list fa-2x mb-2 opacity-50"></i>
                        <p class="mb-1 fw-medium">No counseling or check-in activities logged yet.</p>
                        <small>Use the form on the right to record mandatory monthly counseling sessions and check-ins.</small>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        {{-- Log Intervention Activity Form --}}
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-plus-circle me-2 text-primary"></i> Log Intervention Activity</span>
            </div>
            <div class="card-body p-4">
                @if($errors->hasAny(['activity_date', 'activity_title', 'notes']))
                    <div class="alert alert-danger border-0 py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach(['activity_date', 'activity_title', 'notes'] as $field)
                                @foreach($errors->get($field) as $msg)
                                    <li>{{ $msg }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('interventions.activities.store', $intervention->id) }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Activity Date <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            name="activity_date"
                            class="form-control @error('activity_date') is-invalid @enderror"
                            required
                            value="{{ old('activity_date', date('Y-m-d')) }}"
                        >
                        @error('activity_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Activity Title <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="activity_title"
                            class="form-control @error('activity_title') is-invalid @enderror"
                            required
                            maxlength="255"
                            placeholder="e.g. Month 1 Counseling Session, Guidance Check-In"
                            value="{{ old('activity_title') }}"
                        >
                        @error('activity_title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Activity Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="completed" {{ old('status', 'completed') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="scheduled" {{ old('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="missed" {{ old('status') === 'missed' ? 'selected' : '' }}>Missed</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Session Notes</label>
                        <textarea name="notes" class="form-control" rows="3" maxlength="1000" placeholder="Confidential counseling observations, attendance remarks, or next steps...">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-check"></i> Log Activity
                    </button>
                </form>
            </div>
        </div>

        {{-- Update Overall Program Status --}}
        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-sliders-h me-2 text-primary"></i> Update Program Status</span>
            </div>
            <div class="card-body p-4">
                @if($errors->has('status'))
                    <div class="alert alert-danger border-0 py-2 small">
                        <i class="fas fa-ban me-1"></i> {{ $errors->first('status') }}
                    </div>
                @endif

                <form action="{{ route('interventions.update', $intervention->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Program Status</label>
                        <select name="status" id="statusSelect" class="form-select" required>
                            <option value="ongoing" {{ (old('status', $intervention->status) === 'ongoing') ? 'selected' : '' }}>Ongoing</option>
                            <option value="completed"
                                id="completedOption"
                                {{ (old('status', $intervention->status) === 'completed') ? 'selected' : '' }}
                                {{ !$isCompleted && $intervention->status !== 'completed' ? 'disabled' : '' }}>
                                Completed Successfully
                                @if(!$isCompleted && $intervention->status !== 'completed')
                                    (Unavailable — {{ $percentage }}% complete)
                                @endif
                            </option>
                            <option value="dropped" {{ (old('status', $intervention->status) === 'dropped') ? 'selected' : '' }}>Dropped / Terminated</option>
                        </select>

                        @if(!$isCompleted && $intervention->status !== 'completed')
                            <div class="form-text text-warning fw-semibold mt-1">
                                <i class="fas fa-lock me-1"></i>
                                "Completed" is locked until 100% progress is reached.
                            </div>
                        @endif
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Final Notes / Remarks</label>
                        <textarea name="notes" class="form-control" rows="4" placeholder="Add any remarks regarding the completion or termination of the program...">{{ old('notes', $intervention->notes) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-outline-primary w-100">Save Status Update</button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Extra JS guard: prevent selecting 'completed' if progress is not 100%
    const isComplete = {{ $isCompleted ? 'true' : 'false' }};
    const currentStatus = '{{ $intervention->status }}';

    document.getElementById('statusSelect')?.addEventListener('change', function() {
        if (this.value === 'completed' && !isComplete && currentStatus !== 'completed') {
            alert('Cannot mark as Completed. The intervention program has not yet reached 100%. Please wait until the end date has passed.');
            this.value = '{{ old("status", $intervention->status) }}';
        }
    });
</script>
@endpush
@endsection
