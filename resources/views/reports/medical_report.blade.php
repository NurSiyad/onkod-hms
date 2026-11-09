@extends('layouts.app')

@section('title', 'Patient Medical Report')

@section('content')
<div class="container-fluid py-4">

    {{-- ─── Page Header ─────────────────────────────────────────────────── --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-medical text-danger me-2"></i>
                Patient Medical Report
            </h2>
            <p class="text-muted small mb-0">Complete patient journey — Outpatient & Inpatient history</p>
        </div>
        @if($patient)
        <div class="d-flex gap-2 align-items-center">
            <div class="d-flex align-items-center gap-1 bg-light border rounded px-2 py-1 shadow-sm" id="paper-size-container">
                <label class="small text-muted mb-0 fw-semibold me-1"><i class="fa-solid fa-file me-1"></i>Size:</label>
                <select id="paper-size-select" class="form-select form-select-sm border-0 bg-transparent fw-bold" style="width: auto; min-width: 90px; cursor: pointer; padding-right: 20px;">
                    <option value="a4" selected>A4</option>
                    <option value="a5">A5 (Mini)</option>
                    <option value="letter">Letter</option>
                    <option value="legal">Legal</option>
                </select>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm d-print-none shadow-sm" id="btn-select-all-sections" title="Include all sections in print">
                <i class="fa-solid fa-check-double me-1"></i> All Sections
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm d-print-none shadow-sm" id="btn-deselect-all-sections" title="Exclude all sections from print">
                <i class="fa-solid fa-xmark me-1"></i> None
            </button>
            @if(auth()->user()->canShowAction('patients.medical_report'))
            <button onclick="downloadMedicalReportPDF()" class="btn btn-danger-custom shadow-sm" id="btn-download-pdf">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </button>
            @endif
            @if(auth()->user()->canShowAction('patients.medical_report'))
            <button onclick="printMedicalReport()" class="btn btn-outline-dark shadow-sm" id="btn-print-report">
                <i class="fa-solid fa-print me-1"></i> Print Report
            </button>
            @endif
        </div>
        @endif
    </div>

    {{-- ─── Filter Panel ────────────────────────────────────────────────── --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4" id="filter-panel">
        <div class="card-header bg-white border-bottom pt-3 pb-2">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-filter text-danger me-2"></i>Report Filters</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('reports.medical') }}" id="report-filter-form">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" class="form-select select2" required id="patient_id_select">
                            <option value="">— Search patient —</option>
                            @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ (isset($filters['patient_id']) && $filters['patient_id'] == $p->id) ? 'selected' : '' }}>
                                    {{ $p->full_name }} (PT-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Date From</label>
                        <input type="date" name="date_from" class="form-control"
                               value="{{ $filters['date_from'] ?? now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Date To</label>
                        <input type="date" name="date_to" class="form-control"
                               value="{{ $filters['date_to'] ?? now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Type</label>
                        <select name="type" class="form-select">
                            <option value="" {{ empty($filters['type']) ? 'selected' : '' }}>All</option>
                            <option value="outpatient" {{ ($filters['type'] ?? '') === 'outpatient' ? 'selected' : '' }}>Outpatient (OPD)</option>
                            <option value="inpatient"  {{ ($filters['type'] ?? '') === 'inpatient'  ? 'selected' : '' }}>Inpatient (IPD)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Department</label>
                        <select name="department_id" class="form-select select2">
                            <option value="">All Departments</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ ($filters['department_id'] ?? '') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Doctor</label>
                        <select name="staff_id" class="form-select select2">
                            <option value="">All Doctors</option>
                            @foreach($doctors as $doc)
                                <option value="{{ $doc->id }}" {{ ($filters['staff_id'] ?? '') == $doc->id ? 'selected' : '' }}>
                                    Dr. {{ $doc->first_name }} {{ $doc->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-danger-custom flex-fill" id="btn-generate">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Generate
                        </button>
                        <a href="{{ route('reports.medical') }}" class="btn btn-outline-secondary" title="Clear filters">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ─── No patient selected ─────────────────────────────────────────── --}}
    @if(!$patient)
    <div class="text-center py-5 text-muted">
        <i class="fa-solid fa-file-medical fs-1 text-danger mb-3 d-block"></i>
        <h5 class="fw-semibold text-dark">Select a patient to generate their medical report</h5>
        <p class="small">Use the filters above to search and select a patient.</p>
    </div>
    @else

    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    {{-- PRINTABLE REPORT AREA                                              --}}
    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    <div id="printable-report">

        {{-- Print Header --}}
        @include('partials.print_header', [
            'title'      => 'MEDICAL REPORT',
            'subtitle'   => 'Patient: ' . $patient->full_name . "\nPT-" . str_pad($patient->id, 5, '0', STR_PAD_LEFT),
            'reportDate' => now()->format('F d, Y  H:i'),
        ])

        {{-- ─── 1. Patient Information ────────────────────────────────── --}}
        <div class="report-section mb-4" data-section="patient-info">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Patient Information">
                </label>
                <i class="fa-solid fa-user-circle me-2"></i> Patient Information
            </div>
            <div class="row g-2 mt-1">
                @php
                    $age = $patient->dob ? \Carbon\Carbon::parse($patient->dob)->age . ' yrs' : 'N/A';
                @endphp
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Full Name</span>
                        <span class="report-info-value fw-semibold">{{ $patient->full_name }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Patient ID</span>
                        <span class="report-info-value">PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Date of Birth</span>
                        <span class="report-info-value">
                            {{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->format('M d, Y') : 'N/A' }}
                            @if($patient->dob) <span class="text-muted">({{ $age }})</span>@endif
                        </span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Gender</span>
                        <span class="report-info-value">{{ $patient->gender ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Blood Group</span>
                        <span class="report-info-value">
                            <span class="badge bg-danger">{{ $patient->blood_group ?? 'Unknown' }}</span>
                        </span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Phone</span>
                        <span class="report-info-value">{{ $patient->phone ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Email</span>
                        <span class="report-info-value">{{ $patient->email ?? 'N/A' }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Address</span>
                        <span class="report-info-value">{{ $patient->address ?? 'N/A' }}</span>
                    </div>
                </div>
                @if($patient->medical_history)
                <div class="col-12">
                    <div class="report-info-item">
                        <span class="report-info-label">Medical History</span>
                        <span class="report-info-value" style="white-space:pre-line">{{ $patient->medical_history }}</span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- ─── 2. Billing Summary ─────────────────────────────────────── --}}
        <div class="report-section mb-4" data-section="billing-summary">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Billing Summary">
                </label>
                <i class="fa-solid fa-receipt me-2"></i> Billing Summary
            </div>
            <div class="row g-3 mt-1">
                <div class="col-6 col-md-3">
                    <div class="report-stat-card">
                        <div class="stat-label">Total Bills</div>
                        <div class="stat-value">{{ $report['billing_summary']['total_bills'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card">
                        <div class="stat-label">Total Billed</div>
                        <div class="stat-value">{{ number_format($report['billing_summary']['total_billed'], 2) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card">
                        <div class="stat-label">Total Paid</div>
                        <div class="stat-value">{{ number_format($report['billing_summary']['total_paid'], 2) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="report-stat-card">
                        <div class="stat-label">Outstanding</div>
                        <div class="stat-value">{{ number_format($report['billing_summary']['total_outstanding'], 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ─── 3. Appointments (OPD) ──────────────────────────────────── --}}
        @if($report['appointments']->count() > 0)
        <div class="report-section mb-4" data-section="outpatient-appointments">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Outpatient Appointments">
                </label>
                <i class="fa-solid fa-calendar-check me-2"></i>
                Outpatient Appointments ({{ $report['appointments']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Time Slot</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Consultation/Card Fee</th>
                            <th>Status</th>
                            <th>Diagnoses / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['appointments'] as $apt)
                        <tr>
                            <td class="text-muted small">APT-{{ str_pad($apt->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</td>
                            <td>{{ $apt->time_slot ?? '—' }}</td>
                            <td>{{ $apt->staff ? 'Dr. ' . $apt->staff->first_name . ' ' . ($apt->staff->last_name ?? '') : '—' }}</td>
                            <td>{{ $apt->department->name ?? '—' }}</td>
                            <td class="fw-semibold text-dark">${{ number_format($apt->card_fee ?? 0, 2) }}</td>
                            <td>
                                @php
                                    $statusColors = ['confirmed'=>'success','completed'=>'secondary','cancelled'=>'danger','pending'=>'warning'];
                                    $sc = $statusColors[$apt->status] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $sc }}">{{ ucfirst($apt->status) }}</span>
                            </td>
                            <td class="small text-muted">{{ $apt->notes ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4. Inpatient Admissions ────────────────────────────────── --}}
        @if($report['admissions']->count() > 0)
        <div class="report-section mb-4" data-section="inpatient-admissions">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Inpatient Admissions">
                </label>
                <i class="fa-solid fa-hospital-user me-2"></i>
                Inpatient Admissions ({{ $report['admissions']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Admitted</th>
                            <th>Discharged</th>
                            <th>Duration</th>
                            <th>Ward / Bed</th>
                            <th>Doctor</th>
                            <th>Diagnosis</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['admissions'] as $adm)
                        <tr>
                            <td class="text-muted small">{{ $adm->admission_number }}</td>
                            <td>{{ $adm->admission_date ? $adm->admission_date->format('d M Y') : '—' }}</td>
                            <td>{{ $adm->actual_discharge_date ? $adm->actual_discharge_date->format('d M Y') : '—' }}</td>
                            <td>{{ $adm->duration_days }} day(s)</td>
                            <td>
                                {{ $adm->ward->name ?? '—' }}
                                @if($adm->bed) / Bed {{ $adm->bed->bed_number }}@endif
                            </td>
                            <td>{{ $adm->staff ? 'Dr. ' . $adm->staff->first_name . ' ' . ($adm->staff->last_name ?? '') : '—' }}</td>
                            <td class="small">
                                {{ $adm->diagnosis ?? '—' }}
                                @if($adm->discharge_notes)
                                    <div class="mt-1 pt-1 border-top text-muted small"><strong>Discharge Notes:</strong> {{ $adm->discharge_notes }}</div>
                                @endif
                            </td>
                            <td>{!! $adm->status_badge !!}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4b. Emergency Cases ────────────────────────────────────── --}}
        @if($report['emergency_cases']->count() > 0)
        <div class="report-section mb-4" data-section="emergency-cases">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Emergency Cases">
                </label>
                <i class="fa-solid fa-truck-medical me-2"></i>
                Emergency Cases ({{ $report['emergency_cases']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Case #</th>
                            <th>Arrival Date & Time</th>
                            <th>Triage Level</th>
                            <th>Chief Complaint</th>
                            <th>Doctor</th>
                            <th>Immediate Treatment</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['emergency_cases'] as $case)
                        <tr>
                            <td class="text-muted small">ER-{{ str_pad($case->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $case->arrival_at ? $case->arrival_at->format('d M Y H:i') : '—' }}</td>
                            <td>
                                <span class="badge {{ $case->triageBadgeClass() }}">
                                    {{ ucfirst($case->triage_level) }}
                                </span>
                            </td>
                            <td class="small">{{ $case->chief_complaint ?? '—' }}</td>
                            <td>{{ $case->staff ? 'Dr. ' . $case->staff->first_name . ' ' . ($case->staff->last_name ?? '') : '—' }}</td>
                            <td class="small text-muted">{{ $case->immediate_treatment ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $case->statusBadgeClass() }}">
                                    {{ str_replace('_', ' ', ucfirst($case->status)) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4c. Vital Signs ────────────────────────────────────────── --}}
        @if($report['vital_signs']->count() > 0)
        <div class="report-section mb-4" data-section="vital-signs">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Recorded Vital Signs">
                </label>
                <i class="fa-solid fa-heart-pulse me-2"></i>
                Recorded Vital Signs ({{ $report['vital_signs']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Temp (°C)</th>
                            <th>Blood Pressure</th>
                            <th>Pulse (bpm)</th>
                            <th>Respiration (rpm)</th>
                            <th>SpO2 (%)</th>
                            <th>Weight / Height</th>
                            <th>Recorded By</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['vital_signs'] as $vital)
                        <tr>
                            <td>{{ $vital->recorded_at ? $vital->recorded_at->format('d M Y H:i') : '—' }}</td>
                            <td class="fw-semibold text-danger">{{ $vital->temperature ? $vital->temperature . ' °C' : '—' }}</td>
                            <td>{{ $vital->blood_pressure ?? '—' }}</td>
                            <td>{{ $vital->pulse ? $vital->pulse . ' bpm' : '—' }}</td>
                            <td>{{ $vital->respiration ? $vital->respiration . ' rpm' : '—' }}</td>
                            <td class="fw-semibold text-success">{{ $vital->oxygen_saturation ? $vital->oxygen_saturation . '%' : '—' }}</td>
                            <td>
                                @if($vital->weight || $vital->height)
                                    {{ $vital->weight ? $vital->weight . ' kg' : '—' }} / {{ $vital->height ? $vital->height . ' cm' : '—' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">{{ $vital->recorder->name ?? '—' }}</td>
                            <td class="small text-muted">{{ $vital->notes ?? '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4d. Nursing Notes ──────────────────────────────────────── --}}
        @if($report['nursing_notes']->count() > 0)
        <div class="report-section mb-4" data-section="nursing-notes">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Nursing Notes">
                </label>
                <i class="fa-solid fa-user-nurse me-2"></i>
                Nursing Notes ({{ $report['nursing_notes']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Note Type</th>
                            <th>Shift</th>
                            <th>Nurse</th>
                            <th>Notes & Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['nursing_notes'] as $note)
                        <tr>
                            <td>{{ $note->noted_at ? $note->noted_at->format('d M Y H:i') : '—' }}</td>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ $note->noteTypeLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $note->shiftBadgeClass() }}">
                                    {{ ucfirst($note->shift) }}
                                </span>
                            </td>
                            <td>{{ $note->nurse->name ?? '—' }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $note->note }}</div>
                                @if($note->intake_output_details)
                                    <div class="text-muted small mt-1"><strong>I/O Details:</strong> {{ $note->intake_output_details }}</div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4e. Radiology Requests ─────────────────────────────────── --}}
        @if($report['radiology_requests']->count() > 0)
        <div class="report-section mb-4" data-section="radiology-requests">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Radiology Requests">
                </label>
                <i class="fa-solid fa-x-ray me-2"></i>
                Radiology Requests ({{ $report['radiology_requests']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Request #</th>
                            <th>Date</th>
                            <th>Service Name</th>
                            <th>Requested By</th>
                            <th>Clinical Notes / Diagnosis</th>
                            <th>Findings / Impression</th>
                            <th>Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['radiology_requests'] as $rad)
                        <tr>
                            <td class="text-muted small">{{ $rad->request_number }}</td>
                            <td>{{ $rad->request_date ? $rad->request_date->format('d M Y') : '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $rad->service_name }}</div>
                                <div class="text-muted small">{{ $rad->serviceTypeLabel() }}</div>
                            </td>
                            <td>{{ $rad->doctor ? 'Dr. ' . $rad->doctor->first_name . ' ' . ($rad->doctor->last_name ?? '') : '—' }}</td>
                            <td class="small text-muted">{{ $rad->clinical_notes ?? '—' }}</td>
                            <td class="small">
                                @if($rad->findings)
                                    <div class="fw-semibold">Findings:</div>
                                    <div>{{ $rad->findings }}</div>
                                @endif
                                @if($rad->impression)
                                    <div class="fw-semibold mt-1">Impression:</div>
                                    <div class="text-danger">{{ $rad->impression }}</div>
                                @endif
                                @if(!$rad->findings && !$rad->impression)
                                    —
                                @endif
                            </td>
                            <td class="fw-semibold">${{ number_format($rad->cost ?? 0, 2) }}</td>
                            <td>
                                <span class="badge {{ $rad->statusBadgeClass() }}">
                                    {{ ucfirst($rad->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4f. Surgical Operations ────────────────────────────────── --}}
        @if($report['operations']->count() > 0)
        <div class="report-section mb-4" data-section="surgical-operations">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Surgical Operations">
                </label>
                <i class="fa-solid fa-bed-pulse me-2"></i>
                Surgical Operations ({{ $report['operations']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Operation #</th>
                            <th>Date & Time</th>
                            <th>Operation Type / Procedure</th>
                            <th>Surgeon</th>
                            <th>Pre-Op Notes</th>
                            <th>Post-Op Notes</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['operations'] as $op)
                        <tr>
                            <td class="text-muted small">{{ $op->operation_number }}</td>
                            <td>{{ $op->operation_date ? $op->operation_date->format('d M Y H:i') : '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $op->operation_type }}</div>
                                @if($op->department)
                                    <div class="text-muted small">{{ $op->department->name }}</div>
                                @endif
                            </td>
                            <td>{{ $op->surgeon ? 'Dr. ' . $op->surgeon->first_name . ' ' . ($op->surgeon->last_name ?? '') : '—' }}</td>
                            <td class="small text-muted">{{ $op->pre_op_notes ?? '—' }}</td>
                            <td class="small text-muted">{{ $op->post_op_notes ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $op->statusBadgeClass() }}">
                                    {{ ucfirst($op->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4g. Referrals ────────────────────────────────────────── --}}
        @if($report['referrals']->count() > 0)
        <div class="report-section mb-4" data-section="patient-referrals">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Patient Referrals">
                </label>
                <i class="fa-solid fa-circle-arrow-right me-2"></i>
                Patient Referrals ({{ $report['referrals']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Referral #</th>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Referring Dept/Staff</th>
                            <th>Destination (Hospital / Dept)</th>
                            <th>Reason for Referral</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['referrals'] as $ref)
                        <tr>
                            <td class="text-muted small">{{ $ref->referral_number }}</td>
                            <td>{{ $ref->referral_date ? $ref->referral_date->format('d M Y') : '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ ucfirst($ref->referral_type) }}</div>
                                <div class="text-muted small">{{ $ref->subTypeLabel() }}</div>
                            </td>
                            <td>
                                @if($ref->referringStaff)
                                    Dr. {{ $ref->referringStaff->first_name }} {{ $ref->referringStaff->last_name }}
                                @endif
                                @if($ref->referringDepartment)
                                    <div class="text-muted small">({{ $ref->referringDepartment->name }})</div>
                                @endif
                            </td>
                            <td>
                                @if($ref->referral_type === 'internal')
                                    @if($ref->receivingStaff)
                                        Dr. {{ $ref->receivingStaff->first_name }} {{ $ref->receivingStaff->last_name }}
                                    @endif
                                    @if($ref->receivingDepartment)
                                        <div class="text-muted small">({{ $ref->receivingDepartment->name }})</div>
                                    @endif
                                @else
                                    <div class="fw-semibold">{{ $ref->receiving_hospital ?? '—' }}</div>
                                    @if($ref->receiving_specialist)
                                        <div class="text-muted small">Specialist: {{ $ref->receiving_specialist }}</div>
                                    @endif
                                @endif
                            </td>
                            <td class="small">{{ $ref->reason ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $ref->statusBadgeClass() }}">
                                    {{ ucfirst($ref->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 4h. Maternal & Child / Maternity ──────────────────────── --}}
        @php
            $hasMaternity = ($report['maternities']->count() > 0 || $report['anc_visits']->count() > 0 || ($report['partographs'] ?? collect())->count() > 0 || $report['deliveries']->count() > 0 || $report['newborns']->count() > 0);
        @endphp
        @if($hasMaternity)
        <div class="report-section mb-4" data-section="maternity-records">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print & PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Maternal & Child / Maternity Records">
                </label>
                <i class="fa-solid fa-person-pregnant me-2"></i>
                Maternal &amp; Child / Maternity Records ({{ $report['maternities']->count() }})
            </div>

            {{-- 1. Maternity Episodes / Pregnancy Profiles --}}
            @if($report['maternities']->count() > 0)
            <div class="mt-2 mb-3">
                <h6 class="fw-bold small text-secondary mb-2"><i class="fa-solid fa-notes-medical me-1"></i> Maternity Episodes &amp; Obstetric Profile</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered report-table">
                        <thead>
                            <tr>
                                <th>Maternity #</th>
                                <th>Obstetric History</th>
                                <th>LMP / EDD</th>
                                <th>Gestational Age</th>
                                <th>Blood Group</th>
                                <th>Attending Team</th>
                                <th>Risk Level</th>
                                <th>Status</th>
                                <th>Clinical Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['maternities'] as $mat)
                            @php
                                $riskBadge = match($mat->risk_level ?? 'low') {
                                    'high' => 'danger',
                                    'critical' => 'danger',
                                    'medium' => 'warning text-dark',
                                    default => 'success',
                                };
                                $statusBadge = match($mat->status ?? 'active') {
                                    'delivered' => 'success',
                                    'completed' => 'primary',
                                    'closed' => 'secondary',
                                    'transferred' => 'warning text-dark',
                                    default => 'info text-dark',
                                };
                            @endphp
                            <tr>
                                <td class="text-muted small fw-bold">{{ $mat->maternity_number }}</td>
                                <td class="small">
                                    <span class="badge bg-light text-dark border">G{{ $mat->gravida ?? 0 }} P{{ $mat->para ?? 0 }} A{{ $mat->abortions ?? 0 }} L{{ $mat->living_children ?? 0 }}</span>
                                </td>
                                <td class="small">
                                    <div><strong>LMP:</strong> {{ $mat->lmp ? $mat->lmp->format('d M Y') : '—' }}</div>
                                    <div><strong>EDD:</strong> {{ $mat->edd ? $mat->edd->format('d M Y') : '—' }}</div>
                                </td>
                                <td>{{ $mat->current_gestational_age ? $mat->current_gestational_age . ' wks' : ($mat->gestational_age_weeks ? $mat->gestational_age_weeks . ' wks' : '—') }}</td>
                                <td><span class="badge bg-danger">{{ $mat->blood_group ?? '—' }}</span></td>
                                <td class="small">
                                    @if($mat->attendingDoctor)
                                        <div><strong>Doc:</strong> Dr. {{ $mat->attendingDoctor->first_name }} {{ $mat->attendingDoctor->last_name }}</div>
                                    @endif
                                    @if($mat->attendingMidwife)
                                        <div><strong>Midwife:</strong> {{ $mat->attendingMidwife->first_name }} {{ $mat->attendingMidwife->last_name }}</div>
                                    @endif
                                    @if(!$mat->attendingDoctor && !$mat->attendingMidwife)
                                        —
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $riskBadge }}">{{ ucfirst($mat->risk_level ?? 'Low') }}</span>
                                    @if($mat->risk_factors)
                                        <div class="text-muted small mt-1">{{ $mat->risk_factors }}</div>
                                    @endif
                                </td>
                                <td><span class="badge bg-{{ $statusBadge }}">{{ ucfirst($mat->status ?? 'Active') }}</span></td>
                                <td class="small text-muted">{{ $mat->notes ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- 2. Antenatal Care (ANC) Visits --}}
            @if($report['anc_visits']->count() > 0)
            <div class="mt-3 mb-3">
                <h6 class="fw-bold small text-secondary mb-2"><i class="fa-solid fa-calendar-check me-1"></i> Antenatal Care (ANC) Visits ({{ $report['anc_visits']->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered report-table">
                        <thead>
                            <tr>
                                <th>Visit #</th>
                                <th>Date</th>
                                <th>GA (Wks)</th>
                                <th>Vitals (BP / Wt)</th>
                                <th>Fundal Ht / FHR / Presentation</th>
                                <th>Urine (Protein / Sugar) / Hb</th>
                                <th>Attending Staff</th>
                                <th>Clinical Notes / Treatment</th>
                                <th>Next Visit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['anc_visits'] as $anc)
                            <tr>
                                <td class="text-muted small fw-semibold">{{ $anc->visit_number ?? 'ANC-' . str_pad($anc->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>{{ $anc->visit_date ? $anc->visit_date->format('d M Y') : '—' }}</td>
                                <td>{{ $anc->gestational_age_weeks ? $anc->gestational_age_weeks . ' wks' : '—' }}</td>
                                <td class="small">
                                    <div><strong>BP:</strong> {{ ($anc->systolic_bp && $anc->diastolic_bp) ? $anc->systolic_bp . '/' . $anc->diastolic_bp . ' mmHg' : '—' }}</div>
                                    <div><strong>Wt:</strong> {{ $anc->weight ? $anc->weight . ' kg' : '—' }}</div>
                                </td>
                                <td class="small">
                                    <div><strong>FH:</strong> {{ $anc->fundal_height ? $anc->fundal_height . ' cm' : '—' }}</div>
                                    <div><strong>FHR:</strong> {{ $anc->fetal_heart_rate ? $anc->fetal_heart_rate . ' bpm' : '—' }}</div>
                                    <div><strong>Pres:</strong> {{ $anc->fetal_presentation ?? '—' }}</div>
                                </td>
                                <td class="small">
                                    <div><strong>Protein:</strong> {{ $anc->urine_protein ?? '—' }}</div>
                                    <div><strong>Sugar:</strong> {{ $anc->urine_sugar ?? '—' }}</div>
                                    <div><strong>Hb:</strong> {{ $anc->hemoglobin ? $anc->hemoglobin . ' g/dL' : '—' }}</div>
                                </td>
                                <td class="small">
                                    @if($anc->staff)
                                        <div>Dr. {{ $anc->staff->first_name }} {{ $anc->staff->last_name }}</div>
                                    @elseif($anc->midwife)
                                        <div>{{ $anc->midwife->first_name }} {{ $anc->midwife->last_name }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small">
                                    @if($anc->clinical_notes)
                                        <div><strong>Notes:</strong> {{ $anc->clinical_notes }}</div>
                                    @endif
                                    @if($anc->treatment_prescribed)
                                        <div class="text-success"><strong>Rx:</strong> {{ $anc->treatment_prescribed }}</div>
                                    @endif
                                    @if(!$anc->clinical_notes && !$anc->treatment_prescribed)
                                        —
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $anc->next_visit_date ? $anc->next_visit_date->format('d M Y') : '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- Partographs / Labour Monitoring --}}
            @if(isset($report['partographs']) && $report['partographs']->count() > 0)
            <div class="mt-3 mb-3">
                <h6 class="fw-bold small text-secondary mb-2"><i class="fa-solid fa-chart-line me-1"></i> Partographs &amp; Labour Monitoring ({{ $report['partographs']->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered report-table">
                        <thead>
                            <tr>
                                <th>Partograph #</th>
                                <th>Start Time</th>
                                <th>ROM Time</th>
                                <th>Initial Dilation</th>
                                <th>Latest Labour Progress</th>
                                <th>Attending Team</th>
                                <th>Status</th>
                                <th>Clinical Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['partographs'] as $pg)
                            <tr>
                                <td class="text-muted small fw-bold">{{ $pg->partograph_number }}</td>
                                <td class="small">{{ $pg->start_time ? $pg->start_time->format('d M Y, H:i') : '—' }}</td>
                                <td class="small">{{ $pg->rupture_of_membranes_time ? $pg->rupture_of_membranes_time->format('d M Y, H:i') : 'Intact' }}</td>
                                <td class="small">{{ $pg->initial_cervix_dilation }} cm</td>
                                <td class="small">
                                    @php $latest = $pg->latestObservation; @endphp
                                    @if($latest)
                                        <div><strong>Cervix:</strong> {{ $latest->cervix_dilation }} cm | <strong>FHR:</strong> {{ $latest->fetal_heart_rate ?? '—' }} bpm</div>
                                        <div><strong>Contractions:</strong> {{ $latest->contractions_count ?? '—' }}/10m | <strong>BP:</strong> {{ $latest->systolic_bp && $latest->diastolic_bp ? $latest->systolic_bp . '/' . $latest->diastolic_bp : '—' }}</div>
                                        <small class="text-muted">Total {{ $pg->observations->count() }} observation readings recorded</small>
                                    @else
                                        <span class="text-muted">No progressive readings</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($pg->doctor)<div><strong>Doc:</strong> Dr. {{ $pg->doctor->full_name }}</div>@endif
                                    @if($pg->midwife)<div><strong>Midwife:</strong> {{ $pg->midwife->full_name }}</div>@endif
                                    @if(!$pg->doctor && !$pg->midwife)—@endif
                                </td>
                                <td><span class="{{ $pg->statusBadgeClass() }}">{{ $pg->statusLabel() }}</span></td>
                                <td class="small text-muted">{{ $pg->clinical_notes ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- 3. Labour & Delivery Records --}}
            @if($report['deliveries']->count() > 0)
            <div class="mt-3 mb-3">
                <h6 class="fw-bold small text-secondary mb-2"><i class="fa-solid fa-baby-carriage me-1"></i> Labour &amp; Delivery Records ({{ $report['deliveries']->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered report-table">
                        <thead>
                            <tr>
                                <th>Delivery #</th>
                                <th>Date &amp; Time</th>
                                <th>Delivery Type</th>
                                <th>Attending Doctor / Midwife</th>
                                <th>Blood Loss &amp; Tears</th>
                                <th>Placenta</th>
                                <th>Complications / Notes</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['deliveries'] as $del)
                            <tr>
                                <td class="text-muted small fw-semibold">{{ $del->delivery_number ?? 'DEL-' . str_pad($del->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '—' }}</td>
                                <td><span class="badge bg-primary">{{ ucfirst(str_replace('_', ' ', $del->delivery_type ?? 'Normal')) }}</span></td>
                                <td class="small">
                                    @if($del->attendingDoctor)
                                        <div><strong>Doc:</strong> Dr. {{ $del->attendingDoctor->first_name }} {{ $del->attendingDoctor->last_name }}</div>
                                    @endif
                                    @if($del->attendingMidwife)
                                        <div><strong>Midwife:</strong> {{ $del->attendingMidwife->first_name }} {{ $del->attendingMidwife->last_name }}</div>
                                    @endif
                                    @if(!$del->attendingDoctor && !$del->attendingMidwife)
                                        —
                                    @endif
                                </td>
                                <td class="small">
                                    <div><strong>Loss:</strong> {{ $del->blood_loss_ml ? $del->blood_loss_ml . ' ml' : '—' }}</div>
                                    <div><strong>Tear:</strong> {{ $del->perineal_tear ?? 'None' }}</div>
                                    @if($del->episiotomy)
                                        <div><span class="badge bg-warning text-dark">Episiotomy</span></div>
                                    @endif
                                </td>
                                <td class="small">
                                    <div><strong>Mode:</strong> {{ $del->placenta_delivery_mode ?? 'Complete' }}</div>
                                    <div><strong>Complete:</strong> {{ $del->placenta_complete ? 'Yes' : 'No' }}</div>
                                </td>
                                <td class="small">
                                    @if($del->complications)
                                        <div class="text-danger"><strong>Comp:</strong> {{ $del->complications }}</div>
                                    @endif
                                    @if($del->notes)
                                        <div class="text-muted"><strong>Notes:</strong> {{ $del->notes }}</div>
                                    @endif
                                    @if(!$del->complications && !$del->notes)
                                        —
                                    @endif
                                </td>
                                <td><span class="badge bg-success">{{ ucfirst($del->delivery_status ?? 'Completed') }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- 4. Newborn Registry / Delivered Children --}}
            @if($report['newborns']->count() > 0)
            <div class="mt-3">
                <h6 class="fw-bold small text-secondary mb-2"><i class="fa-solid fa-baby me-1"></i> Newborn Registry ({{ $report['newborns']->count() }})</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered report-table">
                        <thead>
                            <tr>
                                <th>Newborn #</th>
                                <th>Baby Name</th>
                                <th>Gender</th>
                                <th>Date &amp; Time of Birth</th>
                                <th>Measurements (Wt / Lg / HC)</th>
                                <th>APGAR (1m / 5m / 10m)</th>
                                <th>Health / Cry / Resuscitation</th>
                                <th>Vaccines</th>
                                <th>Clinical Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($report['newborns'] as $nb)
                            @php
                                $genderBadge = match(strtolower($nb->gender ?? '')) {
                                    'male' => 'info text-dark',
                                    'female' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <tr>
                                <td class="text-muted small fw-semibold">{{ $nb->newborn_number ?? 'NB-' . str_pad($nb->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td class="fw-semibold">{{ $nb->baby_name ?? 'Baby of ' . $patient->full_name }}</td>
                                <td><span class="badge bg-{{ $genderBadge }}">{{ ucfirst($nb->gender ?? 'Unknown') }}</span></td>
                                <td>{{ $nb->birth_date_time ? $nb->birth_date_time->format('d M Y H:i') : '—' }}</td>
                                <td class="small">
                                    <div><strong>Weight:</strong> {{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '—' }}</div>
                                    <div><strong>Length:</strong> {{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : '—' }}</div>
                                    <div><strong>HC:</strong> {{ $nb->head_circumference_cm ? $nb->head_circumference_cm . ' cm' : '—' }}</div>
                                </td>
                                <td class="small">
                                    <div>1 min: <strong>{{ $nb->apgar_score_1min ?? '—' }}</strong>/10</div>
                                    <div>5 min: <strong>{{ $nb->apgar_score_5min ?? '—' }}</strong>/10</div>
                                    @if($nb->apgar_score_10min)
                                        <div>10 min: <strong>{{ $nb->apgar_score_10min }}</strong>/10</div>
                                    @endif
                                </td>
                                <td class="small">
                                    <div><strong>Status:</strong> <span class="badge bg-success">{{ ucfirst($nb->health_status ?? 'Healthy') }}</span></div>
                                    <div><strong>Cry:</strong> {{ ucfirst($nb->cry_status ?? 'Immediate') }}</div>
                                    @if($nb->resuscitation_done)
                                        <div><span class="badge bg-warning text-dark">Resuscitated</span></div>
                                    @endif
                                    @if($nb->birth_defects)
                                        <div class="text-danger small"><strong>Defects:</strong> {{ $nb->birth_defects }}</div>
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $nb->vaccines_given ?? '—' }}</td>
                                <td class="small text-muted">{{ $nb->clinical_notes ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- ─── 5. Prescriptions ───────────────────────────────────────── --}}
        @if($report['prescriptions']->count() > 0)
        @php
            if (!function_exists('parseMedicineLine')) {
                function parseMedicineLine($line) {
                    $line = trim($line);
                    // strip leading number like "1. " or "2. "
                    $line = preg_replace('/^\d+\.\s*/', '', $line);
                    
                    // Split by dash
                    $parts = preg_split('/\s*[—–-]\s*/u', $line, 2);
                    $medicine = $parts[0] ?? '';
                    $details = $parts[1] ?? '';
                    
                    $dosage = '—';
                    $frequency = '—';
                    $duration = '—';
                    $instructions = '—';
                    
                    if ($details) {
                        // 1. Extract duration: e.g. "for 5 days", "for 1 week"
                        if (preg_match('/for\s+(\d+\s+\w+)/i', $details, $m)) {
                            $duration = $m[1];
                            $details = trim(preg_replace('/for\s+\d+\s+\w+/i', '', $details));
                        } elseif (preg_match('/for\s+(\w+\s+\w+)/i', $details, $m)) {
                            $duration = $m[1];
                            $details = trim(preg_replace('/for\s+\w+\s+\w+/i', '', $details));
                        }
                        
                        // Clean trailing/leading commas or spaces
                        $details = trim($details, ", \t\n\r\0\x0B");
                        
                        // 2. Split by comma
                        $subparts = array_map('trim', explode(',', $details));
                        if (count($subparts) >= 3) {
                            $dosage = $subparts[0];
                            $frequency = $subparts[1];
                            $instructions = implode(', ', array_slice($subparts, 2));
                        } elseif (count($subparts) == 2) {
                            $dosage = $subparts[0];
                            $freq_inst = $subparts[1];
                            if (preg_match('/(\d+x\s+\w+|\w+\s+daily|\w+\s+weekly|once|twice|thrice|daily|weekly|hourly)(\s+(.*))?/i', $freq_inst, $m)) {
                                $frequency = $m[1];
                                $instructions = !empty($m[3]) ? $m[3] : '—';
                            } else {
                                $frequency = $freq_inst;
                            }
                        } elseif (count($subparts) == 1 && !empty($subparts[0])) {
                            $val = $subparts[0];
                            if (preg_match('/(\d+x|\d+\s+times|daily|weekly|once|twice|thrice|hourly)/i', $val)) {
                                $frequency = $val;
                            } else {
                                $dosage = $val;
                            }
                        }
                    }
                    
                    return [
                        'medicine' => $medicine ?: '—',
                        'dosage' => $dosage ?: '—',
                        'frequency' => $frequency ?: '—',
                        'duration' => $duration ?: '—',
                        'instructions' => $instructions ?: '—'
                    ];
                }
            }
        @endphp
        <div class="report-section mb-4" data-section="prescriptions">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Prescriptions">
                </label>
                <i class="fa-solid fa-prescription me-2"></i>
                Prescriptions ({{ $report['prescriptions']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Doctor</th>
                            <th>Medicine</th>
                            <th>Dosage</th>
                            <th>Frequency</th>
                            <th>Duration</th>
                            <th>Instructions</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['prescriptions'] as $rx)
                            @php
                                $lines = explode("\n", $rx->medicines);
                                $parsedItems = [];
                                foreach ($lines as $line) {
                                    if (trim($line)) {
                                        $parsedItems[] = parseMedicineLine($line);
                                    }
                                }
                                if (empty($parsedItems)) {
                                    $parsedItems[] = [
                                        'medicine' => '—',
                                        'dosage' => '—',
                                        'frequency' => '—',
                                        'duration' => '—',
                                        'instructions' => '—'
                                    ];
                                }
                                $rowCount = count($parsedItems);
                            @endphp
                            @foreach($parsedItems as $idx => $med)
                            <tr>
                                @if($idx === 0)
                                    <td rowspan="{{ $rowCount }}" class="text-muted small align-middle">{{ $rx->prescription_number }}</td>
                                    <td rowspan="{{ $rowCount }}" class="align-middle">{{ $rx->prescribed_date ? $rx->prescribed_date->format('d M Y') : '—' }}</td>
                                    <td rowspan="{{ $rowCount }}" class="align-middle">{{ $rx->staff ? 'Dr. ' . $rx->staff->first_name . ' ' . ($rx->staff->last_name ?? '') : '—' }}</td>
                                @endif
                                <td class="fw-semibold">{{ $med['medicine'] }}</td>
                                <td>{{ $med['dosage'] }}</td>
                                <td>{{ $med['frequency'] }}</td>
                                <td>{{ $med['duration'] }}</td>
                                <td>{{ $med['instructions'] }}</td>
                                @if($idx === 0)
                                    <td rowspan="{{ $rowCount }}" class="align-middle">
                                        @php
                                            $rxColors = ['active'=>'success','dispensed'=>'primary','cancelled'=>'danger'];
                                            $rc = $rxColors[$rx->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $rc }}">{{ ucfirst($rx->status) }}</span>
                                    </td>
                                @endif
                            </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 6. Requested Lab Tests ────────────────────────────────── --}}
        @if($report['lab_reports']->count() > 0)
        <div class="report-section mb-4" data-section="requested-lab-tests">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Requested Lab Tests">
                </label>
                <i class="fa-solid fa-list-check me-2"></i>
                Requested Lab Tests ({{ $report['lab_reports']->flatMap(function($lr) { return $lr->labTests->count() > 0 ? $lr->labTests : [$lr->labTest]; })->filter()->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Lab Test Name</th>
                            <th>Request Date</th>
                            <th>Requesting Doctor</th>
                            <th>Status</th>
                            <th>Department</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['lab_reports'] as $lr)
                            @php
                                $testsCount = $lr->labTests->count();
                            @endphp
                            @if($testsCount > 0)
                                @foreach($lr->labTests as $test)
                                <tr>
                                    <td class="fw-semibold">{{ $test->name }}</td>
                                    <td>{{ $lr->test_date ? \Carbon\Carbon::parse($lr->test_date)->format('d M Y') : '—' }}</td>
                                    <td>{{ $lr->staff ? 'Dr. ' . $lr->staff->first_name . ' ' . $lr->staff->last_name : '—' }}</td>
                                    <td>
                                        @php
                                            $lrColors = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger'];
                                            $lc = $lrColors[$lr->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $lc }}">{{ ucfirst($lr->status) }}</span>
                                    </td>
                                    <td>
                                        @if($lr->staff && $lr->staff->department)
                                            {{ $lr->staff->department->name }}
                                        @elseif($lr->appointment && $lr->appointment->department)
                                            {{ $lr->appointment->department->name }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            @elseif($lr->labTest)
                                <tr>
                                    <td class="fw-semibold">{{ $lr->labTest->name }}</td>
                                    <td>{{ $lr->test_date ? \Carbon\Carbon::parse($lr->test_date)->format('d M Y') : '—' }}</td>
                                    <td>{{ $lr->staff ? 'Dr. ' . $lr->staff->first_name . ' ' . $lr->staff->last_name : '—' }}</td>
                                    <td>
                                        @php
                                            $lrColors = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger'];
                                            $lc = $lrColors[$lr->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $lc }}">{{ ucfirst($lr->status) }}</span>
                                    </td>
                                    <td>
                                        @if($lr->staff && $lr->staff->department)
                                            {{ $lr->staff->department->name }}
                                        @elseif($lr->appointment && $lr->appointment->department)
                                            {{ $lr->appointment->department->name }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 7. Laboratory Results ─────────────────────────────────── --}}
        @if($report['lab_reports']->where('status', 'completed')->count() > 0)
        <div class="report-section mb-4" data-section="laboratory-results">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Laboratory Results">
                </label>
                <i class="fa-solid fa-flask me-2"></i>
                Laboratory Results ({{ $report['lab_reports']->where('status', 'completed')->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Test Date</th>
                            <th>Test Name</th>
                            <th>Category</th>
                            <th>Result Value</th>
                            <th>Normal Range</th>
                            <th>Remarks</th>
                            <th>Result Summary</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['lab_reports']->where('status', 'completed') as $lr)
                            @php
                                $testsCount = $lr->labTests->count();
                                $rowCount = ($testsCount > 0) ? $testsCount : 1;
                            @endphp
                            @if($testsCount > 0)
                                @foreach($lr->labTests as $index => $test)
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}" class="text-muted small align-middle">LR-{{ str_pad($lr->id, 5, '0', STR_PAD_LEFT) }}</td>
                                        <td rowspan="{{ $rowCount }}" class="align-middle">{{ $lr->test_date ? \Carbon\Carbon::parse($lr->test_date)->format('d M Y') : '—' }}</td>
                                    @endif
                                    <td class="fw-semibold">{{ $test->name }}</td>
                                    <td>{{ $test->category }}</td>
                                    @php
                                        $cResults = $lr->componentResults ? $lr->componentResults->where('lab_test_id', $test->id) : collect();
                                    @endphp
                                    @if($cResults->isNotEmpty())
                                        <td class="small" colspan="3">
                                            <table class="table table-sm table-borderless mb-0">
                                                @foreach($cResults as $cr)
                                                <tr>
                                                    <td class="p-0 fw-semibold text-dark" style="width: 40%;">{{ $cr->component_name }}:</td>
                                                    <td class="p-0 text-danger fw-bold" style="width: 30%;">{{ $cr->result_value ?? '—' }} {{ $cr->unit }}</td>
                                                    <td class="p-0 text-muted small" style="width: 30%;">({{ $cr->normal_range ?? '—' }})</td>
                                                </tr>
                                                @endforeach
                                            </table>
                                        </td>
                                    @else
                                        <td class="fw-semibold text-danger">{{ $test->pivot->result_value ?? '—' }}</td>
                                        <td>{{ $test->pivot->normal_range ?? '—' }}</td>
                                        <td class="small text-muted">{{ $test->pivot->remarks ?? '—' }}</td>
                                    @endif
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}" class="small align-middle text-muted" style="white-space:pre-line;">
                                            {{ $lr->result_summary ?? '—' }}
                                            @if($lr->conclusion)
                                                <div class="mt-1 pt-1 border-top fw-bold text-dark">Conclusion: {{ $lr->conclusion }}</div>
                                            @endif
                                        </td>
                                        <td rowspan="{{ $rowCount }}" class="align-middle">
                                            @php
                                                $lrColors = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger'];
                                                $lc = $lrColors[$lr->status] ?? 'secondary';
                                            @endphp
                                            <span class="badge bg-{{ $lc }}">{{ ucfirst($lr->status) }}</span>
                                        </td>
                                    @endif
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-muted small">LR-{{ str_pad($lr->id, 5, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $lr->test_date ? \Carbon\Carbon::parse($lr->test_date)->format('d M Y') : '—' }}</td>
                                    <td class="fw-semibold">{{ $lr->labTest->name ?? '—' }}</td>
                                    <td>{{ $lr->labTest->category ?? '—' }}</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td>—</td>
                                    <td class="small text-muted" style="white-space:pre-line;">
                                        {{ $lr->result_summary ?? '—' }}
                                        @if($lr->conclusion)
                                            <div class="mt-1 pt-1 border-top fw-bold text-dark">Conclusion: {{ $lr->conclusion }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $lrColors = ['pending'=>'warning','completed'=>'success','cancelled'=>'danger'];
                                            $lc = $lrColors[$lr->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $lc }}">{{ ucfirst($lr->status) }}</span>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 7. Pharmacy Sales ──────────────────────────────────────── --}}
        @if($report['pharmacy_sales']->count() > 0)
        <div class="report-section mb-4" data-section="pharmacy-sales">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Pharmacy Sales">
                </label>
                <i class="fa-solid fa-pills me-2"></i>
                Pharmacy Sales ({{ $report['pharmacy_sales']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Date</th>
                            <th>Medicine Sold</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['pharmacy_sales'] as $sale)
                            @php
                                $itemsCount = $sale->items->count();
                                $rowCount = ($itemsCount > 0) ? $itemsCount : 1;
                            @endphp
                            @if($itemsCount > 0)
                                @foreach($sale->items as $index => $item)
                                <tr>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}" class="text-muted small align-middle">{{ $sale->invoice_number }}</td>
                                        <td rowspan="{{ $rowCount }}" class="align-middle">{{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') : '—' }}</td>
                                    @endif
                                    <td class="fw-semibold">{{ $item->medicine->name ?? 'Unknown Medicine' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>${{ number_format($item->unit_price, 2) }}</td>
                                    <td>${{ number_format($item->subtotal, 2) }}</td>
                                    @if($index === 0)
                                        <td rowspan="{{ $rowCount }}" class="align-middle fw-bold text-danger">${{ number_format($sale->total_amount, 2) }}</td>
                                        <td rowspan="{{ $rowCount }}" class="align-middle">
                                            <span class="badge bg-{{ $sale->status === 'completed' ? 'success' : 'warning' }}">
                                                {{ ucfirst($sale->status ?? 'pending') }}
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="text-muted small">{{ $sale->invoice_number }}</td>
                                    <td>{{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') : '—' }}</td>
                                    <td colspan="4" class="text-center text-muted">No items</td>
                                    <td class="fw-bold text-danger">${{ number_format($sale->total_amount, 2) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $sale->status === 'completed' ? 'success' : 'warning' }}">
                                            {{ ucfirst($sale->status ?? 'pending') }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 8. Bills Detail ────────────────────────────────────────── --}}
        @php
            $hasBillsOrSales = ($report['bills']->count() > 0 || $report['pharmacy_sales']->count() > 0);
        @endphp
        @if($hasBillsOrSales)
        <div class="report-section mb-4" data-section="billing-details">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Billing Details">
                </label>
                <i class="fa-solid fa-file-invoice-dollar me-2"></i>
                Billing Details ({{ $report['bills']->count() + $report['pharmacy_sales']->count() }})
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered report-table billing-table">
                    <thead>
                        <tr>
                            <th>Bill&nbsp;/<br>INV&nbsp;#</th>
                            <th>Date</th>
                            <th>Card Fee</th>
                            <th>RAD</th>
                            <th>LAB</th>
                            <th>Pharma</th>
                            <th>Discount</th>
                            <th>Tax</th>
                            <th>Grand Total</th>
                            <th>Paid</th>
                            <th>Unpaid</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $grandConsultation = 0;
                            $grandRadiology = 0;
                            $grandLab = 0;
                            $grandPharmacy = 0;
                            $grandDiscount = 0;
                            $grandTax = 0;
                            $grandTotal = 0;
                            $grandPaid = 0;
                            $grandOutstanding = 0;
                        @endphp
                        @foreach($report['bills'] as $bill)
                        @php
                            $outstanding = max(0, $bill->total - $bill->paid_amount);
                            $psColors = ['paid'=>'success','partially_paid'=>'warning','unpaid'=>'danger'];
                            $pc = $psColors[$bill->payment_status] ?? 'secondary';
                            $psLabels = ['paid'=>'Paid','partially_paid'=>'Partial','unpaid'=>'Unpaid'];
                            $plabel = $psLabels[$bill->payment_status] ?? ucfirst($bill->payment_status ?? 'Unknown');

                            // Categorized charges extraction using exact relational models and item types
                            $consultation_fee = 0;
                            $radiology_charges = 0;
                            $laboratory_charges = 0;
                            $pharmacy_charges = 0;

                            $invoiceItems = [];
                            if ($bill->notes && str_starts_with($bill->notes, '{') && str_ends_with($bill->notes, '}')) {
                                $decoded = json_decode($bill->notes, true);
                                if ($decoded && isset($decoded['items']) && is_array($decoded['items']) && !empty($decoded['items'])) {
                                    $invoiceItems = $decoded['items'];
                                }
                            }

                            if (!empty($invoiceItems)) {
                                foreach ($invoiceItems as $item) {
                                    $itemType = strtolower($item['type'] ?? '');
                                    $itemName = strtolower($item['name'] ?? '');
                                    $itemAmount = floatval($item['amount'] ?? 0);

                                    if ($itemType === 'radiology' || str_contains($itemName, 'radiology') || str_contains($itemName, 'x-ray') || str_contains($itemName, 'xray') || str_contains($itemName, 'ultrasound') || str_contains($itemName, 'ct scan') || str_contains($itemName, 'mri') || str_contains($itemName, 'ecg') || str_contains($itemName, 'echo')) {
                                        $radiology_charges += $itemAmount;
                                    } elseif ($itemType === 'lab' || str_contains($itemName, 'lab test') || str_contains($itemName, 'laboratory') || str_contains($itemName, 'test:')) {
                                        $laboratory_charges += $itemAmount;
                                    } elseif ($itemType === 'pharmacy' || str_contains($itemName, 'pharmacy') || str_contains($itemName, 'medicine') || str_contains($itemName, 'drug')) {
                                        $pharmacy_charges += $itemAmount;
                                    } elseif ($itemType === 'consultation' || str_contains($itemName, 'consultation') || str_contains($itemName, 'card fee') || str_contains($itemName, 'doctor fee') || str_contains($itemName, 'visit')) {
                                        $consultation_fee += $itemAmount;
                                    }
                                    // Unknown or other item types are NOT dumped into consultation fee
                                }
                            } else {
                                // 1. Check linked Radiology Requests relation
                                if ($bill->radiologyRequests && $bill->radiologyRequests->count() > 0) {
                                    $radiology_charges += (float) $bill->radiologyRequests->sum('cost');
                                }

                                // 2. Check linked Lab Reports relation
                                if ($bill->labReports && $bill->labReports->count() > 0) {
                                    foreach ($bill->labReports as $lr) {
                                        if ($lr->labTests && $lr->labTests->count() > 0) {
                                            $laboratory_charges += (float) $lr->labTests->sum('cost');
                                        } elseif ($lr->labTest) {
                                            $laboratory_charges += (float) $lr->labTest->cost;
                                        }
                                    }
                                }

                                // 3. Check Consultation Fee (ONLY if linked to appointment or explicit consultation note)
                                if ($bill->appointment_id) {
                                    $cardFee = (float) ($bill->appointment->card_fee ?? 0);
                                    $consultation_fee = $cardFee;
                                } elseif ($bill->notes && (str_contains(strtolower($bill->notes), 'consultation') || str_contains(strtolower($bill->notes), 'card fee'))) {
                                    // If notes explicitly describe a consultation
                                    $consultation_fee = (float) $bill->amount;
                                }

                                // 4. If bill total has an uncategorized remainder, only allocate if total sum of subcategories is less than amount
                                $categorizedSum = $consultation_fee + $radiology_charges + $laboratory_charges + $pharmacy_charges;
                                if ($categorizedSum == 0 && $bill->amount > 0) {
                                    if ($bill->appointment_id) {
                                        $consultation_fee = (float) $bill->amount;
                                    }
                                    // If not an appointment and has no linked records, leave columns 0 or check if radiology/lab
                                }
                            }

                            // Update Grand Totals
                            $grandConsultation += $consultation_fee;
                            $grandRadiology += $radiology_charges;
                            $grandLab += $laboratory_charges;
                            $grandPharmacy += $pharmacy_charges;
                            $grandDiscount += ($bill->discount ?? 0);
                            $grandTax += ($bill->tax ?? 0);
                            $grandTotal += $bill->total;
                            $grandPaid += $bill->paid_amount;
                            $grandOutstanding += $outstanding;
                        @endphp
                        <tr>
                            <td class="text-muted small">{{ $bill->bill_number }}</td>
                            <td>{{ $bill->created_at->format('d M Y') }}</td>
                            <td>${{ number_format($consultation_fee, 2) }}</td>
                            <td>${{ number_format($radiology_charges, 2) }}</td>
                            <td>${{ number_format($laboratory_charges, 2) }}</td>
                            <td>${{ number_format($pharmacy_charges, 2) }}</td>
                            <td class="text-success">-${{ number_format($bill->discount ?? 0, 2) }}</td>
                            <td>+${{ number_format($bill->tax ?? 0, 2) }}</td>
                            <td class="fw-semibold text-danger">${{ number_format($bill->total, 2) }}</td>
                            <td class="text-success">${{ number_format($bill->paid_amount, 2) }}</td>
                            <td class="{{ $outstanding > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                ${{ number_format($outstanding, 2) }}
                            </td>
                            <td><span class="badge bg-{{ $pc }}">{{ $plabel }}</span></td>
                        </tr>
                        @endforeach

                        {{-- ─── Pharmacy Sales in Billing Details ─── --}}
                        @foreach($report['pharmacy_sales'] as $sale)
                        @php
                            $salePaid = floatval($sale->paid_amount ?? 0);
                            $saleTotal = floatval($sale->total_amount ?? 0);
                            $saleDiscount = floatval($sale->discount_amount ?? 0);
                            $saleTax = floatval($sale->tax_amount ?? 0);
                            $saleSubtotal = $sale->items->sum('subtotal');
                            if ($saleSubtotal <= 0) {
                                $saleSubtotal = max(0, $saleTotal - $saleTax + $saleDiscount);
                            }
                            $saleOutstanding = max(0, $saleTotal - $salePaid);
                            
                            $saleStatus = $sale->status ?? 'pending';
                            if ($salePaid >= $saleTotal && $saleTotal > 0) {
                                $spc = 'success';
                                $splabel = 'Paid';
                            } elseif ($salePaid > 0 && $salePaid < $saleTotal) {
                                $spc = 'warning text-dark';
                                $splabel = 'Partial';
                            } elseif ($saleStatus === 'completed') {
                                $spc = 'success';
                                $splabel = 'Completed';
                            } else {
                                $spc = 'danger';
                                $splabel = 'Unpaid';
                            }

                            // Update Grand Totals
                            $grandPharmacy += $saleSubtotal;
                            $grandDiscount += $saleDiscount;
                            $grandTax += $saleTax;
                            $grandTotal += $saleTotal;
                            $grandPaid += $salePaid;
                            $grandOutstanding += $saleOutstanding;
                        @endphp
                        <tr>
                            <td class="text-muted small">{{ $sale->invoice_number }}</td>
                            <td>{{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') : '—' }}</td>
                            <td>$0.00</td>
                            <td>$0.00</td>
                            <td>$0.00</td>
                            <td>${{ number_format($saleSubtotal, 2) }}</td>
                            <td class="text-success">-${{ number_format($saleDiscount, 2) }}</td>
                            <td>+${{ number_format($saleTax, 2) }}</td>
                            <td class="fw-semibold text-danger">${{ number_format($saleTotal, 2) }}</td>
                            <td class="text-success">${{ number_format($salePaid, 2) }}</td>
                            <td class="{{ $saleOutstanding > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                ${{ number_format($saleOutstanding, 2) }}
                            </td>
                            <td><span class="badge bg-{{ $spc }}">{{ $splabel }}</span></td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="2" class="text-end">TOTALS:</td>
                            <td>${{ number_format($grandConsultation, 2) }}</td>
                            <td>${{ number_format($grandRadiology, 2) }}</td>
                            <td>${{ number_format($grandLab, 2) }}</td>
                            <td>${{ number_format($grandPharmacy, 2) }}</td>
                            <td class="text-success">-${{ number_format($grandDiscount, 2) }}</td>
                            <td>+${{ number_format($grandTax, 2) }}</td>
                            <td class="text-danger">${{ number_format($grandTotal, 2) }}</td>
                            <td class="text-success">${{ number_format($grandPaid, 2) }}</td>
                            <td class="{{ $grandOutstanding > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format($grandOutstanding, 2) }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @endif

        {{-- ─── 9. Final Summary ───────────────────────────────────────── --}}
        <div class="report-section mb-4" data-section="final-summary">
            <div class="report-section-title">
                <label class="print-section-toggle d-print-none me-2" style="cursor: pointer;" title="Include in Print &amp; PDF">
                    <input type="checkbox" class="form-check-input print-section-checkbox" checked data-section-name="Final Summary">
                </label>
                <i class="fa-solid fa-square-poll-vertical me-2"></i> Final Summary
            </div>
            @php
                $activeAdmission = $patient->admissions->whereNotIn('status', ['discharged'])->first();
                $isAdmitted = !empty($activeAdmission);
                $latestAdmission = $patient->admissions->sortByDesc('admission_date')->first();
                
                $currentStatusText = $isAdmitted 
                    ? 'Currently Admitted (Inpatient)' 
                    : 'Discharged (Outpatient)';
                $statusBadgeColor = $isAdmitted ? 'danger' : 'success';
                
                $finalOutcome = '—';
                if ($isAdmitted && $activeAdmission) {
                    $finalOutcome = 'Under Active Treatment in ' . ($activeAdmission->ward->name ?? 'Ward') . 
                                    ($activeAdmission->bed ? ', Bed ' . $activeAdmission->bed->bed_number : '') . 
                                    '. Attending Doctor: ' . ($activeAdmission->staff ? 'Dr. ' . $activeAdmission->staff->first_name . ' ' . ($activeAdmission->staff->last_name ?? '') : 'N/A') . '.';
                } elseif ($latestAdmission) {
                    $finalOutcome = 'Discharged from hospital on ' . ($latestAdmission->actual_discharge_date ? $latestAdmission->actual_discharge_date->format('d M Y') : 'N/A') . '.';
                    if ($latestAdmission->discharge_notes) {
                        $finalOutcome .= ' Note: ' . $latestAdmission->discharge_notes;
                    }
                } else {
                    $finalOutcome = 'Outpatient journey completed. Patient has no history of hospital admissions.';
                }
            @endphp
            <div class="row g-2 mt-1">
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Current Patient Status</span>
                        <span class="report-info-value fw-semibold text-{{ $statusBadgeColor }}">{{ $currentStatusText }}</span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Active or Discharged</span>
                        <span class="report-info-value">
                            <span class="badge bg-{{ $statusBadgeColor }}">{{ $isAdmitted ? 'Active Inpatient' : 'Discharged / OPD' }}</span>
                        </span>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="report-info-item">
                        <span class="report-info-label">Outstanding Balance</span>
                        <span class="report-info-value fw-semibold text-danger">${{ number_format($report['billing_summary']['total_outstanding'], 2) }}</span>
                    </div>
                </div>
                <div class="col-12">
                    <div class="report-info-item">
                        <span class="report-info-label">Final Outcome / Patient Journey Summary</span>
                        <span class="report-info-value" style="white-space:pre-line;">{{ $finalOutcome }}</span>
                    </div>
                </div>
            </div>
        </div>

        @if(
            $report['appointments']->count() === 0 &&
            $report['admissions']->count() === 0 &&
            $report['prescriptions']->count() === 0 &&
            $report['lab_reports']->count() === 0 &&
            $report['pharmacy_sales']->count() === 0 &&
            $report['emergency_cases']->count() === 0 &&
            $report['vital_signs']->count() === 0 &&
            $report['nursing_notes']->count() === 0 &&
            $report['radiology_requests']->count() === 0 &&
            $report['operations']->count() === 0 &&
            $report['referrals']->count() === 0 &&
            $report['maternities']->count() === 0 &&
            $report['anc_visits']->count() === 0 &&
            ($report['partographs'] ?? collect())->count() === 0 &&
            $report['deliveries']->count() === 0 &&
            $report['newborns']->count() === 0
        )
        <div class="alert alert-info">
            <i class="fa-solid fa-circle-info me-2"></i>
            No records found for the selected patient with the current filters.
        </div>
        @endif

        {{-- Print Footer --}}
        @include('partials.print_footer')

    </div>{{-- #printable-report --}}

    @endif {{-- end $patient --}}

</div>

@push('scripts')
<script>
$(document).ready(function(){
    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
});

// Paper size dimensions in mm [width, height]
const paperSizes = {
    a4:     [210, 297],
    a5:     [148, 210],
    letter: [216, 279],
    legal:  [216, 356]
};

function getSelectedPaperSize() {
    return document.getElementById('paper-size-select')
        ? document.getElementById('paper-size-select').value
        : 'a4';
}

function printMedicalReport() {
    const size = getSelectedPaperSize();
    // Inject a temporary @page style for the selected size
    let styleEl = document.getElementById('_print_page_size_style');
    if (!styleEl) {
        styleEl = document.createElement('style');
        styleEl.id = '_print_page_size_style';
        document.head.appendChild(styleEl);
    }
    const cssSize = size === 'a5' ? 'A5' : (size === 'letter' ? 'Letter' : (size === 'legal' ? 'Legal' : 'A4'));
    styleEl.textContent = '@media print { @page { size: ' + cssSize + ' portrait !important; } }';
    window.print();
}

function downloadMedicalReportPDF() {
    const size = getSelectedPaperSize();
    const dims = paperSizes[size] || paperSizes['a4'];
    const filename = 'Medical_Report_PT-' + String('{{ $patient ? $patient->id : "" }}').padStart(5, '0') + '_' + size.toUpperCase() + '.pdf';

    const element = document.getElementById('printable-report');
    if (!element) { console.error('printable-report element not found'); return; }

    const htmlEl = document.documentElement;
    const currentTheme = htmlEl.getAttribute('data-theme');
    if (currentTheme) htmlEl.removeAttribute('data-theme');
    element.classList.add('pdf-mode');

    const opt = {
        margin:      [10, 10, 12, 10],
        filename:    filename,
        image:       { type: 'jpeg', quality: 0.97 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF:       { unit: 'mm', format: dims, orientation: 'portrait' }
    };

    html2pdf().set(opt).from(element).save().then(() => {
        element.classList.remove('pdf-mode');
        if (currentTheme) htmlEl.setAttribute('data-theme', currentTheme);
    }).catch(err => {
        console.error('PDF generation error:', err);
        element.classList.remove('pdf-mode');
        if (currentTheme) htmlEl.setAttribute('data-theme', currentTheme);
    });
}

// ─── Section Print Selection ──────────────────────────────────────────────
$(document).on('change', '.print-section-checkbox', function() {
    var $section = $(this).closest('.report-section');
    if ($(this).is(':checked')) {
        $section.removeClass('section-print-excluded');
    } else {
        $section.addClass('section-print-excluded');
    }
});

$('#btn-select-all-sections').on('click', function() {
    $('.print-section-checkbox').each(function() {
        $(this).prop('checked', true);
        $(this).closest('.report-section').removeClass('section-print-excluded');
    });
});

$('#btn-deselect-all-sections').on('click', function() {
    $('.print-section-checkbox').each(function() {
        $(this).prop('checked', false);
        $(this).closest('.report-section').addClass('section-print-excluded');
    });
});
</script>
@endpush

<style>
/* ─── Typography: Segoe UI Font Family ───────────────────────────────
   Apply Segoe UI to text content. Font Awesome icons use a font-based
   glyph mechanism — icon elements and their ::before pseudo-elements
   MUST preserve "Font Awesome 6 Free".
   ──────────────────────────────────────────────────────────────────── */
#printable-report {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
    font-size: 14px;
}
#printable-report *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]) {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
}

/* Explicit Protection: Ensure Font Awesome icons always retain their icon font */
#printable-report i,
#printable-report [class*="fa-"],
#printable-report .fa-solid,
#printable-report .fa-regular,
#printable-report .fa-brands,
#printable-report .fas,
#printable-report .far,
#printable-report .fab {
    font-family: "Font Awesome 6 Free", "Font Awesome 5 Free", FontAwesome !important;
}

/* ─── Screen/UI Visual Typography Standard (Option 2 Benchmark) ─────── */

/* 1. Hospital Name: 28px, Bold 700 */
#printable-report .header-hospital-name {
    font-size: 28px !important;
    font-weight: 700 !important;
}

/* 2. Contact: 18px, Regular 400 */
#printable-report .header-detail,
#printable-report .header-custom-text {
    font-size: 18px !important;
    font-weight: 400 !important;
}

/* 3. Report Heading: 20px, Bold 700 */
#printable-report .header-report-badge {
    font-size: 20px !important;
    font-weight: 700 !important;
}

/* 4. Date / Reference: 18px, Regular 400 */
#printable-report .header-report-date,
#printable-report .header-report-subtitle {
    font-size: 18px !important;
    font-weight: 400 !important;
}

/* 5. Patient / Doctor Name: 20px, Bold 700 */
#printable-report .report-info-value.fw-semibold,
#printable-report .report-info-value.fw-bold {
    font-size: 20px !important;
    font-weight: 700 !important;
}

/* 6. Patient / Doctor Details: 18px, Regular 400 */
#printable-report .report-info-value {
    font-size: 18px !important;
    font-weight: 400 !important;
}
#printable-report .report-info-label {
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #888;
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: .15rem;
}

/* 7. Section Headings: 18px, Bold 700 */
#printable-report .report-section-title {
    font-size: 18px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--accent-red, #10b981);
    border-bottom: 2px solid var(--accent-red, #10b981);
    padding-bottom: .4rem;
    margin-bottom: .75rem;
}
#printable-report img.header-logo-img,
#printable-report .header-logo-wrap img {
    max-height: 48px !important;
    max-width: 120px !important;
    width: auto !important;
    height: auto !important;
    object-fit: contain !important;
    display: block !important;
}
#printable-report .report-info-item {
    display: flex;
    flex-direction: column;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: .5rem .75rem;
    height: 100%;
}

/* 8. Table Headings: 16px, Bold 700 */
#printable-report .report-table thead th,
#printable-report table thead th,
#printable-report thead > tr > th,
#printable-report thead th {
    background: transparent !important;
    background-color: transparent !important;
    color: #111827 !important;
    font-size: 16px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: .04em;
    padding: .5rem .6rem;
    border-top: 1.5px solid #374151 !important;
    border-bottom: 1.5px solid #374151 !important;
    border-left: none !important;
    border-right: none !important;
}

/* ─── Billing Details Table Header Space Rebalancing (Screen) ─── */
#printable-report .billing-table thead th {
    padding-left: .35rem !important;
    padding-right: .35rem !important;
}
#printable-report .billing-table thead th:nth-child(4), /* RAD */
#printable-report .billing-table thead th:nth-child(5), /* LAB */
#printable-report .billing-table thead th:nth-child(8), /* Tax */
#printable-report .billing-table thead th:nth-child(10) /* Paid */ {
    width: 1%;
    white-space: nowrap;
}
#printable-report .billing-table thead th:last-child {
    border-right: 1.5px solid #374151 !important;
}
#printable-report .billing-table tbody td:last-child,
#printable-report .billing-table tfoot td:last-child {
    border-right: 1px solid #e5e7eb !important;
}

/* 9. Table Body: 16px, Regular 400 */
#printable-report .report-table,
#printable-report .report-table tbody td,
#printable-report table tbody td,
#printable-report .report-table td {
    font-size: 16px !important;
    font-weight: 400 !important;
    padding: .5rem .6rem;
    vertical-align: middle;
    border-color: #e5e7eb;
}
#printable-report .report-table tbody td .small,
#printable-report .report-table tbody td.small,
#printable-report table tbody td .small,
#printable-report table tbody td.small {
    font-size: 16px !important;
}

/* 10. Normal Body Text: 16px, Regular 400 */
#printable-report p,
#printable-report .alert {
    font-size: 16px !important;
    font-weight: 400 !important;
}

/* Stat Cards */
#printable-report .report-stat-card {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: .85rem 1rem;
    text-align: center;
}
#printable-report .stat-label {
    font-size: 13px !important;
    text-transform: uppercase;
    letter-spacing: .06em;
    font-weight: 600;
    margin-bottom: .3rem;
    color: #888;
}
#printable-report .stat-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: #212529;
}

/* 11. Signatures */
#printable-report .signature-name,
#printable-report .sig-name,
#printable-report .report-sig-name {
    font-size: 14px !important;
    font-weight: 700 !important;
}
#printable-report .signature-title,
#printable-report .sig-title,
#printable-report .report-sig-title,
#printable-report .sig-role,
#printable-report .signature-role {
    font-size: 11px !important;
    font-weight: 400 !important;
}

/* 12. Footer: 14px, Regular 400 */
#printable-report .print-footer,
#printable-report .print-footer *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]),
#printable-report .footer-disclaimer,
#printable-report .footer-custom,
#printable-report .footer-meta,
#printable-report .footer-meta *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]) {
    font-size: 14px !important;
    font-weight: 400 !important;
}

/* ─── Section Print Selection ──────────────────────────────────────── */
.print-section-toggle {
    display: inline-flex;
    align-items: center;
    vertical-align: middle;
}
.print-section-toggle input[type="checkbox"] {
    width: 1.05rem;
    height: 1.05rem;
    cursor: pointer;
}
/* PDF capture: hide checkboxes */
#printable-report.pdf-mode .print-section-toggle {
    display: none !important;
}
/* PDF capture: exclude unchecked sections */
#printable-report.pdf-mode .section-print-excluded {
    display: none !important;
}
/* Browser Print: exclude unchecked sections */
@media print {
    #printable-report .section-print-excluded {
        display: none !important;
    }
}

/* ─── Download PDF Mode: Preserve Exact PDF Benchmark Typography ─────── */
#printable-report.pdf-mode {
    font-size: 12px !important;
}
#printable-report.pdf-mode .header-hospital-name {
    font-size: 22px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .header-detail,
#printable-report.pdf-mode .header-custom-text {
    font-size: 12px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode .header-report-badge {
    font-size: 18px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .header-report-date,
#printable-report.pdf-mode .header-report-subtitle {
    font-size: 14px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode .report-info-value.fw-semibold,
#printable-report.pdf-mode .report-info-value.fw-bold {
    font-size: 12px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .report-info-value,
#printable-report.pdf-mode .report-info-label {
    font-size: 12px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode .report-section-title {
    font-size: 12px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .report-table thead th,
#printable-report.pdf-mode table thead th,
#printable-report.pdf-mode thead th {
    font-size: 12px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .report-table tbody td,
#printable-report.pdf-mode table tbody td,
#printable-report.pdf-mode .report-table td,
#printable-report.pdf-mode .report-table tbody td .small,
#printable-report.pdf-mode .report-table tbody td.small,
#printable-report.pdf-mode table tbody td .small,
#printable-report.pdf-mode table tbody td.small {
    font-size: 12px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode p,
#printable-report.pdf-mode .alert {
    font-size: 12px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode .stat-label {
    font-size: 12px !important;
}
#printable-report.pdf-mode .stat-value {
    font-size: 1.4rem !important;
    font-weight: 800 !important;
}
#printable-report.pdf-mode .signature-name,
#printable-report.pdf-mode .sig-name,
#printable-report.pdf-mode .report-sig-name {
    font-size: 12px !important;
    font-weight: 700 !important;
}
#printable-report.pdf-mode .signature-title,
#printable-report.pdf-mode .sig-title,
#printable-report.pdf-mode .report-sig-title,
#printable-report.pdf-mode .sig-role,
#printable-report.pdf-mode .signature-role {
    font-size: 10px !important;
    font-weight: 400 !important;
}
#printable-report.pdf-mode .print-footer,
#printable-report.pdf-mode .print-footer *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]),
#printable-report.pdf-mode .footer-disclaimer,
#printable-report.pdf-mode .footer-custom,
#printable-report.pdf-mode .footer-meta,
#printable-report.pdf-mode .footer-meta *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]) {
    font-size: 10px !important;
    font-weight: 400 !important;
}

/* ─── Print & PDF Styles ─────────────────────────────────── */
@media print, .pdf-mode {
    .report-table thead th {
        background: transparent !important;
        background-color: transparent !important;
        color: #111827 !important;
        border-top: 1.5px solid #374151 !important;
        border-bottom: 1.5px solid #374151 !important;
        border-left: none !important;
        border-right: none !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .report-section-title {
        color: var(--accent-red, #10b981) !important;
        border-color: var(--accent-red, #10b981) !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .report-stat-card {
        background: #ffffff !important;
        background-color: #ffffff !important;
        border: 1px solid #c8ced3 !important;
        color: #212529 !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .report-stat-card .stat-value {
        color: #1a1a1a !important;
    }
    .report-stat-card .stat-label {
        color: #555555 !important;
        border-bottom: 1px solid #e9ecef !important;
        padding-bottom: 4px !important;
        margin-bottom: 6px !important;
    }
    .report-table {
        page-break-inside: auto;
        width: 100% !important;
    }
    .report-table thead {
        display: table-header-group !important;
    }
    .report-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-section {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-section-title {
        page-break-after: avoid !important;
        break-after: avoid !important;
    }
}

@media print {
    #filter-panel, #btn-print-report, #btn-download-pdf,
    #paper-size-container, .sidebar, .navbar, .header, nav {
        display: none !important;
    }
    #printable-report {
        display: block !important;
    }
    body * {
        visibility: hidden;
    }
    #printable-report, #printable-report * {
        visibility: visible;
    }
    #printable-report {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 10mm 12mm !important;
        margin: 0 !important;
        box-sizing: border-box;
    }
    /* Prevent content from being clipped at page edges */
    .table-responsive {
        overflow: visible !important;
    }
    .container-fluid {
        padding: 0 !important;
    }
    @page {
        size: auto;
        margin: 14mm 14mm 18mm 14mm;
    }

    /* ─── Medical Report Print Typography Standards (Visual Scale Parity) ─── */
    #printable-report {
        font-size: 14px !important;
    }

    /* 1. Hospital Name: 28px / 700 */
    #printable-report .header-hospital-name {
        font-size: 28px !important;
        font-weight: 700 !important;
    }

    /* 2. Contact: 18px / 400 */
    #printable-report .header-detail,
    #printable-report .header-custom-text {
        font-size: 18px !important;
        font-weight: 400 !important;
    }

    /* 3. Report Heading: 20px / 700 */
    #printable-report .header-report-badge {
        font-size: 20px !important;
        font-weight: 700 !important;
    }

    /* 4. Date / Reference: 18px / 400 */
    #printable-report .header-report-date,
    #printable-report .header-report-subtitle {
        font-size: 18px !important;
        font-weight: 400 !important;
    }

    /* 5. Patient / Doctor Name: 20px / 700 */
    #printable-report .report-info-value.fw-semibold,
    #printable-report .report-info-value.fw-bold {
        font-size: 20px !important;
        font-weight: 700 !important;
    }

    /* 6. Patient / Doctor Details: 18px / 400 */
    #printable-report .report-info-value {
        font-size: 18px !important;
        font-weight: 400 !important;
    }
    #printable-report .report-info-label {
        font-size: 12px !important;
        font-weight: 600 !important;
    }

    /* 7. Section Headings: 18px / 700 */
    #printable-report .report-section-title {
        font-size: 18px !important;
        font-weight: 700 !important;
    }

    /* 8. Table Headings: 16px / 700 */
    #printable-report .report-table thead th,
    #printable-report table thead th,
    #printable-report thead > tr > th,
    #printable-report thead th {
        font-size: 16px !important;
        font-weight: 700 !important;
    }

    /* ─── Billing Details Table Header Space Rebalancing (Print) ─── */
    #printable-report .billing-table thead th {
        padding-left: .35rem !important;
        padding-right: .35rem !important;
    }
    #printable-report .billing-table thead th:nth-child(4), /* RAD */
    #printable-report .billing-table thead th:nth-child(5), /* LAB */
    #printable-report .billing-table thead th:nth-child(8), /* Tax */
    #printable-report .billing-table thead th:nth-child(10) /* Paid */ {
        width: 1%;
        white-space: nowrap;
    }
    #printable-report .billing-table thead th:last-child {
        border-right: 1.5px solid #374151 !important;
    }
    #printable-report .billing-table tbody td:last-child,
    #printable-report .billing-table tfoot td:last-child {
        border-right: 1px solid #e5e7eb !important;
    }

    /* 9. Table Body: 16px / 400 */
    #printable-report .report-table tbody td,
    #printable-report table tbody td,
    #printable-report .report-table td,
    #printable-report table td {
        font-size: 16px !important;
        font-weight: 400 !important;
    }
    #printable-report .report-table tbody td .small,
    #printable-report .report-table tbody td.small,
    #printable-report table tbody td .small,
    #printable-report table tbody td.small {
        font-size: 16px !important;
    }

    /* 10. Normal Body Text: 16px / 400 */
    #printable-report p,
    #printable-report .alert {
        font-size: 16px !important;
        font-weight: 400 !important;
    }

    /* Stat Cards label / value */
    #printable-report .stat-label {
        font-size: 13px !important;
    }
    #printable-report .stat-value {
        font-size: 1.5rem !important;
    }

    /* 11. Signatures */
    #printable-report .signature-name,
    #printable-report .sig-name,
    #printable-report .report-sig-name {
        font-size: 14px !important;
        font-weight: 700 !important;
    }
    #printable-report .signature-title,
    #printable-report .sig-title,
    #printable-report .report-sig-title,
    #printable-report .sig-role,
    #printable-report .signature-role {
        font-size: 11px !important;
        font-weight: 400 !important;
    }

    /* 12. Footer / Meta: 14px / 400 */
    #printable-report .print-footer,
    #printable-report .print-footer *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]),
    #printable-report .footer-disclaimer,
    #printable-report .footer-custom,
    #printable-report .footer-meta,
    #printable-report .footer-meta *:not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not([class*="fa-"]) {
        font-size: 14px !important;
        font-weight: 400 !important;
    }
}
</style>

@endsection