@extends('layouts.app')

@section('content')
<style>
.live-pulse {
    display: inline-block;
    width: 8px;
    height: 8px;
    background-color: #198754;
    border-radius: 50%;
    margin-left: 8px;
    animation: pulse 1.5s infinite;
    vertical-align: middle;
}
@keyframes pulse {
    0% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
    }
    70% {
        transform: scale(1);
        box-shadow: 0 0 0 5px rgba(25, 135, 84, 0);
    }
    100% {
        transform: scale(0.95);
        box-shadow: 0 0 0 0 rgba(25, 135, 84, 0);
    }
}
#pres-rx-items-wrapper {
    overflow: visible !important;
}
.pres-rx-item-row .select2-container {
    width: 100% !important;
}
</style>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-users-viewfinder text-danger me-2"></i> Today's Queue <span class="live-pulse" title="Live Polling Active"></span></h2>
        <span class="text-muted fs-5">{{ \Carbon\Carbon::today()->format('l, F j, Y') }}</span>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Normal Appointments Queue -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-calendar-check text-primary me-2"></i> Normal Appointments</h5>
            <span class="badge bg-primary bg-opacity-10 text-primary">{{ $appointments->count() }} Patients</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order="[]">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Time</th>
                            <th class="text-center">Token #</th>
                            <th>Patient Name</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Lab</th>
                            <th>Radiology</th>
                            <th>Prescription</th>
                            <th>Status</th>
                            @php
                                $qHeaderUser = auth()->user();
                                $canShowQueueReleaseCol = ($qHeaderUser->isRootAdmin() || $qHeaderUser->isAdmin() || $qHeaderUser->isReceptionist())
                                    && !$qHeaderUser->isDoctor()
                                    && (!$qHeaderUser->isLabTechnician() || !$qHeaderUser->isRadiologyTechnician());
                            @endphp
                            @if($qHeaderUser->canShowAnyAction('appointments.start', 'appointments.complete', 'appointments.cancel', 'billing.create', 'prescriptions.create', 'lab_reports.create', 'radiology.create') || $canShowQueueReleaseCol)
                            <th class="text-end pe-4" style="width: 260px; min-width: 260px;">Quick Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="queueTableBody">
                        @include('queue.partials.rows', ['appointments' => $appointments])
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->isRootAdmin() || (auth()->user()->hasPermission('emergency.view') && auth()->user()->canShowAction('queue.emergency_cases')))
    <!-- Separate Emergency Cases Queue (#35) -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck-medical text-danger me-2"></i> Emergency Cases — Today</h5>
            <span class="badge bg-danger bg-opacity-10 text-danger">{{ $emergencyCases->count() }} Emergency Cases</span>
        </div>
        <div class="card-body p-0">
            @if($emergencyCases->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="fa-solid fa-truck-medical fs-2 text-light mb-2 d-block"></i>
                    No emergency cases registered today.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Arrival Time</th>
                                <th>Case #</th>
                                <th>Patient</th>
                                <th>Triage Level</th>
                                <th>Attending Doctor</th>
                                <th>Chief Complaint</th>
                                <th>Status</th>
                                @if(auth()->user()->canShowAction('emergency.view'))
                                <th class="text-end pe-4">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($emergencyCases as $emg)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">
                                    {{ \Carbon\Carbon::parse($emg->arrival_at)->format('H:i') }}
                                </td>
                                <td class="fw-bold text-danger">{{ $emg->case_number }}</td>
                                <td>
                                    <h6 class="mb-0 fw-semibold text-dark">{{ $emg->patient->first_name }} {{ $emg->patient->last_name }}</h6>
                                    <small class="text-muted">PT-{{ str_pad($emg->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                </td>
                                <td>
                                    @php
                                        $triageClass = [
                                            'critical' => 'danger',
                                            'high'     => 'danger',
                                            'moderate' => 'warning text-dark',
                                            'low'      => 'success',
                                        ][$emg->triage_level] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $triageClass }}">
                                        {{ ucfirst($emg->triage_level) }}
                                    </span>
                                </td>
                                <td>
                                    {{ $emg->staff ? 'Dr. ' . $emg->staff->first_name . ' ' . $emg->staff->last_name : 'Unassigned' }}
                                </td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 250px;">
                                        {{ $emg->chief_complaint ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">
                                        {{ ucfirst(str_replace('_', ' ', $emg->status)) }}
                                    </span>
                                </td>
                                @if(auth()->user()->canShowAction('emergency.view'))
                                <td class="text-end pe-4">
                                    <a href="{{ route('emergency.show', $emg) }}" class="btn btn-sm btn-light border text-primary" title="View ER Case">
                                        <i class="fa-solid fa-eye me-1"></i> View Case
                                    </a>
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>

<!-- Prescription Modal -->
<div class="modal fade" id="prescriptionModal" tabindex="-1" aria-labelledby="prescriptionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="prescriptionModalLabel">
                    <i class="fa-solid fa-prescription me-2"></i> Write Prescription
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="prescriptionForm">
                @csrf
                <input type="hidden" name="appointment_id" id="pres_appointment_id">
                <input type="hidden" name="patient_id" id="pres_patient_id">
                <input type="hidden" name="staff_id" id="pres_doctor_id">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-4 bg-light p-3 rounded border">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Patient Name</span>
                            <span class="fw-bold text-dark" id="pres_patient_name_display">-</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Doctor</span>
                            <span class="fw-bold text-dark" id="pres_doctor_name_display">-</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Department</span>
                            <span class="fw-bold text-dark" id="pres_department_name_display">-</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Prescribed Date</span>
                            <input type="date" name="prescribed_date" id="pres_prescribed_date" class="form-control form-control-sm mt-1" required>
                        </div>
                    </div>

                    {{-- Structured Medication Table --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Medications &amp; Dosage <span class="text-danger">*</span></label>
                        <div class="table-responsive border rounded-3 mb-2" id="pres-rx-items-wrapper">
                            <table class="table table-bordered table-hover align-middle mb-0" id="pres-rx-items-table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:38px;" class="text-center text-muted fw-semibold">#</th>
                                        <th style="min-width:180px;">Medication</th>
                                        <th style="width:120px;">Quantity</th>
                                        <th style="width:160px;">Frequency</th>
                                        <th style="min-width:170px;">Route / Instruction</th>
                                        <th style="width:38px;" class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="pres-rx-items-body">
                                    {{-- Initial row --}}
                                    <tr class="pres-rx-item-row">
                                        <td class="text-center text-muted pres-rx-row-num fw-semibold">1</td>
                                        <td>
                                            <input type="hidden" name="items[0][medicine_id]" class="pres-rx-med-id">
                                            <select class="form-select form-select-sm pres-rx-med-select" name="items[0][medication_select]" autocomplete="off">
                                                <option value="">Search medicine...</option>
                                                @foreach($medicines as $med)
                                                    <option value="{{ $med->id }}" data-name="{{ $med->name }}">{{ $med->name }} (Stock: {{ $med->stock }})</option>
                                                @endforeach
                                                <option value="_custom">— Enter custom name —</option>
                                            </select>
                                            <input type="text" class="form-control form-control-sm mt-1 pres-rx-med-custom d-none" name="items[0][medication_name]" placeholder="Type medication name..." maxlength="200">
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm" name="items[0][quantity]" placeholder="e.g. 20 tablets" maxlength="100"></td>
                                        <td>
                                            <select class="form-select form-select-sm pres-rx-freq-select" name="items[0][frequency]">
                                                <option value="">Select...</option>
                                                <option value="OD — Once Daily">OD — Once Daily</option>
                                                <option value="BD — Twice Daily">BD — Twice Daily</option>
                                                <option value="TID — Three Times Daily">TID — Three Times Daily</option>
                                                <option value="QID — Four Times Daily">QID — Four Times Daily</option>
                                                <option value="SOS / PRN — As Needed">SOS / PRN — As Needed</option>
                                                <option value="Weekly">Weekly</option>
                                                <option value="_custom">Custom...</option>
                                            </select>
                                            <input type="text" class="form-control form-control-sm mt-1 pres-rx-freq-custom d-none" placeholder="Enter frequency..." maxlength="100">
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm pres-rx-route-select" name="items[0][route_instruction]">
                                                <option value="">Select route...</option>
                                                <option value="Oral">Oral</option>
                                                <option value="IV">IV</option>
                                                <option value="IM">IM</option>
                                                <option value="SC">SC</option>
                                                <option value="Topical">Topical</option>
                                                <option value="Inhalation">Inhalation</option>
                                                <option value="Sublingual">Sublingual</option>
                                                <option value="Rectal">Rectal</option>
                                                <option value="Ophthalmic">Ophthalmic</option>
                                                <option value="Otic">Otic</option>
                                                <option value="Nasal">Nasal</option>
                                                <option value="Transdermal">Transdermal</option>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger pres-rx-remove-row" title="Remove row"><i class="fa-solid fa-times"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <button type="button" id="pres-rx-add-row" class="btn btn-sm btn-outline-primary">
                                <i class="fa-solid fa-plus me-1"></i> Add Medication Row
                            </button>
                            <span class="text-muted small">Add one row per medication.</span>
                        </div>
                        {{-- Hidden field auto-built on submit for storeAjax legacy-text compat --}}
                        <input type="hidden" name="medicines_list" id="pres-rx-medicines-list-hidden">
                    </div>

                    <div class="mb-0">
                        <label for="pres_notes" class="form-label fw-bold text-dark">Doctor's Notes</label>
                        <textarea name="notes" id="pres_notes" class="form-control" rows="3" 
                            placeholder="Additional advice, dietary restrictions, follow-up instructions..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-outline-dark" id="submitPrescriptionBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="pres_spinner"></span>
                        <i class="fa-solid fa-floppy-disk me-1" id="pres_save_icon"></i> Save Prescription
                    </button>
                    <button type="submit" class="btn btn-danger-custom" id="submitPrescriptionPrintBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="pres_spinner_print"></span>
                        <i class="fa-solid fa-print me-1" id="pres_print_icon"></i> Save &amp; Print
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Lab Report Modal -->
<div class="modal fade" id="labReportModal" tabindex="-1" aria-labelledby="labReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="labReportModalLabel">
                    <i class="fa-solid fa-flask me-2"></i> Add Lab Report
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="labReportForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="appointment_id" id="lab_appointment_id">
                <input type="hidden" name="patient_id" id="lab_patient_id">
                <input type="hidden" name="staff_id" id="lab_doctor_id">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-4 bg-light p-3 rounded border">
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Patient Name</span>
                            <span class="fw-bold text-dark" id="lab_patient_name_display">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Age</span>
                            <span class="fw-bold text-dark" id="lab_patient_age_display">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Gender</span>
                            <span class="fw-bold text-dark" id="lab_patient_gender_display">-</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Doctor</span>
                            <span class="fw-bold text-dark" id="lab_doctor_name_display">-</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Visit Date</span>
                            <span class="fw-bold text-dark" id="lab_visit_date_display">-</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Test Date</span>
                            <input type="date" name="test_date" id="lab_test_date" class="form-control form-control-sm mt-1" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="lab_test_ids" class="form-label fw-bold text-dark mb-0">Lab Tests <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-sm btn-outline-theme-accent" id="openBulkLabPickerBtn">
                                <i class="fa-solid fa-list-check me-1"></i> Select Multiple Tests
                            </button>
                        </div>
                        <select class="form-select" id="lab_test_ids" name="lab_test_ids[]" multiple required style="width: 100%;">
                            @foreach($labTests as $test)
                                <option value="{{ $test->id }}">
                                    {{ $test->name }}@if(auth()->user()->canViewLabPrices()) (${{ number_format($test->cost, 2) }})@endif
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Select one or more lab tests. Use <strong>Select Multiple Tests</strong> to pick from the full list.</small>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="lab_status" class="form-label fw-bold text-dark">Status <span class="text-danger">*</span></label>
                            <select class="form-select bg-light" id="lab_status" name="status" required disabled>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="lab_report_file" class="form-label fw-bold text-dark">Report Attachment (PDF/Image)</label>
                            <input type="file" class="form-control" id="lab_report_file" name="report_file">
                            <small class="text-muted">Allowed: pdf, jpg, png, jpeg. Max: 2MB.</small>
                        </div>
                    </div>

                    @if(!auth()->user()->isDoctor())
                    <div class="mb-3">
                        <label for="lab_result_summary" class="form-label fw-bold text-dark">Test Result / Summary</label>
                        <textarea name="result_summary" id="lab_result_summary" class="form-control" rows="4" 
                            placeholder="Enter findings, numeric levels, ranges, or diagnoses details..."></textarea>
                    </div>
                    @endif
                    <div class="mb-0">
                        <label for="lab_doctor_notes" class="form-label fw-bold text-dark">
                            Doctor Notes / Interpretation
                            @if(!auth()->user()->isDoctor())
                                <span class="badge bg-secondary ms-1" style="font-size:0.7rem;">Doctor Only</span>
                            @endif
                        </label>
                        <textarea name="doctor_notes" id="lab_doctor_notes" class="form-control @if(!auth()->user()->isDoctor()) bg-light @endif" rows="3" 
                            placeholder="Doctor's clinical interpretation and notes..."
                            @if(!auth()->user()->isDoctor()) readonly @endif></textarea>
                        @if(!auth()->user()->isDoctor())
                            <small class="text-muted"><i class="fa-solid fa-lock me-1"></i> Only an authorized Doctor can enter or edit this field.</small>
                        @endif
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom" id="submitLabReportBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="lab_spinner"></span>
                        <i class="fa-solid fa-floppy-disk me-1" id="lab_save_icon"></i> Save Report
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
</style>

<!-- Bulk Lab Test Picker Modal -->
<div class="modal fade" id="bulkLabTestPickerModal" tabindex="-1" aria-labelledby="bulkLabPickerLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" style="z-index: 1065;">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable bulk-lab-picker-dialog">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bulk-lab-header py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="bulkLabPickerLabel">
                        <i class="fa-solid fa-list-check me-2"></i> Select Lab Tests
                    </h5>
                    <div class="text-white-50 small mt-0.5" style="font-size: 0.8rem;">Browse by category or search to select multiple laboratory tests</div>
                </div>
                <button type="button" class="btn-close btn-close-white" id="closeBulkLabPickerBtn" aria-label="Close"></button>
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
                    <button type="button" class="btn btn-outline-secondary px-3 py-2 fw-medium" id="cancelBulkLabPickerBtn">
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

<!-- Radiology Request Modal -->
<div class="modal fade" id="radiologyRequestModal" tabindex="-1" aria-labelledby="radiologyRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="radiologyRequestModalLabel">
                    <i class="fa-solid fa-x-ray me-2"></i> New Radiology Request
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="radiologyRequestForm">
                @csrf
                <input type="hidden" name="appointment_id" id="rad_appointment_id">
                <input type="hidden" name="patient_id" id="rad_patient_id">
                <input type="hidden" name="staff_id" id="rad_doctor_id">

                <div class="modal-body p-4">
                    <div class="row g-3 mb-4 bg-light p-3 rounded border">
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Patient Name</span>
                            <span class="fw-bold text-dark" id="rad_patient_name_display">-</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Patient ID</span>
                            <span class="fw-bold text-dark" id="rad_patient_id_display">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Age</span>
                            <span class="fw-bold text-dark" id="rad_patient_age_display">-</span>
                        </div>
                        <div class="col-md-2">
                            <span class="text-muted small d-block">Gender</span>
                            <span class="fw-bold text-dark" id="rad_patient_gender_display">-</span>
                        </div>
                        <div class="col-md-6 mt-3">
                            <span class="text-muted small d-block">Doctor</span>
                            <span class="fw-bold text-dark" id="rad_doctor_name_display">-</span>
                        </div>
                        <div class="col-md-6 mt-3">
                            <span class="text-muted small d-block">Appointment Date</span>
                            <span class="fw-bold text-dark" id="rad_visit_date_display">-</span>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="rad_service_type" class="form-label fw-bold text-dark">Service Type <span class="text-danger">*</span></label>
                            <select name="service_type" id="rad_service_type" class="form-select" required>
                                @foreach($radiologyServiceTypes as $type)
                                    <option value="{{ $type->code }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="rad_service_name" class="form-label fw-bold text-dark">Service Name <span class="text-danger">*</span></label>
                            <input type="text" name="service_name" id="rad_service_name" class="form-control" required placeholder="e.g. Chest X-Ray PA View">
                        </div>
                        <div class="col-md-4">
                            <label for="rad_request_date" class="form-label fw-bold text-dark">Request Date <span class="text-danger">*</span></label>
                            <input type="date" name="request_date" id="rad_request_date" class="form-control" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        @if(!auth()->user()->isDoctor())
                        <div class="col-md-6">
                            <label for="rad_technician_id" class="form-label fw-bold text-dark">Assigned Technician</label>
                            <select name="technician_id" id="rad_technician_id" class="form-select">
                                <option value="">-- Select Technician --</option>
                                @foreach($technicians as $tech)
                                    <option value="{{ $tech->id }}">{{ $tech->name }} ({{ $tech->job_title }})</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                    </div>

                    <div class="mb-0">
                        <label for="rad_clinical_notes" class="form-label fw-bold text-dark">Clinical Notes / Indication</label>
                        <textarea name="clinical_notes" id="rad_clinical_notes" class="form-control" rows="3" placeholder="Reason for request, clinical history, symptoms..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger-custom" id="submitRadiologyRequestBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="rad_spinner"></span>
                        <i class="fa-solid fa-floppy-disk me-1" id="rad_save_icon"></i> Create Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Generate Bill Modal -->
<div class="modal fade" id="generateBillModal" tabindex="-1" aria-labelledby="generateBillModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="generateBillModalLabel">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i> Generate Bill
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="generateBillForm">
                @csrf
                <input type="hidden" name="patient_id" id="gbill_patient_id">
                <input type="hidden" name="redirect_action" id="gbill_redirect_action" value="print">
                <input type="hidden" name="amount" id="gbill_amount">
                <input type="hidden" name="items_json" id="gbill_items_json">
                <input type="hidden" name="payment_status" id="gbill_payment_status_val" value="pending">
                <input type="hidden" name="confirm_discount_approval" id="gbill_confirm_discount_approval" value="0">
                {{-- User discount limit percent for client-side interception (server is authoritative) --}}
                <span id="gbill_user_limit_pct" class="d-none" data-limit="{{ $discountLimitPct ?? 'null' }}"></span>
                <div id="gbill_service_hidden_inputs"></div>

                <div class="modal-body p-4">
                    <!-- Patient & Appointment Info (read-only) -->
                    <div class="row g-3 mb-4 bg-light p-3 rounded border">
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Patient</span>
                            <span class="fw-bold text-dark" id="gbill_patient_name_display">—</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Doctor</span>
                            <span class="fw-bold text-dark" id="gbill_doctor_display">—</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Department</span>
                            <span class="fw-semibold" id="gbill_department_display">—</span>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Appointment Date</span>
                            <span class="fw-semibold" id="gbill_date_display">—</span>
                        </div>
                    </div>

                    <!-- Billable Services Checklist (Organized by Department / Service Category) -->
                    <div class="col-12 mb-3 d-none" id="gbill_services_section">
                        <div class="card border-0 shadow-sm bg-light">
                            <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list-check text-danger me-2"></i> Billable Services for Appointment / Patient</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="checkbox" id="gbill_check_all_services" checked>
                                        <label class="form-check-label small fw-bold text-dark" for="gbill_check_all_services">Select All</label>
                                    </div>
                                    <span class="badge bg-secondary" id="gbill_services_count">0 services available</span>
                                </div>
                            </div>
                            <div class="card-body p-3" id="gbill_services_body">
                                <!-- Dynamic Department / Service Category Tables -->
                            </div>
                        </div>
                    </div>

                    <!-- Bill Details Below Services -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Discount ($)</label>
                            <input type="number" step="0.01" name="discount_amount" id="gbill_discount" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center justify-content-between">
                                <label class="form-label fw-bold mb-0">Tax (%)</label>
                                <div class="form-check form-switch p-0 m-0">
                                    <input class="form-check-input" type="checkbox" id="gbill_tax_toggle" style="margin-left: 0;">
                                </div>
                            </div>
                            <input type="number" step="0.01" name="tax_percent" id="gbill_tax_percent" class="form-control mt-1" value="0.00" min="0" disabled>
                        </div>

                        <!-- Discount Account Group (required when discount > 0) -->
                        <div class="col-12" id="gbill_discount_account_group" style="display:none;">
                            <label class="form-label fw-bold">Discount Account <span class="text-danger">*</span></label>
                            <select name="discount_account_id" id="gbill_discount_account_id" class="form-select">
                                <option value="">-- Select Discount Account --</option>
                                @if(isset($discountAccounts))
                                    @foreach($discountAccounts as $dAcc)
                                        <option value="{{ $dAcc->id }}">{{ $dAcc->code }} - {{ $dAcc->name }} ({{ ucfirst($dAcc->type) }})</option>
                                    @endforeach
                                @endif
                            </select>
                            <div class="form-text text-muted small">Select the General Ledger account to record the discount expense (payment methods excluded).</div>
                        </div>
                        
                        <!-- Paid Amount (shown if Paid or Partial) -->
                        <div class="col-md-4" id="gbill_paid_amount_group" style="display:none;">
                            <label class="form-label fw-bold">Paid Amount ($) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="paid_amount" id="gbill_paid_amount" class="form-control" min="0" placeholder="0.00">
                        </div>

                        <!-- Payment Status Select -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Payment Status <span class="text-danger">*</span></label>
                            <select id="gbill_payment_status_select" class="form-select" required>
                                <option value="pending">Pending (Unpaid)</option>
                                <option value="partial">Partially Paid (Partial)</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>

                        <!-- Payment Method (shown only if Paid or Partial) -->
                        <div class="col-md-6" id="gbill_payment_method_group" style="display:none;">
                            <label class="form-label fw-bold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="gbill_payment_method" class="form-select">
                                <option value="">Select method...</option>
                                <option value="cash">Cash</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="insurance">Insurance</option>
                            </select>
                        </div>

                        <!-- Destination Account (shown only if Paid or Partial) -->
                        <div class="col-12" id="gbill_account_group" style="display:none;">
                            <label class="form-label fw-bold">Destination Account <span class="text-danger">*</span></label>
                            <select name="account_id" id="gbill_account_id" class="form-select">
                                <option value="">Select Account...</option>
                                @foreach($accounts ?? [] as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} (Balance: ${{ number_format($acc->balance, 2) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bill Date -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Bill Date <span class="text-danger">*</span></label>
                            <input type="date" name="bill_date" id="gbill_bill_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <!-- Dynamic Summary Box -->
                        <div class="col-12 mt-3 bg-light p-3 rounded border">
                            <div class="row g-2 text-center">
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Subtotal</span>
                                    <span class="fw-bold fs-5 text-dark" id="gbill_subtotal_display">$0.00</span>
                                </div>
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Grand Total</span>
                                    <span class="fw-bold fs-5 text-danger" id="gbill_total_display">$0.00</span>
                                </div>
                                <div class="col-md-4">
                                    <span class="text-muted small d-block">Remaining Balance</span>
                                    <span class="fw-bold fs-5 text-secondary" id="gbill_balance_display">$0.00</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">Notes</label>
                            <textarea name="notes" id="gbill_notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top-0 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="gbill_submit_btn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" id="gbill_spinner"></span>
                        <i class="fa-solid fa-save me-1" id="gbill_save_icon"></i> Generate Bill
                    </button>
                    <button type="submit" class="btn btn-danger-custom" id="gbill_submit_print_btn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" id="gbill_spinner_print"></span>
                        <i class="fa-solid fa-print me-1" id="gbill_print_icon"></i> Generate & Print Bill
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .no-caret::after {
        display: none !important;
    }
</style>
@endsection

@push('scripts')
<script>
// Existing prescription / lab report handlers are in the file above.
// This block adds the Generate Bill modal JS.

$(document).ready(function() {
    let gbillLoadedServices = [];
    let clickedAction = 'print';

    // ─── Generate Bill Modal ─────────────────────────────────────────
    $(document).on('click', '.open-generate-bill-btn', function() {
        const btn = $(this);
        const patientId = btn.data('patient-id');
        const appointmentId = btn.data('appointment-id');

        $('#gbill_patient_id').val(patientId);
        $('#gbill_patient_name_display').text(btn.data('patient-name') + ' (PT-' + String(patientId).padStart(5,'0') + ')');
        $('#gbill_doctor_display').text(btn.data('doctor-name'));
        $('#gbill_department_display').text(btn.data('department'));
        $('#gbill_date_display').text(btn.data('date'));

        // Reset other fields
        $('#gbill_discount').val('0');
        $('#gbill_discount_account_group').hide();
        $('#gbill_discount_account_id').val('').prop('required', false);
        
        // Reset tax toggle to OFF and value to 0.00
        $('#gbill_tax_toggle').prop('checked', false);
        $('#gbill_tax_percent').val('0.00').prop('disabled', true);
        
        // Reset notes
        $('#gbill_notes').val('');

        $('#gbill_payment_status_select').val('pending');
        $('#gbill_payment_status_val').val('pending');
        
        $('#gbill_payment_method').val('').removeAttr('required');
        $('#gbill_payment_method_group').hide();
        $('#gbill_account_id').val('').removeAttr('required');
        $('#gbill_account_group').hide();
        
        $('#gbill_paid_amount').val('0.00').removeAttr('required');
        $('#gbill_paid_amount_group').hide();
        
        gbillLoadedServices = [];
        $('#gbill_services_section').addClass('d-none');
        $('#gbill_services_body').empty();
        $('#gbill_service_hidden_inputs').empty();

        // Fetch patient's billable services for this appointment / patient
        $.ajax({
            url: "{{ route('bills.appointment_services') }}",
            type: 'GET',
            data: {
                patient_id: patientId,
                appointment_id: appointmentId
            },
            success: function(response) {
                if (response.success && response.services && response.services.length > 0) {
                    gbillLoadedServices = response.services;
                    $('#gbill_services_section').removeClass('d-none');
                    $('#gbill_services_count').text(gbillLoadedServices.length + ' service(s) found');

                    const categoryMeta = {
                        lab:          { title: 'Lab Tests', icon: 'fa-solid fa-flask text-success', badge: 'bg-success' },
                        radiology:    { title: 'Radiology', icon: 'fa-solid fa-x-ray text-info', badge: 'bg-info' },
                        consultation: { title: 'Consultation', icon: 'fa-solid fa-user-doctor text-primary', badge: 'bg-primary' },
                        anc_visit:    { title: 'Maternal & Child — ANC Visits', icon: 'fa-solid fa-person-pregnant text-danger', badge: 'bg-danger' },
                        delivery:     { title: 'Maternity — Deliveries', icon: 'fa-solid fa-baby text-warning', badge: 'bg-warning text-dark' },
                        operation:    { title: 'Operations / Procedures', icon: 'fa-solid fa-scissors text-danger', badge: 'bg-danger' },
                        ambulance:    { title: 'Ambulance Services', icon: 'fa-solid fa-truck-medical text-dark', badge: 'bg-dark' },
                        blood_bank:   { title: 'Blood Bank', icon: 'fa-solid fa-droplet text-danger', badge: 'bg-danger' },
                        emergency:    { title: 'Emergency Services', icon: 'fa-solid fa-truck-medical text-warning', badge: 'bg-warning text-dark' },
                        other:        { title: 'Other Services', icon: 'fa-solid fa-clipboard-list text-secondary', badge: 'bg-secondary' }
                    };

                    const orderedCatKeys = ['lab', 'radiology', 'consultation', 'anc_visit', 'delivery', 'operation', 'ambulance', 'blood_bank', 'emergency', 'other'];
                    const groups = {};
                    orderedCatKeys.forEach(k => { groups[k] = []; });

                    gbillLoadedServices.forEach((svc, index) => {
                        const cat = categoryMeta[svc.type] ? svc.type : 'other';
                        groups[cat].push({ svc: svc, index: index });
                    });

                    let sectionsHtml = '';
                    orderedCatKeys.forEach(catKey => {
                        const items = groups[catKey];
                        if (items && items.length > 0) {
                            const meta = categoryMeta[catKey];
                            sectionsHtml += `
                            <div class="card border mb-3 shadow-none bg-white">
                                <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark small"><i class="${meta.icon} me-2"></i>${meta.title}</span>
                                    <span class="badge bg-white text-dark border">${items.length} item(s)</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead class="table-light" style="font-size: 0.8rem;">
                                            <tr>
                                                <th style="width: 40px;" class="text-center">#</th>
                                                <th>Service / Test Name</th>
                                                <th style="width: 140px;">Status</th>
                                                <th class="text-end pe-3" style="width: 155px;">Amount ($)</th>
                                            </tr>
                                        </thead>
                                        <tbody>`;

                            items.forEach(item => {
                                const svc = item.svc;
                                const index = item.index;
                                const isChecked = svc.default_checked ? 'checked' : '';
                                const statusBadge = svc.is_paid ? 'bg-success' : (svc.is_billed ? 'bg-secondary' : 'bg-warning text-dark');
                                const rowClass = (svc.is_paid || svc.is_billed) ? 'table-light opacity-75' : '';

                                sectionsHtml += `
                                            <tr class="${rowClass}">
                                                <td class="text-center">
                                                    <input type="checkbox" class="form-check-input gbill-service-checkbox" data-index="${index}" data-cost="${svc.cost}" ${isChecked} ${svc.is_paid || svc.is_billed ? 'disabled' : ''}>
                                                </td>
                                                <td class="fw-semibold text-dark">${svc.name}</td>
                                                <td><span class="badge ${statusBadge}">${svc.status_note || 'Available'}</span></td>
                                                <td class="text-end pe-3" style="width: 140px;">
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text py-0 px-1 bg-light text-muted fw-semibold">$</span>
                                                        <input type="number" step="0.01" min="0" 
                                                               class="form-control form-control-sm text-end fw-bold gbill-service-cost-input" 
                                                               style="max-width: 90px;" 
                                                               data-index="${index}" 
                                                               value="${parseFloat(svc.cost || 0).toFixed(2)}" 
                                                               ${svc.is_paid || svc.is_billed ? 'disabled' : ''}>
                                                    </div>
                                                </td>
                                            </tr>`;
                            });

                            sectionsHtml += `
                                        </tbody>
                                    </table>
                                </div>
                            </div>`;
                        }
                    });

                    $('#gbill_services_body').html(sectionsHtml);
                    $('#gbill_check_all_services').prop('checked', true);
                    gbillRecalculate();
                } else {
                    $('#gbill_services_section').addClass('d-none');
                    $('#gbill_services_body').empty();
                    $('#gbill_service_hidden_inputs').empty();
                    gbillLoadedServices = [];
                    gbillRecalculate();
                }
            },
            error: function() {
                $('#gbill_services_section').addClass('d-none');
                $('#gbill_services_body').empty();
                gbillRecalculate();
            }
        });

        bootstrap.Modal.getOrCreateInstance(document.getElementById('generateBillModal')).show();
    });

    // Master check/uncheck all
    $(document).on('change', '#gbill_check_all_services', function() {
        const isChecked = $(this).is(':checked');
        $('.gbill-service-checkbox:not(:disabled)').prop('checked', isChecked);
        gbillRecalculate();
    });

    // Individual service checkbox toggle
    $(document).on('change', '.gbill-service-checkbox', function() {
        const totalEligible = $('.gbill-service-checkbox:not(:disabled)').length;
        const totalChecked = $('.gbill-service-checkbox:not(:disabled):checked').length;
        $('#gbill_check_all_services').prop('checked', totalEligible > 0 && totalChecked === totalEligible);
        gbillRecalculate();
    });

    // Recalculate when user edits an individual line item amount
    $(document).on('input change', '.gbill-service-cost-input', function() {
        const index = $(this).data('index');
        let newCost = parseFloat($(this).val()) || 0;
        if (newCost < 0) newCost = 0;
        if (gbillLoadedServices[index]) {
            gbillLoadedServices[index].cost = newCost;
        }
        gbillRecalculate();
    });

    function gbillRecalculate() {
        let totalCharges = 0;
        let hiddenInputs = '';
        let selectedItems = [];
        let labReportCosts = {};

        $('.gbill-service-checkbox:checked').each(function() {
            const index = $(this).data('index');
            const svc = gbillLoadedServices[index];
            if (svc) {
                const costInput = $(`.gbill-service-cost-input[data-index="${index}"]`);
                let cost = costInput.length > 0 ? (parseFloat(costInput.val()) || 0) : (parseFloat(svc.cost) || 0);
                if (cost < 0) cost = 0;
                totalCharges += cost;

                selectedItems.push({
                    type: svc.type,
                    id: svc.id,
                    lab_test_id: svc.lab_test_id || null,
                    name: svc.name,
                    amount: cost
                });

                if (svc.type === 'consultation') {
                    hiddenInputs += `<input type="hidden" name="appointment_id" value="${svc.id}">`;
                } else if (svc.type === 'lab') {
                    const lrId = svc.lab_report_id || svc.id;
                    labReportCosts[lrId] = (labReportCosts[lrId] || 0) + cost;
                } else if (svc.type === 'radiology') {
                    hiddenInputs += `<input type="hidden" name="radiology_requests[${svc.id}][cost]" value="${cost.toFixed(2)}">`;
                }
            }
        });

        for (const [lrId, lrCost] of Object.entries(labReportCosts)) {
            hiddenInputs += `<input type="hidden" name="lab_reports[${lrId}][cost]" value="${lrCost.toFixed(2)}">`;
        }

        $('#gbill_service_hidden_inputs').html(hiddenInputs);

        if (selectedItems.length > 0) {
            $('#gbill_items_json').val(JSON.stringify(selectedItems));
        } else {
            $('#gbill_items_json').val('');
        }

        $('#gbill_amount').val(totalCharges.toFixed(2));
        $('#gbill_subtotal_display').text('$' + totalCharges.toFixed(2));

        const discount = parseFloat($('#gbill_discount').val()) || 0;
        if (discount > 0) {
            $('#gbill_discount_account_group').show();
            $('#gbill_discount_account_id').prop('required', true);
        } else {
            $('#gbill_discount_account_group').hide();
            $('#gbill_discount_account_id').prop('required', false).val('');
        }
        const tax = parseFloat($('#gbill_tax_percent').val()) || 0;
        
        const afterDisc = Math.max(totalCharges - discount, 0);
        const taxAmt = afterDisc * (tax / 100);
        const total = afterDisc + taxAmt;
        
        $('#gbill_total_display').text('$' + total.toFixed(2));

        const status = $('#gbill_payment_status_select').val();
        if (status === 'paid') {
            $('#gbill_paid_amount').val(total.toFixed(2));
        }

        const paidAmount = parseFloat($('#gbill_paid_amount').val()) || 0;
        const balance = Math.max(total - paidAmount, 0);
        $('#gbill_balance_display').text('$' + balance.toFixed(2));
    }

    $(document).on('change', '#gbill_payment_status_select', function() {
        const status = $(this).val();
        $('#gbill_payment_status_val').val(status);
        if (status === 'paid' || status === 'partial') {
            $('#gbill_payment_method_group').show();
            $('#gbill_payment_method').attr('required', 'true');
            $('#gbill_account_group').show();
            $('#gbill_account_id').attr('required', 'true');
            $('#gbill_paid_amount_group').show();
            if (status === 'paid') {
                $('#gbill_paid_amount').attr('readonly', 'true').removeAttr('required');
            } else {
                $('#gbill_paid_amount').removeAttr('readonly').attr('required', 'true');
            }
        } else {
            $('#gbill_payment_method_group').hide();
            $('#gbill_payment_method').removeAttr('required').val('');
            $('#gbill_account_group').hide();
            $('#gbill_account_id').removeAttr('required').val('');
            $('#gbill_paid_amount_group').hide();
            $('#gbill_paid_amount').val('0.00').removeAttr('required');
        }
        gbillRecalculate();
    });

    $(document).on('change', '#gbill_tax_toggle', function() {
        if (this.checked) {
            $('#gbill_tax_percent').prop('disabled', false).val('5.00');
        } else {
            $('#gbill_tax_percent').prop('disabled', true).val('0.00');
        }
        gbillRecalculate();
    });

    $(document).on('input change', '#gbill_discount', function() {
        gbillRecalculate();
    });

    // Detect clicked action button
    $('#gbill_submit_btn').on('click', function() {
        clickedAction = 'index';
        $('#gbill_redirect_action').val('index');
    });

    $('#gbill_submit_print_btn').on('click', function() {
        clickedAction = 'print';
        $('#gbill_redirect_action').val('print');
    });

    $('#generateBillForm').on('submit', function(e) {
        e.preventDefault();
        
        const activeBtn = (clickedAction === 'print') ? $('#gbill_submit_print_btn') : $('#gbill_submit_btn');
        const spinner = (clickedAction === 'print') ? $('#gbill_spinner_print') : $('#gbill_spinner');
        const icon = (clickedAction === 'print') ? $('#gbill_print_icon') : $('#gbill_save_icon');
        
        $('.btn-danger-custom, .btn-primary, .btn-secondary').prop('disabled', true);
        spinner.removeClass('d-none');
        icon.addClass('d-none');

        // Temporarily enable tax_percent so it is included in serialize()
        $('#gbill_tax_percent').prop('disabled', false);
        const formData = $(this).serialize();
        // Restore disabled state based on toggle status
        if (!$('#gbill_tax_toggle').is(':checked')) {
            $('#gbill_tax_percent').prop('disabled', true);
        }

        $.ajax({
            url: "{{ route('bills.store') }}",
            type: 'POST',
            data: formData,
            success: function(resp) {
                $('.btn-danger-custom, .btn-primary, .btn-secondary').prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                $('#generateBillModal').modal('hide');

                let billId = resp.bill_id || resp.id || null;
                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });
                Toast.fire({ icon: 'success', title: resp.message || 'Bill generated successfully!' });

                if (clickedAction === 'print' && billId) {
                    // Print in the current page using a hidden iframe — no new tab
                    const printUrl = '{{ url("bills") }}/' + billId + '?print=true';
                    let iframe = document.getElementById('gbill_print_frame');
                    if (iframe) {
                        iframe.remove();
                    }
                    iframe = document.createElement('iframe');
                    iframe.id = 'gbill_print_frame';
                    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;z-index:-1;';
                    document.body.appendChild(iframe);

                    iframe.onload = function() {
                        setTimeout(function() {
                            try {
                                iframe.contentWindow.focus();
                                iframe.contentWindow.print();
                            } catch(err) {
                                console.warn('iframe print failed:', err);
                            }
                        }, 300);
                    };
                    iframe.src = printUrl;

                    // Dynamically refresh the queue table in place without reloading/leaving page
                    currentQueueHash = 'FORCE_UPDATE';
                    pollQueue();
                } else {
                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            },
            error: function(xhr) {
                $('.btn-danger-custom, .btn-primary, .btn-secondary').prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                // Phase 4: Approval confirmation required
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.requires_approval_confirmation) {
                    const rj = xhr.responseJSON;
                    Swal.fire({
                        icon: 'warning',
                        title: 'Discount Exceeds Your Authorization',
                        html: `The entered discount of <strong>$${parseFloat(rj.discount_amount).toFixed(2)} (${parseFloat(rj.discount_percent).toFixed(1)}%)</strong> exceeds your authorized limit.<br><br>Submitting will place this bill in <em>Pending Manager Approval</em> status. No accounting entries or payments will be posted until a manager approves.`,
                        showCancelButton: true,
                        confirmButtonText: '<i class="fa-solid fa-paper-plane me-1"></i> Submit for Approval',
                        cancelButtonText: '<i class="fa-solid fa-arrow-left me-1"></i> Go Back / Correct Discount',
                        confirmButtonColor: '#1976d2',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: false,
                        allowOutsideClick: false,
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            $('#gbill_confirm_discount_approval').val('1');
                            $('#generateBillForm').trigger('submit'); // re-submit with confirmation
                        } else {
                            $('#gbill_confirm_discount_approval').val('0');
                        }
                    });
                    return;
                }

                let msg = 'Failed to generate bill. Please check your inputs.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).flat().join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({ icon: 'error', title: 'Error', html: msg, confirmButtonColor: '#d32f2f' });
            }
        });
    });
});
</script>
@endpush

@push('scripts')
<script>
// ─── Structured Prescription Modal (Queue) ──────────────────────────────────
// Mirrors the create.blade.php presRx module but scoped to pres-rx-* classes
// inside #prescriptionModal, to avoid conflicts with any other JS on the page.
(function presRxModal() {
    'use strict';

    const FREQ_OPTIONS = `
        <option value="">Select...</option>
        <option value="OD — Once Daily">OD — Once Daily</option>
        <option value="BD — Twice Daily">BD — Twice Daily</option>
        <option value="TID — Three Times Daily">TID — Three Times Daily</option>
        <option value="QID — Four Times Daily">QID — Four Times Daily</option>
        <option value="SOS / PRN — As Needed">SOS / PRN — As Needed</option>
        <option value="Weekly">Weekly</option>
        <option value="_custom">Custom...</option>
    `;

    const ROUTE_OPTIONS = `
        <option value="">Select route...</option>
        <option value="Oral">Oral</option>
        <option value="IV">IV</option>
        <option value="IM">IM</option>
        <option value="SC">SC</option>
        <option value="Topical">Topical</option>
        <option value="Inhalation">Inhalation</option>
        <option value="Sublingual">Sublingual</option>
        <option value="Rectal">Rectal</option>
        <option value="Ophthalmic">Ophthalmic</option>
        <option value="Otic">Otic</option>
        <option value="Nasal">Nasal</option>
        <option value="Transdermal">Transdermal</option>
    `;

    // Capture medicine options HTML from the first rendered row
    const MED_OPTIONS_HTML = (function() {
        const sel = document.querySelector('#pres-rx-items-body .pres-rx-med-select');
        return sel ? sel.innerHTML : '<option value="">Search medicine...</option>';
    })();

    let presRxRowIndex = 1;

    function initPresMedSelect($el) {
        if (typeof $.fn.select2 !== 'undefined') {
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search medicine...',
                dropdownParent: $('#prescriptionModal'),
                allowClear: true
            });
        }
    }

    function presRxAddRow() {
        const idx = presRxRowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'pres-rx-item-row';
        tr.innerHTML = `
            <td class="text-center text-muted pres-rx-row-num fw-semibold"></td>
            <td>
                <input type="hidden" name="items[${idx}][medicine_id]" class="pres-rx-med-id">
                <select class="form-select form-select-sm pres-rx-med-select" name="items[${idx}][medication_select]" autocomplete="off">
                    ${MED_OPTIONS_HTML}
                </select>
                <input type="text" class="form-control form-control-sm mt-1 pres-rx-med-custom d-none" name="items[${idx}][medication_name]" placeholder="Type medication name..." maxlength="200">
            </td>
            <td><input type="text" class="form-control form-control-sm" name="items[${idx}][quantity]" placeholder="e.g. 20 tablets" maxlength="100"></td>
            <td>
                <select class="form-select form-select-sm pres-rx-freq-select" name="items[${idx}][frequency]">${FREQ_OPTIONS}</select>
                <input type="text" class="form-control form-control-sm mt-1 pres-rx-freq-custom d-none" placeholder="Enter frequency..." maxlength="100">
            </td>
            <td><select class="form-select form-select-sm pres-rx-route-select" name="items[${idx}][route_instruction]">${ROUTE_OPTIONS}</select></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger pres-rx-remove-row" title="Remove row"><i class="fa-solid fa-times"></i></button>
            </td>
        `;
        document.getElementById('pres-rx-items-body').appendChild(tr);
        initPresMedSelect($(tr).find('.pres-rx-med-select'));
        presRxBindRowEvents(tr);
        presRxRenumberRows();
    }

    function presRxRemoveRow(btn) {
        const tbody = document.getElementById('pres-rx-items-body');
        if (tbody.querySelectorAll('.pres-rx-item-row').length <= 1) {
            Swal.fire({
                icon: 'info',
                title: 'Notice',
                text: 'At least one medication row is required.',
                confirmButtonColor: '#d32f2f'
            });
            return;
        }
        btn.closest('.pres-rx-item-row').remove();
        presRxRenumberRows();
    }

    function presRxRenumberRows() {
        document.querySelectorAll('#pres-rx-items-body .pres-rx-item-row').forEach((tr, i) => {
            const numCell = tr.querySelector('.pres-rx-row-num');
            if (numCell) numCell.textContent = i + 1;
        });
    }

    function presRxBindRowEvents(tr) {
        const $tr = $(tr);
        const $medSel = $tr.find('.pres-rx-med-select');
        const $medId = $tr.find('.pres-rx-med-id');
        const $medCustom = $tr.find('.pres-rx-med-custom');

        $medSel.off('change.presRxMed').on('change.presRxMed', function() {
            const val = $(this).val();
            if (val === '_custom') {
                $medCustom.removeClass('d-none').prop('required', true).val('').focus();
                $medId.val('');
            } else if (val) {
                $medCustom.addClass('d-none').prop('required', false);
                const opt = this.options[this.selectedIndex];
                const medName = opt ? ($(opt).data('name') || $(opt).text().replace(/\s*\(Stock:.*\)/, '').trim()) : '';
                $medId.val(val);
                $medCustom.val(medName);
            } else {
                $medCustom.addClass('d-none').prop('required', false).val('');
                $medId.val('');
            }
        });

        const $freqSel = $tr.find('.pres-rx-freq-select');
        const $freqCustom = $tr.find('.pres-rx-freq-custom');
        $freqSel.off('change.presRxFreq').on('change.presRxFreq', function() {
            if ($(this).val() === '_custom') {
                $freqCustom.removeClass('d-none').prop('required', true).focus();
            } else {
                $freqCustom.addClass('d-none').prop('required', false).val('');
            }
        });

        $tr.find('.pres-rx-remove-row').off('click.presRxDel').on('click.presRxDel', function() {
            presRxRemoveRow(this);
        });
    }

    function presRxPrepareSubmit() {
        $('#pres-rx-items-body .pres-rx-item-row').each(function() {
            const $row = $(this);
            const $freqSel = $row.find('.pres-rx-freq-select');
            const $freqCustom = $row.find('.pres-rx-freq-custom');
            if ($freqSel.val() === '_custom') {
                const selName = $freqSel.attr('name');
                $freqSel.attr('name', '');
                $freqCustom.attr('name', selName);
            }

            const $medSel = $row.find('.pres-rx-med-select');
            const $medCustom = $row.find('.pres-rx-med-custom');
            if ($medSel.val() && $medSel.val() !== '_custom') {
                const opt = $medSel[0].options[$medSel[0].selectedIndex];
                const name = opt ? ($(opt).data('name') || $(opt).text().replace(/\s*\(Stock:.*\)/, '').trim()) : '';
                $medCustom.val(name);
            }
        });

        // Build plain-text medicines_list for storeAjax legacy-text field
        const lines = [];
        $('#pres-rx-items-body .pres-rx-item-row').each(function(i) {
            const $row = $(this);
            const name = $row.find('.pres-rx-med-custom').val().trim();
            if (!name) return;
            const qty   = $row.find('[name$="[quantity]"]').val().trim();
            const freq  = $row.find('[name$="[frequency]"]').val() || $row.find('.pres-rx-freq-custom').val();
            const route = $row.find('[name$="[route_instruction]"]').val().trim();
            const parts = [qty, freq, route].filter(Boolean);
            lines.push((i + 1) + '. ' + name + (parts.length ? ' — ' + parts.join(', ') : ''));
        });
        $('#pres-rx-medicines-list-hidden').val(lines.join('\n'));
    }

    // Reset the table to a single blank row when modal opens
    window.presRxReset = function() {
        const tbody = document.getElementById('pres-rx-items-body');
        if (!tbody) return;
        tbody.innerHTML = '';
        presRxRowIndex = 0;
        presRxAddRow();
        presRxRowIndex = 1;
    };

    // Init on DOM ready
    $(document).ready(function() {
        // Bind events and init Select2 on the initial pre-rendered row
        $('#pres-rx-items-body .pres-rx-item-row').each(function() {
            initPresMedSelect($(this).find('.pres-rx-med-select'));
            presRxBindRowEvents(this);
        });

        // Add row button
        $('#pres-rx-add-row').on('click', presRxAddRow);

        // Hook form submit to finalize data
        $('#prescriptionForm').on('submit', presRxPrepareSubmit);
    });
})();

$(document).ready(function() {
    // Initialize Select2 in Lab Report Modal
    $('#lab_test_ids').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search and select lab tests...',
        dropdownParent: $('#labReportModal'),
        allowClear: true,
        width: '100%'
    });

    // Initialize Select2 for Discount Account in Generate Bill Modal (#5)
    $('#gbill_discount_account_id').select2({
        theme: 'bootstrap-5',
        placeholder: '-- Select Discount Account --',
        dropdownParent: $('#generateBillModal'),
        allowClear: true,
        width: '100%'
    });

    // Populate and open Prescription Modal (delegated — works after DataTable re-renders)
    $(document).on('click', '.open-prescription-btn', function(e) {
        e.stopPropagation(); // prevent dropdown from interfering
        const btn = $(this);

        $('#pres_appointment_id').val(btn.data('appointment-id'));
        $('#pres_patient_id').val(btn.data('patient-id'));
        $('#pres_doctor_id').val(btn.data('doctor-id'));

        $('#pres_patient_name_display').text(btn.data('patient-name') + ' (ID: PT-' + String(btn.data('patient-id')).padStart(5, '0') + ')');
        $('#pres_doctor_name_display').text(btn.data('doctor-name'));
        $('#pres_department_name_display').text(btn.data('department-name'));

        // Default to appointment date
        $('#pres_prescribed_date').val(btn.data('date'));

        // Reset structured medication table and notes
        if (typeof window.presRxReset === 'function') window.presRxReset();
        $('#pres_notes').val('');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('prescriptionModal')).show();
    });

    let presClickedAction = 'save';
    $('#submitPrescriptionBtn').on('click', function() {
        presClickedAction = 'save';
    });
    $('#submitPrescriptionPrintBtn').on('click', function() {
        presClickedAction = 'print';
    });

    // Submit Prescription Form
    $('#prescriptionForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const spinner = (presClickedAction === 'print') ? $('#pres_spinner_print') : $('#pres_spinner');
        const icon    = (presClickedAction === 'print') ? $('#pres_print_icon')   : $('#pres_save_icon');

        // Disable buttons to prevent duplicate submit
        $('#submitPrescriptionBtn, #submitPrescriptionPrintBtn, .btn-secondary').prop('disabled', true);
        spinner.removeClass('d-none');
        icon.addClass('d-none');

        $.ajax({
            url: "{{ route('prescriptions.storeAjax') }}",
            type: "POST",
            data: form.serialize(),
            success: function(response) {
                $('#submitPrescriptionBtn, #submitPrescriptionPrintBtn, .btn-secondary').prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                if (response.success) {
                    $('#prescriptionModal').modal('hide');

                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });

                    if (presClickedAction === 'print' && response.prescription_id) {
                        const printUrl = '{{ url("prescriptions") }}/' + response.prescription_id + '?print=true';
                        let iframe = document.getElementById('pres_print_frame');
                        if (iframe) { iframe.remove(); }
                        iframe = document.createElement('iframe');
                        iframe.id = 'pres_print_frame';
                        iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;z-index:-1;';
                        document.body.appendChild(iframe);

                        iframe.onload = function() {
                            setTimeout(function() {
                                try {
                                    iframe.contentWindow.focus();
                                    iframe.contentWindow.print();
                                } catch(err) {
                                    console.warn('Prescription iframe print failed:', err);
                                }
                            }, 300);
                        };
                        iframe.src = printUrl;

                        currentQueueHash = 'FORCE_UPDATE';
                        pollQueue();
                    } else {
                        setTimeout(function() { window.location.reload(); }, 1000);
                    }
                }
            },
            error: function(xhr) {
                $('#submitPrescriptionBtn, #submitPrescriptionPrintBtn, .btn-secondary').prop('disabled', false);
                spinner.addClass('d-none');
                icon.removeClass('d-none');

                let errorMsg = 'Something went wrong. Please check fields.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).map(err => err.join('<br>')).join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: errorMsg,
                    confirmButtonColor: '#d32f2f'
                });
            }
        });
    });

    // Populate and open Lab Report Modal (delegated — works after DataTable re-renders)
    $(document).on('click', '.open-lab-report-btn', function(e) {
        e.stopPropagation(); // prevent dropdown from interfering
        const btn = $(this);

        $('#lab_appointment_id').val(btn.data('appointment-id'));
        $('#lab_patient_id').val(btn.data('patient-id'));
        $('#lab_doctor_id').val(btn.data('doctor-id'));

        $('#lab_patient_name_display').text(btn.data('patient-name') + ' (ID: PT-' + String(btn.data('patient-id')).padStart(5, '0') + ')');
        $('#lab_patient_age_display').text(btn.data('patient-age') || '-');
        $('#lab_patient_gender_display').text(btn.data('patient-gender') || '-');
        $('#lab_doctor_name_display').text(btn.data('doctor-name'));
        $('#lab_visit_date_display').text(btn.data('date'));

        // Default test date to today's date
        const today = new Date().toISOString().split('T')[0];
        $('#lab_test_date').val(today);

        // Clear inputs
        $('#lab_test_ids').val(null).trigger('change');
        $('#lab_status').val('pending');
        $('#lab_report_file').val('');
        $('#lab_result_summary').val('');
        $('#lab_doctor_notes').val('');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('labReportModal')).show();
    });

    // Submit Lab Report Form
    $('#labReportForm').on('submit', function(e) {
        e.preventDefault();

        const form = this;
        const submitBtn = $('#submitLabReportBtn');
        const spinner = $('#lab_spinner');
        const saveIcon = $('#lab_save_icon');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        saveIcon.addClass('d-none');

        const labStatus = $('#lab_status');
        const wasDisabled = labStatus.is(':disabled');
        if (wasDisabled) {
            labStatus.prop('disabled', false);
        }
        const formData = new FormData(form);
        if (wasDisabled) {
            labStatus.prop('disabled', true);
        }

        $.ajax({
            url: "{{ route('lab_reports.storeAjax') }}",
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                if (response.success) {
                    $('#labReportModal').modal('hide');
                    
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });

                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                let errorMsg = 'Something went wrong. Please check fields.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).map(err => err.join('<br>')).join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: errorMsg,
                    confirmButtonColor: '#d32f2f'
                });
            }
        });
    });
    // Populate and open Radiology Request Modal
    $(document).on('click', '.open-radiology-request-btn', function(e) {
        e.stopPropagation();
        const btn = $(this);

        $('#rad_appointment_id').val(btn.data('appointment-id'));
        $('#rad_patient_id').val(btn.data('patient-id'));
        $('#rad_doctor_id').val(btn.data('doctor-id'));

        $('#rad_patient_name_display').text(btn.data('patient-name'));
        $('#rad_patient_id_display').text('PT-' + String(btn.data('patient-id')).padStart(5, '0'));
        $('#rad_patient_age_display').text(btn.data('patient-age'));
        $('#rad_patient_gender_display').text(btn.data('patient-gender'));
        $('#rad_doctor_name_display').text(btn.data('doctor-name') ? 'Dr. ' + btn.data('doctor-name') : 'N/A');
        $('#rad_visit_date_display').text(btn.data('date'));

        // Default request date to today
        const today = new Date().toISOString().split('T')[0];
        $('#rad_request_date').val(today);

        // Clear other fields
        $('#rad_service_type').val('xray');
        $('#rad_service_name').val('');
        $('#rad_technician_id').val('');
        $('#rad_clinical_notes').val('');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('radiologyRequestModal')).show();
    });

    // Submit Radiology Request Form
    $('#radiologyRequestForm').on('submit', function(e) {
        e.preventDefault();

        const form = $(this);
        const submitBtn = $('#submitRadiologyRequestBtn');
        const spinner = $('#rad_spinner');
        const saveIcon = $('#rad_save_icon');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        saveIcon.addClass('d-none');

        $.ajax({
            url: "{{ route('radiology.storeAjax') }}",
            type: "POST",
            data: form.serialize(),
            success: function(response) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                if (response.success) {
                    $('#radiologyRequestModal').modal('hide');

                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    Toast.fire({
                        icon: 'success',
                        title: response.message
                    });

                    setTimeout(function() {
                        window.location.reload();
                    }, 1000);
                }
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
                saveIcon.removeClass('d-none');

                let errorMsg = 'Something went wrong. Please check fields.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMsg = Object.values(xhr.responseJSON.errors).map(err => err.join('<br>')).join('<br>');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: errorMsg,
                    confirmButtonColor: '#d32f2f'
                });
            }
        });
    });
    // Real-Time Queue Polling (every 20 seconds)
    let currentQueueHash = '';
    function pollQueue() {
        $.ajax({
            url: "{{ route('queue.live') }}",
            type: "GET",
            dataType: "json",
            success: function(data) {
                if (currentQueueHash === '') {
                    currentQueueHash = data.hash;
                    return;
                }
                
                // If hash changed, update the table
                if (data.hash !== currentQueueHash) {
                    currentQueueHash = data.hash;
                    
                    let table = $('.datatable').DataTable();
                    let state = {
                        search: table.search(),
                        page: table.page()
                    };
                    
                    table.destroy();
                    $('#queueTableBody').html(data.html);
                    
                    let newTable = $('.datatable').DataTable({
                        responsive: true,
                        order: [],
                        pageLength: 10,
                        dom: '<"row align-items-center mb-3"<"col-md-4"l><"col-md-4 text-md-center text-start mb-2 mb-md-0"B><"col-md-4 text-md-end text-start"f>><"row"<"col-12"rt>><"row mt-2"<"col-sm-5"i><"col-sm-7"p>>',
                        buttons: [
                            {
                                extend: 'excel',
                                text: '<i class="fa-solid fa-file-excel me-1"></i> Excel',
                                className: 'btn btn-sm btn-success me-1',
                                exportOptions: { columns: ':not(:last-child)' }
                            },
                            {
                                extend: 'pdf',
                                text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF',
                                className: 'btn btn-sm btn-danger me-1',
                                exportOptions: { columns: ':not(:last-child)' }
                            },
                            {
                                extend: 'print',
                                text: '<i class="fa-solid fa-print me-1"></i> Print',
                                className: 'btn btn-sm btn-secondary',
                                exportOptions: { columns: ':not(:last-child)' }
                            }
                        ],
                        language: {
                            search: "<i class='fa-solid fa-magnifying-glass text-muted me-1'></i>",
                            searchPlaceholder: "Search records...",
                            lengthMenu: 'Show _MENU_ entries'
                        }
                    });
                    
                    if (state.search) {
                        newTable.search(state.search);
                    }
                    if (state.page) {
                        newTable.page(state.page);
                    }
                    newTable.draw(false);
                }
            },
            error: function(err) {
                console.error("Queue poll failed:", err);
            }
        });
    }
    
    // Poll every 20 seconds
    setInterval(pollQueue, 20000);

    // Quick Actions: AJAX Release for eligible billed Lab & Radiology requests
    $(document).on('click', '.queue-release-btn', function(e) {
        e.preventDefault();
        const btn = $(this);
        if (btn.data('releasing')) return;

        const url = btn.data('url');
        const billId = btn.data('bill-id');
        const releaseType = btn.data('release-type') || 'Request';
        const requestNumber = btn.data('request-number') || '';
        const originalHtml = btn.html();

        const titleText = releaseType === 'lab'
            ? `Release Lab Request${requestNumber ? ' #' + requestNumber : ''}?`
            : `Release Radiology Request${requestNumber ? ' #' + requestNumber : ''}?`;
        const bodyText = releaseType === 'lab'
            ? 'This will release the billed laboratory request directly to the Laboratory Technician.'
            : 'This will release the billed radiology request directly to the Radiology department.';

        Swal.fire({
            title: titleText,
            text: bodyText,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Release',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (!result.isConfirmed) return;

            btn.data('releasing', true).prop('disabled', true)
               .html('<i class="fa-solid fa-spinner fa-spin me-1"></i> Releasing...');

            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: '{{ csrf_token() }}',
                    bill_id: billId
                },
                success: function(resp) {
                    if (resp && resp.success) {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: resp.message || 'Released successfully!'
                        });
                        currentQueueHash = 'FORCE_UPDATE';
                        pollQueue();
                    } else {
                        btn.data('releasing', false).prop('disabled', false).html(originalHtml);
                        Swal.fire({
                            icon: 'error',
                            title: 'Release Failed',
                            text: (resp && resp.message) ? resp.message : 'Unable to complete release.',
                            confirmButtonColor: '#d32f2f'
                        });
                    }
                },
                error: function(xhr) {
                    btn.data('releasing', false).prop('disabled', false).html(originalHtml);
                    let errMsg = 'Failed to release request.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Release Failed',
                        text: errMsg,
                        confirmButtonColor: '#d32f2f'
                    });
                }
            });
        });
    });

    /* ===================================================
     * Bulk Lab Test Picker Modal
     * =================================================== */
    (function () {
        const $labTestIds   = $('#lab_test_ids');
        const pickerModal   = new bootstrap.Modal(document.getElementById('bulkLabTestPickerModal'), { backdrop: false });

        // Helper — update the "X selected" counter in modal footer and row highlights
        function updateBulkCounter() {
            const total = $('.bulk-lab-checkbox:checked').length;
            $('#bulkLabSelectedCount').text(total);
            // Sync Select All state
            const visible = $('.bulk-lab-item:not(.d-none) .bulk-lab-checkbox');
            $('#bulkLabSelectAll').prop('checked', visible.length > 0 && visible.filter(':checked').length === visible.length);

            // Highlight selected rows
            $('.bulk-lab-checkbox').each(function() {
                $(this).closest('.bulk-lab-item').toggleClass('is-selected', $(this).is(':checked'));
            });
        }

        // Open: pre-check tests that are already selected in Select2
        $('#openBulkLabPickerBtn').on('click', function () {
            // Reset search
            $('#bulkLabSearchInput').val('');
            $('.bulk-lab-item').removeClass('d-none');
            $('.bulk-category-group').removeClass('d-none');
            $('#bulkLabNoResults').addClass('d-none');

            // Pre-check whatever is currently selected in the Select2
            const already = $labTestIds.val() || [];
            $('.bulk-lab-checkbox').each(function () {
                $(this).prop('checked', already.includes($(this).val()));
            });

            updateBulkCounter();
            pickerModal.show();
        });

        // Close buttons (Cancel / X)
        $('#cancelBulkLabPickerBtn, #closeBulkLabPickerBtn').on('click', function () {
            pickerModal.hide();
        });

        // Live search / filter with category awareness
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
            // reset select-all state after filtering
            $('#bulkLabSelectAll').prop('checked', false);
        });

        // Select All (only visible items)
        $('#bulkLabSelectAll').on('change', function () {
            const checked = $(this).is(':checked');
            $('.bulk-lab-item:not(.d-none) .bulk-lab-checkbox').prop('checked', checked);
            updateBulkCounter();
        });

        // Individual checkbox changes update counter
        $(document).on('change', '.bulk-lab-checkbox', function () {
            updateBulkCounter();
        });

        // Click on row to toggle checkbox
        $(document).on('click', '.bulk-lab-item', function (e) {
            if ($(e.target).is('input[type="checkbox"]') || $(e.target).is('label') || $(e.target).closest('label').length) {
                return;
            }
            const $cb = $(this).find('.bulk-lab-checkbox');
            $cb.prop('checked', !$cb.is(':checked')).trigger('change');
        });

        // Apply — merge into Select2 without duplicates
        $('#applyBulkLabSelectionBtn').on('click', function () {
            const picked = [];
            $('.bulk-lab-checkbox:checked').each(function () {
                picked.push($(this).val());
            });

            if (picked.length === 0) {
                pickerModal.hide();
                return;
            }

            // Merge with any already-selected values
            const existing = $labTestIds.val() || [];
            const merged   = Array.from(new Set([...existing, ...picked]));

            $labTestIds.val(merged).trigger('change');
            pickerModal.hide();
        });
    })();
});
</script>
@endpush
