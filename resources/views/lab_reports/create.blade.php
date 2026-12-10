@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-flask text-danger me-2"></i> Add Lab Report</h2>
        <a href="{{ route('lab_reports.index') }}" class="btn btn-light border"><i class="fa-solid fa-arrow-left me-1"></i> Back to List</a>
    </div>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-4">
            <form action="{{ route('lab_reports.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="redirect_to" id="lab_redirect_to" value="index">

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
                        <select class="form-select @error('patient_id') is-invalid @enderror" id="patient_id" name="patient_id" required>
                            <option value="" selected disabled>Select Patient</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}" {{ old('patient_id') == $patient->id ? 'selected' : '' }}>
                                    {{ $patient->first_name }} {{ $patient->last_name ?? '' }} (ID: #PT-{{ 10000 + $patient->id }})
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="staff_id" class="form-label">Referencing Doctor</label>
                        @if(auth()->user()->isDoctor())
                            @php
                                $loggedInDoctor = \App\Models\Staff::where('user_id', auth()->id())->first();
                            @endphp
                            <select class="form-select" id="staff_id_display" disabled>
                                @if($loggedInDoctor)
                                    <option value="{{ $loggedInDoctor->id }}" selected>
                                        {{ $loggedInDoctor->first_name }} {{ $loggedInDoctor->last_name }} @if($loggedInDoctor->specialization) ({{ $loggedInDoctor->specialization }}) @endif
                                    </option>
                                @else
                                    <option value="">No Doctor profile found</option>
                                @endif
                            </select>
                            @if($loggedInDoctor)
                                <input type="hidden" name="staff_id" value="{{ $loggedInDoctor->id }}">
                            @endif
                        @else
                            <select class="form-select @error('staff_id') is-invalid @enderror" id="staff_id" name="staff_id">
                                <option value="" selected>Self / External Referral</option>
                                @foreach($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" {{ old('staff_id') == $doctor->id ? 'selected' : '' }}>
                                        {{ $doctor->first_name }} {{ $doctor->last_name ?? '' }} @if($doctor->specialization) ({{ $doctor->specialization }}) @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('staff_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="col-md-12">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="lab_test_ids" class="form-label mb-0">Lab Tests <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-sm btn-outline-theme-accent" id="openBulkLabPickerBtn">
                                <i class="fa-solid fa-list-check me-1"></i> Select Multiple Tests
                            </button>
                        </div>
                        <select class="form-select @error('lab_test_ids') is-invalid @enderror" id="lab_test_ids" name="lab_test_ids[]" multiple required>
                            @foreach($labTests->groupBy(function($item) { return strtoupper($item->category ?: 'UNCATEGORIZED'); }) as $category => $tests)
                                <optgroup label="{{ $category }}">
                                    @foreach($tests as $test)
                                        <option value="{{ $test->id }}" {{ in_array($test->id, old('lab_test_ids', [])) ? 'selected' : '' }}>
                                            {{ $test->name }} @if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }}) @endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('lab_test_ids')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Select one or more lab tests. Use <strong>Select Multiple Tests</strong> to pick from the full list.</small>
                    </div>

                    <div class="col-md-6">
                        <label for="test_date" class="form-label">Test Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('test_date') is-invalid @enderror" id="test_date" name="test_date" value="{{ old('test_date', date('Y-m-d')) }}" required>
                        @error('test_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="status_display" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select bg-light" id="status_display" disabled>
                            <option value="pending" selected>Pending</option>
                            <option value="completed">Completed</option>
                        </select>
                        <input type="hidden" name="status" value="pending">
                        <small class="text-muted">Initial status is automatically set to Pending.</small>
                        @error('status')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="report_file" class="form-label">Report Attachment (PDF/Image)</label>
                        <input type="file" class="form-control @error('report_file') is-invalid @enderror" id="report_file" name="report_file">
                        <small class="text-muted">Allowed types: pdf, jpg, png, jpeg. Max size: 2MB.</small>
                        @error('report_file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="result_summary" class="form-label">Test Result / Summary</label>
                        <textarea class="form-control @error('result_summary') is-invalid @enderror" id="result_summary" name="result_summary" rows="5" placeholder="Enter findings, numeric levels, ranges, or diagnoses details...">{{ old('result_summary') }}</textarea>
                        @error('result_summary')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-4">
                    <a href="{{ route('lab_reports.index') }}" class="btn btn-light border"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                    <button type="submit" class="btn btn-outline-dark shadow-sm"
                            onclick="document.getElementById('lab_redirect_to').value='index'">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Report
                    </button>
                    <button type="submit" class="btn btn-danger-custom"
                            onclick="document.getElementById('lab_redirect_to').value='print'">
                        <i class="fa-solid fa-print me-1"></i> Save &amp; Print
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.bulk-lab-picker-dialog {
    max-width: 800px !important;
    width: 95%;
}
.bulk-lab-header {
    background-color: var(--accent-red, #d32f2f) !important;
    color: #ffffff !important;
}
.bulk-lab-test-scroll {
    max-height: 480px;
    overflow-y: auto;
    padding-right: 6px;
}
.bulk-lab-test-scroll::-webkit-scrollbar {
    width: 6px;
}
.bulk-lab-test-scroll::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.bulk-lab-test-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.bulk-lab-test-scroll::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
.bulk-lab-item {
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 10px 14px;
    min-height: 46px;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
}
.bulk-lab-item:hover {
    background-color: #f8fafc;
    border-color: #cbd5e1;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}
.bulk-lab-item.is-selected {
    background-color: color-mix(in srgb, var(--accent-red, #d32f2f) 8%, #ffffff) !important;
    border-color: color-mix(in srgb, var(--accent-red, #d32f2f) 40%, #ffffff) !important;
    box-shadow: inset 3px 0 0 var(--accent-red, #d32f2f);
}
.bulk-lab-checkbox {
    width: 1.2rem !important;
    height: 1.2rem !important;
    cursor: pointer;
    border-color: #cbd5e1;
}
.bulk-lab-checkbox:checked {
    background-color: var(--accent-red, #d32f2f) !important;
    border-color: var(--accent-red, #d32f2f) !important;
}
.bulk-category-header {
    background: linear-gradient(to right, #f8fafc, #f1f5f9);
    border-left: 4px solid var(--accent-red, #d32f2f) !important;
    border-radius: 6px;
    padding: 7px 14px;
    margin-bottom: 8px;
}
.bulk-category-icon {
    color: var(--accent-red, #d32f2f) !important;
}
.bulk-test-price-badge {
    background-color: #f1f5f9;
    color: #0f172a;
    font-weight: 600;
    font-size: 0.84rem;
    font-variant-numeric: tabular-nums;
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    white-space: nowrap;
}
.bulk-lab-count-badge {
    background-color: color-mix(in srgb, var(--accent-red, #d32f2f) 10%, #ffffff) !important;
    color: var(--accent-red, #d32f2f) !important;
    border: 1px solid color-mix(in srgb, var(--accent-red, #d32f2f) 30%, #ffffff) !important;
    font-weight: 600;
}
.bulk-lab-apply-btn {
    background-color: var(--accent-red, #d32f2f) !important;
    border-color: var(--accent-red, #d32f2f) !important;
    color: #ffffff !important;
    transition: filter 0.15s ease-in-out;
}
.bulk-lab-apply-btn:hover {
    filter: brightness(0.9);
    color: #ffffff !important;
}
.btn-outline-theme-accent {
    color: var(--accent-red, #d32f2f) !important;
    border-color: var(--accent-red, #d32f2f) !important;
    background-color: transparent;
    transition: all 0.15s ease-in-out;
}
.btn-outline-theme-accent:hover {
    color: #ffffff !important;
    background-color: var(--accent-red, #d32f2f) !important;
}
[data-theme="dark"] .bulk-lab-item {
    background-color: var(--dm-surface, #1f2937);
    border-color: var(--dm-border, #374151);
}
[data-theme="dark"] .bulk-lab-item:hover {
    background-color: var(--dm-surface2, #2d3748);
}
[data-theme="dark"] .bulk-lab-item.is-selected {
    background-color: color-mix(in srgb, var(--accent-red, #d32f2f) 18%, var(--dm-surface, #1f2937)) !important;
    border-color: color-mix(in srgb, var(--accent-red, #d32f2f) 50%, var(--dm-border, #374151)) !important;
}
[data-theme="dark"] .bulk-category-header {
    background: linear-gradient(to right, var(--dm-surface2, #2d3748), var(--dm-surface, #1f2937));
}
[data-theme="dark"] .bulk-test-price-badge {
    background-color: var(--dm-surface2, #2d3748);
    color: var(--dm-text, #f9fafb);
    border-color: var(--dm-border, #374151);
}
[data-theme="dark"] .bulk-lab-count-badge {
    background-color: color-mix(in srgb, var(--accent-red, #d32f2f) 20%, var(--dm-surface, #1f2937)) !important;
    border-color: color-mix(in srgb, var(--accent-red, #d32f2f) 40%, var(--dm-border, #374151)) !important;
}
[data-theme="dark"] #bulkLabTestPickerModal .modal-content {
    background-color: var(--dm-surface, #1f2937);
    color: var(--dm-text, #f9fafb);
}
[data-theme="dark"] #bulkLabTestPickerModal .modal-body {
    background-color: var(--dm-surface, #1f2937);
}
[data-theme="dark"] #bulkLabTestPickerModal .modal-footer {
    background-color: var(--dm-surface, #1f2937);
    border-color: var(--dm-border, #374151);
}
[data-theme="dark"] #bulkLabTestPickerModal .input-group-text,
[data-theme="dark"] #bulkLabTestPickerModal #bulkLabSearchInput {
    background-color: var(--dm-surface2, #2d3748) !important;
    border-color: var(--dm-border, #374151) !important;
    color: var(--dm-text, #f9fafb) !important;
}
[data-theme="dark"] #bulkLabTestPickerModal .form-check-label {
    color: var(--dm-text, #f9fafb) !important;
}
[data-theme="dark"] #bulkLabTestPickerModal div[style*="background-color: #f8fafc"] {
    background-color: var(--dm-surface2, #2d3748) !important;
    border-color: var(--dm-border, #374151) !important;
}
[data-theme="dark"] .bulk-category-header span.fw-bold {
    color: var(--dm-text, #f9fafb) !important;
}
</style>

<!-- Bulk Lab Test Picker Modal -->
<div class="modal fade" id="bulkLabTestPickerModal" tabindex="-1" aria-labelledby="bulkLabPickerLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable bulk-lab-picker-dialog">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bulk-lab-header py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="bulkLabPickerLabel">
                        <i class="fa-solid fa-list-check me-2"></i> Select Lab Tests
                    </h5>
                    <div class="text-white-50 small mt-0.5" style="font-size: 0.8rem;">Browse by category or search to select multiple laboratory tests</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Search -->
                <div class="input-group mb-3 shadow-sm">
                    <span class="input-group-text bg-white border-end-0 ps-3">
                        <i class="fa-solid fa-magnifying-glass text-muted"></i>
                    </span>
                    <input type="text" 
                           class="form-control border-start-0 ps-2 py-2" 
                           id="bulkLabSearchInput" 
                           placeholder="Search by test name or category (e.g. CBC, Glucose, Electrolytes)..." 
                           autocomplete="off">
                </div>

                <!-- Select / Deselect All Toolbar -->
                <div class="d-flex align-items-center justify-content-between px-3 py-2 rounded-2 mb-3" 
                     style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <div class="form-check d-flex align-items-center gap-2 mb-0 ps-0">
                        <input class="form-check-input bulk-lab-checkbox ms-0 mt-0" 
                               type="checkbox" 
                               id="bulkLabSelectAll">
                        <label class="form-check-label fw-semibold text-dark mb-0 user-select-none" 
                               for="bulkLabSelectAll" 
                               style="cursor: pointer; font-size: 0.875rem;">
                            Select / Deselect All Visible
                        </label>
                    </div>
                    <span class="text-muted small d-none d-sm-inline" style="font-size: 0.78rem;">
                        <i class="fa-solid fa-circle-info me-1 text-primary"></i> Applies to all visible tests in search
                    </span>
                </div>

                <!-- Test list -->
                <div id="bulkLabTestList" class="bulk-lab-test-scroll">
                    @foreach($labTests->groupBy(function($item) { return strtoupper($item->category ?: 'GENERAL / UNCATEGORIZED'); }) as $category => $tests)
                    <div class="bulk-category-group mb-3">
                        <div class="bulk-category-header d-flex align-items-center justify-content-between">
                            <span class="fw-bold text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.04em; color: #334155;">
                                <i class="fa-solid fa-folder-open me-1.5 bulk-category-icon" style="font-size: 0.78rem;"></i> {{ $category }}
                            </span>
                            <span class="badge rounded-pill bg-white text-secondary border px-2 py-1" style="font-size: 0.72rem; font-weight: 600;">
                                {{ count($tests) }} {{ count($tests) === 1 ? 'test' : 'tests' }}
                            </span>
                        </div>
                        <div class="d-flex flex-column gap-1.5">
                            @foreach($tests as $test)
                            <div class="bulk-lab-item d-flex align-items-center justify-content-between"
                                 data-name="{{ strtolower($test->name) }}" 
                                 data-category="{{ strtolower($category) }}">
                                <div class="d-flex align-items-center gap-2.5 flex-grow-1 me-3 overflow-hidden">
                                    <input class="form-check-input bulk-lab-checkbox flex-shrink-0 mt-0"
                                           type="checkbox"
                                           value="{{ $test->id }}"
                                           id="blck_{{ $test->id }}">
                                    <label class="form-check-label text-dark fw-medium mb-0 user-select-none text-truncate"
                                           for="blck_{{ $test->id }}"
                                           style="cursor: pointer; font-size: 0.9rem;"
                                           title="{{ $test->name }}">
                                        {{ $test->name }}
                                    </label>
                                </div>
                                @if(auth()->user()->canViewLabPrices())
                                <div class="flex-shrink-0">
                                    <span class="bulk-test-price-badge">
                                        ${{ number_format($test->cost, 2) }}
                                    </span>
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>

                <div id="bulkLabNoResults" class="text-center py-5 d-none">
                    <i class="fa-solid fa-flask-vial text-muted fs-1 mb-2"></i>
                    <h6 class="fw-bold text-secondary mb-1">No laboratory tests match your search</h6>
                    <p class="text-muted small mb-0">Try searching for a different test name or category.</p>
                </div>
            </div>

            <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between align-items-center">
                <span class="badge bulk-lab-count-badge px-3 py-2 fs-6">
                    <i class="fa-solid fa-circle-check me-1.5"></i>
                    <span id="bulkLabSelectedCount">0</span> selected
                </span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary px-3 py-2 fw-medium" id="cancelBulkLabPickerBtn" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-danger-custom bulk-lab-apply-btn px-4 py-2 fw-semibold shadow-sm" id="applyBulkLabSelectionBtn">
                        <i class="fa-solid fa-check me-1.5"></i> Add Selected Tests
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    const $labTestIds = $('#lab_test_ids');

    $labTestIds.select2({
        theme: 'bootstrap-5',
        placeholder: 'Search and select one or more lab tests...',
        allowClear: true,
        width: '100%'
    });

    /* ===================================================
     * Bulk Lab Test Picker Modal
     * =================================================== */
    const pickerModalEl = document.getElementById('bulkLabTestPickerModal');
    const pickerModal   = new bootstrap.Modal(pickerModalEl);

    function updateBulkCounter() {
        const total = $('.bulk-lab-checkbox:checked').length;
        $('#bulkLabSelectedCount').text(total);
        const visible = $('.bulk-lab-item:not(.d-none) .bulk-lab-checkbox');
        $('#bulkLabSelectAll').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);

        // Highlight selected rows
        $('.bulk-lab-checkbox').each(function() {
            $(this).closest('.bulk-lab-item').toggleClass('is-selected', $(this).is(':checked'));
        });
    }

    $('#openBulkLabPickerBtn').on('click', function () {
        $('#bulkLabSearchInput').val('');
        $('.bulk-lab-item').removeClass('d-none');
        $('.bulk-category-group').removeClass('d-none');
        $('#bulkLabNoResults').addClass('d-none');

        const already = $labTestIds.val() || [];
        $('.bulk-lab-checkbox').each(function () {
            $(this).prop('checked', already.includes($(this).val()));
        });

        updateBulkCounter();
        pickerModal.show();
    });

    $('#bulkLabSearchInput').on('input', function () {
        const q = $(this).val().toLowerCase().trim();
        let visibleCount = 0;
        $('.bulk-category-group').each(function() {
            let catHasVisible = false;
            $(this).find('.bulk-lab-item').each(function () {
                const nameMatch = !q || $(this).data('name').includes(q);
                const catMatch  = !q || $(this).data('category').includes(q);
                const match = nameMatch || catMatch;
                $(this).toggleClass('d-none', !match);
                if (match) {
                    catHasVisible = true;
                    visibleCount++;
                }
            });
            $(this).toggleClass('d-none', !catHasVisible);
        });
        $('#bulkLabNoResults').toggleClass('d-none', visibleCount > 0);
        $('#bulkLabSelectAll').prop('checked', false);
    });

    $('#bulkLabSelectAll').on('change', function () {
        const checked = $(this).is(':checked');
        $('.bulk-lab-item:not(.d-none) .bulk-lab-checkbox').prop('checked', checked);
        updateBulkCounter();
    });

    $(document).on('change', '.bulk-lab-checkbox', function () {
        updateBulkCounter();
    });

    $(document).on('click', '.bulk-lab-item', function (e) {
        if ($(e.target).is('input[type="checkbox"]') || $(e.target).is('label') || $(e.target).closest('label').length) {
            return;
        }
        const $cb = $(this).find('.bulk-lab-checkbox');
        $cb.prop('checked', !$cb.is(':checked')).trigger('change');
    });

    $('#applyBulkLabSelectionBtn').on('click', function () {
        const picked = [];
        $('.bulk-lab-checkbox:checked').each(function () {
            picked.push($(this).val());
        });

        if (picked.length === 0) {
            pickerModal.hide();
            return;
        }

        const existing = $labTestIds.val() || [];
        const merged   = Array.from(new Set([...existing, ...picked]));

        $labTestIds.val(merged).trigger('change');
        pickerModal.hide();
    });
});
</script>
@endpush
