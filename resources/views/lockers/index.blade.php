@extends('layouts.app')

@section('page_title', 'Locker Management')
@section('page_subtitle', 'Campus Building locker inventory across 1st, 2nd & 5th floors with signed policy contracts')

@section('page_actions')
    <a href="{{ route('lockers.report.pdf', request()->only('search', 'status', 'floor')) }}"
       class="btn btn-sm btn-outline-primary"
       data-live-sync-href="lockers-pdf-report">
        <i class="fas fa-file-pdf me-1"></i> Download PDF Report
    </a>
@endsection

@push('styles')
<style>
    .floor-overview-card {
        display: block;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 13px 16px;
        text-decoration: none;
        color: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }
    .floor-overview-card:hover {
        border-color: #93c5fd;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        color: inherit;
    }
    .floor-overview-card.is-active {
        border-color: var(--nu-royal);
        background-color: #eff6ff;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
    }

    .locker-legend-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
        padding: 0 2px;
        font-size: 0.78rem;
        color: #64748b;
    }
    .locker-legend-items {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }
    .locker-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
        color: #334155;
    }
    .locker-legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    .locker-slot {
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .locker-slot:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(15, 23, 42, 0.07);
    }
    .locker-slot--available {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
    }
    .locker-slot--occupied {
        background-color: #f8faff;
        border: 1px solid #bfdbfe;
    }
    .locker-slot--maintenance {
        background-color: #fffbeb;
        border: 1px solid #fcd34d;
    }

    .locker-icon-tile {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .locker-icon-tile--available {
        background-color: #ecfdf5;
        color: #059669;
    }
    .locker-icon-tile--occupied {
        background-color: #eff6ff;
        color: #1b2453;
    }
    .locker-icon-tile--maintenance {
        background-color: #fef3c7;
        color: #b45309;
    }

    .locker-pill {
        display: inline-block;
        border-radius: 999px;
        padding: 3px 9px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .locker-pill--available {
        background-color: #ecfdf5;
        color: #059669;
    }
    .locker-pill--occupied {
        background-color: #dbeafe;
        color: #1b2453;
    }
    .locker-pill--maintenance {
        background-color: #fef3c7;
        color: #92400e;
    }

    .locker-assignee-box {
        background-color: #ffffff;
        border: 1px solid #dbeafe;
        border-radius: 10px;
        padding: 9px 10px;
    }
    .locker-empty-note {
        background-color: rgba(255, 255, 255, 0.72);
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 10px;
        font-size: 0.76rem;
        color: #64748b;
        text-align: center;
    }
    .locker-slot--maintenance .locker-empty-note {
        border-color: #fcd34d;
        color: #92400e;
    }
</style>
@endpush

@section('content')
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
        <ul class="mb-0 ps-3 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Campus Building Floor Overview Strip --}}
@if(!empty($floorSummary))
@php
    $legendAvailable = collect($floorSummary)->sum('available');
    $legendOccupied = collect($floorSummary)->sum('occupied');
    $legendMaintenance = collect($floorSummary)->sum('maintenance');
@endphp
<div class="row g-3 mb-3">
    @foreach($floorSummary as $floorKey => $meta)
        @php
            $isActiveFloor = request('floor') === $floorKey;
            $targetParams = $isActiveFloor
                ? request()->except('floor', 'page')
                : array_merge(request()->except('page'), ['floor' => $floorKey]);
        @endphp
        <div class="col-md-4">
            <a href="{{ route('lockers.index', $targetParams) }}"
               class="floor-overview-card {{ $isActiveFloor ? 'is-active' : '' }}">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.92rem;">
                            <i class="fas fa-building me-1 text-primary"></i>{{ $meta['floor'] }} ({{ $meta['set'] }})
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                            Campus Building &bull; {{ $meta['wing'] }}
                        </div>
                    </div>
                    <span class="badge-soft-green">
                        {{ $meta['available'] }} / {{ $meta['total'] }} available
                    </span>
                </div>
                <div class="d-flex align-items-center gap-3 small text-muted mt-2" style="font-size: 0.73rem;">
                    <span><strong class="text-dark">{{ $meta['occupied'] }}</strong> occupied</span>
                    <span><strong class="text-warning">{{ $meta['maintenance'] }}</strong> maintenance</span>
                    @if($isActiveFloor)
                        <span class="ms-auto fw-semibold text-primary">Filtered &bull; Clear</span>
                    @endif
                </div>
            </a>
        </div>
    @endforeach
</div>
@endif

{{-- Single-Row Filter Bar --}}
<form action="{{ route('lockers.index') }}" method="GET" class="sdao-filter-bar">
    <div class="sdao-filter-search">
        <input type="text" name="search" class="form-control" style="height: 38px;" placeholder="Search locker #, floor, location, student name, or ID..." value="{{ request('search') }}">
    </div>
    <select name="floor" class="form-select sdao-filter-select" aria-label="Filter by floor">
        <option value="">All Floors</option>
        <option value="1st Floor" {{ request('floor') == '1st Floor' ? 'selected' : '' }}>1st Floor (Set A)</option>
        <option value="2nd Floor" {{ request('floor') == '2nd Floor' ? 'selected' : '' }}>2nd Floor (Set B)</option>
        <option value="5th Floor" {{ request('floor') == '5th Floor' ? 'selected' : '' }}>5th Floor (Set C)</option>
    </select>
    <select name="status" class="form-select sdao-filter-select" aria-label="Filter by status">
        <option value="">All Status</option>
        <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>Available</option>
        <option value="occupied" {{ request('status') == 'occupied' ? 'selected' : '' }}>Occupied</option>
        <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
    </select>
    <button type="submit" class="btn btn-primary" style="height: 38px;">
        <i class="fas fa-search me-1"></i> Search
    </button>
    @if(request('search') || request('status') || request('floor'))
        <a href="{{ route('lockers.index') }}" class="btn btn-outline-secondary" style="height: 38px; display: inline-flex; align-items: center;">
            <i class="fas fa-times me-1"></i> Reset
        </a>
    @endif
</form>

<div data-live-results>
<div class="locker-legend-bar">
    <div class="locker-legend-items">
        <span class="locker-legend-item">
            <span class="locker-legend-dot" style="background-color: #10b981;"></span>
            Available ({{ $legendAvailable ?? 0 }})
        </span>
        <span class="locker-legend-item">
            <span class="locker-legend-dot" style="background-color: #1b2453;"></span>
            Occupied ({{ $legendOccupied ?? 0 }})
        </span>
        <span class="locker-legend-item">
            <span class="locker-legend-dot" style="background-color: #f59e0b;"></span>
            Maintenance ({{ $legendMaintenance ?? 0 }})
        </span>
    </div>
    <span>
        @if($lockers->total() > 0)
            Showing {{ $lockers->firstItem() }}–{{ $lockers->lastItem() }} of {{ $lockers->total() }} locker {{ \Illuminate\Support\Str::plural('slot', $lockers->total()) }}
        @else
            0 locker slots
        @endif
    </span>
</div>

<div class="row g-3">
    @forelse($lockers as $locker)
        @php
            $slotClass = match($locker->status) {
                'available' => 'locker-slot--available',
                'occupied' => 'locker-slot--occupied',
                default => 'locker-slot--maintenance',
            };
            $tileClass = match($locker->status) {
                'available' => 'locker-icon-tile--available',
                'occupied' => 'locker-icon-tile--occupied',
                default => 'locker-icon-tile--maintenance',
            };
            $iconClass = match($locker->status) {
                'available' => 'fa-lock-open',
                'occupied' => 'fa-lock',
                default => 'fa-wrench',
            };
            $pillClass = match($locker->status) {
                'available' => 'locker-pill--available',
                'occupied' => 'locker-pill--occupied',
                default => 'locker-pill--maintenance',
            };
        @endphp
        <div class="col-md-4 col-lg-3">
            <div class="locker-slot {{ $slotClass }} h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="locker-icon-tile {{ $tileClass }}">
                                <i class="fas {{ $iconClass }}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark lh-sm" style="font-size: 1rem;">#{{ $locker->locker_number }}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.73rem;" title="{{ $locker->location }}">
                                    {{ $locker->floor_set_label }}
                                </div>
                            </div>
                        </div>
                        <span class="locker-pill {{ $pillClass }}">
                            {{ ucfirst($locker->status) }}
                        </span>
                    </div>

                    @if($locker->status == 'occupied' && $locker->student)
                        <div class="locker-assignee-box mb-3 text-start small">
                            <div class="fw-semibold text-dark text-truncate mb-1" title="{{ $locker->student->name }}">
                                {{ $locker->student->name }}
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-1 flex-wrap mb-1">
                                <span class="sdao-id-pill">{{ $locker->student->student_number }}</span>
                                @if($locker->assigned_at)
                                    <span class="text-muted" style="font-size: 0.7rem;">
                                        {{ $locker->assigned_at->format('M d, Y') }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-2 pt-2 border-top d-flex align-items-center justify-content-between gap-1">
                                <span class="text-muted fw-semibold" style="font-size: 0.7rem;">
                                    <i class="fas fa-file-contract me-1"></i>Contract
                                </span>
                                @if($locker->hasContract())
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-0 px-2 js-preview-locker-contract"
                                                style="font-size: 0.69rem;"
                                                data-preview-url="{{ route('lockers.contract.preview', $locker->id) }}"
                                                data-download-url="{{ route('lockers.contract.download', $locker->id) }}"
                                                data-locker-number="#{{ $locker->locker_number }}"
                                                data-student-name="{{ $locker->student->name }}"
                                                data-filename="{{ $locker->contract_file_name ?: 'Locker Contract' }}"
                                                data-is-image="{{ $locker->isContractImage() ? '1' : '0' }}">
                                            <i class="fas fa-eye me-1"></i>Preview
                                        </button>
                                        <a href="{{ route('lockers.contract.download', $locker->id) }}"
                                           class="btn btn-sm btn-outline-secondary py-0 px-2"
                                           style="font-size: 0.69rem;"
                                           title="Download {{ $locker->contract_file_name }}">
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </div>
                                @else
                                    <span class="badge-soft-slate" style="font-size: 0.66rem; padding: 2px 7px;">No contract</span>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="locker-empty-note mb-3">
                            {{ $locker->status == 'available' ? 'Open slot ready for assignment' : 'Temporarily under maintenance' }}
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-between align-items-center gap-1 pt-2 border-top">
                    <div class="d-flex flex-wrap gap-1">
                        @if($locker->status == 'available')
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal{{ $locker->id }}">
                                <i class="fas fa-check me-1"></i> Assign
                            </button>
                        @elseif($locker->status == 'occupied')
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#reassignModal{{ $locker->id }}">
                                <i class="fas fa-user-edit me-1"></i> Update / Reassign
                            </button>
                            <form action="{{ route('lockers.release', $locker->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Release this locker and remove its active contract?')">
                                    <i class="fas fa-unlock me-1"></i> Release
                                </button>
                            </form>
                        @endif
                    </div>

                    <form action="{{ route('lockers.toggle-maintenance', $locker->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Toggle Maintenance">
                            <i class="fas fa-tools"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Assign Modal -->
        @if($locker->status == 'available')
        <div class="modal fade" id="assignModal{{ $locker->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('lockers.assign', $locker->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title mb-0">Assign Locker #{{ $locker->locker_number }}</h5>
                                <div class="small text-muted">{{ $locker->floor_set_label }} &bull; {{ $locker->location }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @include('partials.student-combobox', [
                                'students' => $students,
                                'label' => 'Select Student',
                                'labelClass' => 'form-label fw-semibold',
                                'inputId' => 'lockerStudentSearch_' . $locker->id,
                            ])

                            <div class="mb-1">
                                <label for="assignContractFile_{{ $locker->id }}" class="form-label fw-semibold">
                                    Signed Locker Policy Contract <span class="text-danger">*</span>
                                </label>
                                <input type="file"
                                       name="contract_file"
                                       id="assignContractFile_{{ $locker->id }}"
                                       class="form-control"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       required>
                                <div class="form-text">Upload signed Locker Policy Contract (PDF, JPG, PNG — max 5 MB).</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm">Assign Locker</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <!-- Update / Reassign Modal -->
        @if($locker->status == 'occupied')
        <div class="modal fade" id="reassignModal{{ $locker->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('lockers.update', $locker->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title mb-0">Update / Reassign Locker #{{ $locker->locker_number }}</h5>
                                <div class="small text-muted">{{ $locker->floor_set_label }} &bull; {{ $locker->location }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @if($locker->student)
                                <div class="alert alert-light border small mb-3">
                                    <strong>Current Assignee:</strong> {{ $locker->student->name }}
                                    <span class="sdao-id-pill ms-1">{{ $locker->student->student_number }}</span>
                                    @if($locker->assigned_at)
                                        &bull; Assigned {{ $locker->assigned_at->format('M d, Y') }}
                                    @endif
                                </div>
                            @endif

                            <div class="mb-3">
                                <label for="lockerStatusSelect_{{ $locker->id }}" class="form-label fw-semibold">Locker Status</label>
                                <select name="status" id="lockerStatusSelect_{{ $locker->id }}" class="form-select" required>
                                    <option value="occupied" selected>Occupied (Keep or Reassign Student)</option>
                                    <option value="available">Available (Release Locker)</option>
                                    <option value="maintenance">Maintenance (Release &amp; Lock)</option>
                                </select>
                            </div>

                            @include('partials.student-combobox', [
                                'students' => $students,
                                'selectedId' => $locker->student_id,
                                'label' => 'Assigned Student (Required if Occupied)',
                                'labelClass' => 'form-label fw-semibold',
                                'inputId' => 'reassignLockerStudentSearch_' . $locker->id,
                                'required' => false,
                            ])

                            <div class="mb-1">
                                <label for="reassignContractFile_{{ $locker->id }}" class="form-label fw-semibold">
                                    Replace / Upload Locker Policy Contract <span class="text-muted fw-normal">(Optional)</span>
                                </label>
                                <input type="file"
                                       name="contract_file"
                                       id="reassignContractFile_{{ $locker->id }}"
                                       class="form-control"
                                       accept=".pdf,.jpg,.jpeg,.png">
                                <div class="form-text">
                                    @if($locker->hasContract())
                                        Current file: <strong>{{ $locker->contract_file_name }}</strong>. Upload a new file to replace it.
                                    @else
                                        No contract uploaded yet. Attach a signed Locker Policy Contract (PDF, JPG, PNG — max 5 MB).
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif
    @empty
        <div class="col-12 text-center py-5">
            <p class="text-muted mb-0">No lockers found.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $lockers->links() }}
</div>
</div>

@push('modals')
{{-- Shared Locker Policy Contract Inline Preview Modal --}}
<div class="modal fade" id="lockerContractPreviewModal" tabindex="-1" aria-labelledby="lockerContractPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="lockerContractPreviewTitle">Locker Policy Contract</h5>
                    <div class="small text-muted" id="lockerContractPreviewMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-light" style="min-height: 460px;">
                <iframe id="lockerContractIframe"
                        src=""
                        title="Locker Contract Preview"
                        class="w-100 border-0 d-none"
                        style="height: 520px;"></iframe>
                <div id="lockerContractImgWrap" class="text-center p-3 d-none">
                    <img id="lockerContractImg" src="" alt="Signed Locker Policy Contract" class="img-fluid rounded shadow-sm" style="max-height: 500px;">
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="lockerContractDownloadBtn" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-download me-1"></i> Download Contract
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    (function () {
        const modalEl = document.getElementById('lockerContractPreviewModal');
        if (!modalEl) return;

        const titleEl = document.getElementById('lockerContractPreviewTitle');
        const metaEl = document.getElementById('lockerContractPreviewMeta');
        const iframeEl = document.getElementById('lockerContractIframe');
        const imgWrapEl = document.getElementById('lockerContractImgWrap');
        const imgEl = document.getElementById('lockerContractImg');
        const downloadBtn = document.getElementById('lockerContractDownloadBtn');

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-preview-locker-contract');
            if (!btn) return;

            const previewUrl = btn.getAttribute('data-preview-url');
            const downloadUrl = btn.getAttribute('data-download-url');
            const lockerNum = btn.getAttribute('data-locker-number') || '';
            const studentName = btn.getAttribute('data-student-name') || '';
            const filename = btn.getAttribute('data-filename') || 'Locker Policy Contract';
            const isImage = btn.getAttribute('data-is-image') === '1';

            titleEl.textContent = `Locker ${lockerNum} — Signed Policy Contract`;
            metaEl.textContent = `${studentName} • ${filename}`;
            downloadBtn.setAttribute('href', downloadUrl);

            if (isImage) {
                iframeEl.classList.add('d-none');
                iframeEl.setAttribute('src', 'about:blank');
                imgEl.setAttribute('src', previewUrl);
                imgWrapEl.classList.remove('d-none');
            } else {
                imgWrapEl.classList.add('d-none');
                imgEl.setAttribute('src', '');
                iframeEl.setAttribute('src', previewUrl);
                iframeEl.classList.remove('d-none');
            }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        modalEl.addEventListener('hidden.bs.modal', function () {
            iframeEl.setAttribute('src', 'about:blank');
            imgEl.setAttribute('src', '');
        });
    })();
</script>
@endpush
@endsection
