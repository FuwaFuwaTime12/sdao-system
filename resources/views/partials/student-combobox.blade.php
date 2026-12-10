@php
    $fieldName = $name ?? 'student_id';
    $fieldLabel = $label ?? 'Select Student';
    $fieldLabelClass = $labelClass ?? 'form-label fw-semibold';
    $selectedValue = $selectedId ?? old($fieldName);
    $searchPlaceholder = $placeholder ?? 'Search by NU ID (e.g. 2024-1022571), name, or program...';
    $controlId = $inputId ?? ('studentSearch_' . \Illuminate\Support\Str::random(6));
    $isRequired = $required ?? true;
    $displayProgram = $showProgram ?? true;
@endphp

<div class="mb-3">
    @if($fieldLabel !== false && $fieldLabel !== '')
        <label for="{{ $controlId }}" class="{{ $fieldLabelClass }}">{{ $fieldLabel }}</label>
    @endif

    <input type="hidden" name="{{ $fieldName }}" class="js-student-id" value="{{ $selectedValue }}" data-required="{{ $isRequired ? '1' : '0' }}">

    <div class="student-picker js-student-picker">
        <div class="student-combobox-wrap">
            <i class="fas fa-search student-combobox-icon"></i>
            <input type="text"
                   id="{{ $controlId }}"
                   class="student-combobox-input js-student-search @error($fieldName) is-invalid @enderror"
                   placeholder="{{ $searchPlaceholder }}"
                   autocomplete="off"
                   role="combobox"
                   aria-autocomplete="list"
                   aria-expanded="false">
            <div class="student-combobox-actions">
                <button type="button"
                        class="student-combobox-btn js-student-clear d-none"
                        title="Clear selection"
                        aria-label="Clear selected student">
                    <i class="fas fa-times"></i>
                </button>
                <button type="button"
                        class="student-combobox-btn js-student-toggle"
                        title="Toggle student list"
                        aria-label="Toggle student dropdown">
                    <i class="fas fa-chevron-down student-chevron-icon"></i>
                </button>
            </div>
        </div>

        <div class="student-dropdown-menu js-student-menu" role="listbox" aria-label="{{ $fieldLabel ?: 'Choose Student' }}">
            @foreach($students as $student)
                @php
                    $isMatch = (string) $selectedValue === (string) $student->id;
                    $programText = $displayProgram && !empty($student->program) ? $student->program : '';
                    $displayLabel = $student->student_number . ' — ' . $student->name . ($programText !== '' ? ' (' . $programText . ')' : '');
                @endphp
                <button type="button"
                        class="student-option-btn js-student-option {{ $isMatch ? 'is-selected' : '' }}"
                        role="option"
                        aria-selected="{{ $isMatch ? 'true' : 'false' }}"
                        data-value="{{ $student->id }}"
                        data-search="{{ strtolower($student->student_number . ' ' . $student->name . ' ' . ($student->program ?? '')) }}"
                        data-display="{{ $displayLabel }}">
                    <span class="d-flex align-items-center gap-2 min-w-0">
                        <span class="student-id-chip">{{ $student->student_number }}</span>
                        <span class="student-option-name">{{ $student->name }}</span>
                    </span>
                    <span class="d-flex align-items-center gap-2 flex-shrink-0">
                        @if($programText !== '')
                            <span class="student-option-program d-none d-sm-inline">{{ $programText }}</span>
                        @endif
                        <i class="fas fa-check text-primary small js-check-indicator {{ $isMatch ? '' : 'd-none' }}"></i>
                    </span>
                </button>
            @endforeach
            <div class="student-empty-state js-student-empty d-none">
                No matching students found.
            </div>
        </div>
    </div>

    <div class="invalid-feedback js-student-error">Please search and select a student.</div>
    @error($fieldName)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@once
@push('styles')
<style>
    .min-w-0 { min-width: 0 !important; }
    .modal-content { overflow: visible; }
    .student-picker {
        position: relative;
    }
    .student-combobox-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .student-combobox-icon {
        position: absolute;
        left: 13px;
        color: #64748b;
        font-size: 0.85rem;
        pointer-events: none;
        z-index: 2;
    }
    .student-combobox-input {
        width: 100%;
        height: 40px;
        padding: 8px 64px 8px 36px;
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.9rem;
        color: #0f172a;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .student-combobox-input::placeholder {
        color: #64748b;
    }
    .student-combobox-input:hover {
        border-color: #94a3b8;
    }
    .student-combobox-input:focus {
        outline: none;
        border-color: var(--nu-royal);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .student-combobox-input.is-invalid {
        border-color: #dc3545;
    }
    .student-combobox-actions {
        position: absolute;
        right: 8px;
        display: flex;
        align-items: center;
        gap: 2px;
        z-index: 2;
    }
    .student-combobox-btn {
        width: 26px;
        height: 26px;
        border: none;
        background: transparent;
        color: #64748b;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease;
    }
    .student-combobox-btn:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .student-picker.is-open .student-chevron-icon {
        transform: rotate(180deg);
    }
    .student-chevron-icon {
        transition: transform 0.18s ease;
    }
    .student-dropdown-menu {
        display: none;
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        max-height: 270px;
        overflow-y: auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.12);
        padding: 6px;
        z-index: 1060;
    }
    .modal .student-dropdown-menu {
        max-height: 220px;
    }
    .student-picker.is-open .student-dropdown-menu {
        display: block;
    }
    .student-option-btn {
        width: 100%;
        border: none;
        background: transparent;
        border-radius: 8px;
        padding: 8px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }
    .student-option-btn:hover,
    .student-option-btn.is-focused {
        background-color: #f1f5f9;
    }
    .student-option-btn.is-selected {
        background-color: #eff6ff;
    }
    .student-id-chip {
        display: inline-block;
        background-color: #f1f5f9;
        color: #1b2453;
        font-size: 0.76rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        font-variant-numeric: tabular-nums;
        flex-shrink: 0;
    }
    .student-option-btn.is-selected .student-id-chip {
        background-color: #dbeafe;
    }
    .student-option-name {
        font-size: 0.86rem;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .student-option-program {
        font-size: 0.76rem;
        color: #64748b;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .student-empty-state {
        padding: 16px 12px;
        text-align: center;
        color: #64748b;
        font-size: 0.84rem;
    }
</style>
@endpush

@push('scripts')
<script>
    (function () {
        const pickers = [];

        function initStudentPicker(picker) {
            if (picker.dataset.initialized === '1') return;
            picker.dataset.initialized = '1';

            const wrapper = picker.parentElement;
            const hiddenInput = wrapper ? wrapper.querySelector('.js-student-id') : null;
            const input = picker.querySelector('.js-student-search');
            const clearBtn = picker.querySelector('.js-student-clear');
            const toggleBtn = picker.querySelector('.js-student-toggle');
            const menu = picker.querySelector('.js-student-menu');
            const emptyState = picker.querySelector('.js-student-empty');
            const clientError = wrapper ? wrapper.querySelector('.js-student-error') : null;
            const form = picker.closest('form');
            if (!hiddenInput || !input || !menu) return;

            const allOptions = Array.from(menu.querySelectorAll('.js-student-option'));
            let visibleOptions = allOptions.slice();
            let focusedIndex = -1;

            function updateClearBtn() {
                if (!clearBtn) return;
                clearBtn.classList.toggle('d-none', input.value.trim() === '' && hiddenInput.value === '');
            }

            function closeMenu() {
                picker.classList.remove('is-open');
                input.setAttribute('aria-expanded', 'false');
            }

            function setOpen(open) {
                if (open) {
                    pickers.forEach(p => { if (p !== picker) p.classList.remove('is-open'); });
                }
                picker.classList.toggle('is-open', open);
                input.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open && focusedIndex < 0 && visibleOptions.length > 0) {
                    const selectedIdx = visibleOptions.findIndex(o => o.classList.contains('is-selected'));
                    highlightOption(selectedIdx >= 0 ? selectedIdx : 0);
                }
            }

            function highlightOption(index) {
                allOptions.forEach(opt => opt.classList.remove('is-focused'));
                if (!visibleOptions.length) {
                    focusedIndex = -1;
                    return;
                }
                focusedIndex = (index + visibleOptions.length) % visibleOptions.length;
                const target = visibleOptions[focusedIndex];
                target.classList.add('is-focused');
                target.scrollIntoView({ block: 'nearest' });
            }

            function filterOptions(query) {
                const q = query.trim().toLowerCase();
                visibleOptions = [];
                allOptions.forEach(opt => {
                    const matches = !q || opt.dataset.search.includes(q);
                    opt.classList.toggle('d-none', !matches);
                    if (matches) visibleOptions.push(opt);
                });
                if (emptyState) {
                    emptyState.classList.toggle('d-none', visibleOptions.length > 0);
                }
                focusedIndex = visibleOptions.length > 0 ? 0 : -1;
                if (picker.classList.contains('is-open')) {
                    highlightOption(0);
                }
            }

            function selectOption(btn) {
                hiddenInput.value = btn.dataset.value;
                input.value = btn.dataset.display;
                allOptions.forEach(opt => {
                    const active = opt === btn;
                    opt.classList.toggle('is-selected', active);
                    opt.setAttribute('aria-selected', active ? 'true' : 'false');
                    const check = opt.querySelector('.js-check-indicator');
                    if (check) check.classList.toggle('d-none', !active);
                });
                input.classList.remove('is-invalid');
                if (clientError) clientError.classList.remove('d-block');
                updateClearBtn();
                closeMenu();
            }

            const initialSelected = allOptions.find(o => o.classList.contains('is-selected'));
            if (initialSelected) {
                input.value = initialSelected.dataset.display;
            }
            updateClearBtn();

            input.addEventListener('focus', function () {
                filterOptions(hiddenInput.value ? '' : input.value);
                setOpen(true);
            });

            input.addEventListener('click', function () {
                if (!picker.classList.contains('is-open')) {
                    filterOptions(hiddenInput.value ? '' : input.value);
                    setOpen(true);
                }
            });

            input.addEventListener('input', function () {
                if (hiddenInput.value) {
                    hiddenInput.value = '';
                    allOptions.forEach(opt => {
                        opt.classList.remove('is-selected');
                        opt.setAttribute('aria-selected', 'false');
                        const check = opt.querySelector('.js-check-indicator');
                        if (check) check.classList.add('d-none');
                    });
                }
                filterOptions(input.value);
                updateClearBtn();
                setOpen(true);
            });

            input.addEventListener('keydown', function (e) {
                const isOpen = picker.classList.contains('is-open');
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (!isOpen) setOpen(true);
                    else highlightOption(focusedIndex + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!isOpen) setOpen(true);
                    else highlightOption(focusedIndex - 1);
                } else if (e.key === 'Enter' && isOpen) {
                    if (focusedIndex >= 0 && visibleOptions[focusedIndex]) {
                        e.preventDefault();
                        selectOption(visibleOptions[focusedIndex]);
                    }
                } else if (e.key === 'Escape' && isOpen) {
                    e.preventDefault();
                    closeMenu();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    hiddenInput.value = '';
                    input.value = '';
                    allOptions.forEach(opt => {
                        opt.classList.remove('is-selected');
                        opt.setAttribute('aria-selected', 'false');
                        const check = opt.querySelector('.js-check-indicator');
                        if (check) check.classList.add('d-none');
                    });
                    filterOptions('');
                    updateClearBtn();
                    setOpen(true);
                    input.focus();
                });
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    const willOpen = !picker.classList.contains('is-open');
                    if (willOpen) {
                        filterOptions(hiddenInput.value ? '' : input.value);
                        input.focus();
                    }
                    setOpen(willOpen);
                });
            }

            allOptions.forEach(btn => {
                btn.addEventListener('click', function () {
                    selectOption(btn);
                });
            });

            if (form && hiddenInput.dataset.required === '1') {
                form.addEventListener('submit', function (e) {
                    if (!hiddenInput.value) {
                        e.preventDefault();
                        input.classList.add('is-invalid');
                        if (clientError) clientError.classList.add('d-block');
                        input.focus();
                    }
                });
            }

            pickers.push(picker);
        }

        document.querySelectorAll('.js-student-picker').forEach(initStudentPicker);

        document.addEventListener('sdao:live-results-updated', function () {
            document.querySelectorAll('.js-student-picker').forEach(initStudentPicker);
        });

        document.addEventListener('click', function (e) {
            pickers.forEach(picker => {
                if (!picker.contains(e.target)) {
                    picker.classList.remove('is-open');
                    const input = picker.querySelector('.js-student-search');
                    if (input) input.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('hidden.bs.modal', function () {
                modal.querySelectorAll('.js-student-picker').forEach(picker => {
                    picker.classList.remove('is-open');
                });
            });
        });
    })();
</script>
@endpush
@endonce
