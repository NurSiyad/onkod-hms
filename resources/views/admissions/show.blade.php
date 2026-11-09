@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('admissions.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Admissions
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-hospital-user text-danger me-2"></i>
                Admission: <span class="text-danger">{{ $admission->admission_number }}</span>
            </h2>
        </div>
        <div class="d-flex gap-2">
            <button onclick="downloadPDF('printable-admission-record', 'Admission_Record_{{ $admission->admission_number }}.pdf')" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </button>
            <button onclick="window.print()" class="btn btn-outline-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            @if($admission->status !== 'discharged')
                @if(auth()->user()->canShowAction('admissions.edit'))
                <a href="{{ route('admissions.edit', $admission) }}" class="btn btn-outline-primary shadow-sm">
                    <i class="fa-solid fa-pen me-1"></i> Edit
                </a>
                @endif
                @if(auth()->user()->canShowAction('admissions.discharge'))
                <a href="{{ route('admissions.discharge', $admission) }}" class="btn btn-warning shadow-sm text-white">
                    <i class="fa-solid fa-door-open me-1"></i> Discharge
                </a>
                @endif
                @if(auth()->user()->canShowAction('admissions.generate_bill'))
                <a href="{{ route('bills.create', ['admission_id' => $admission->id]) }}" class="btn btn-success shadow-sm">
                    <i class="fa-solid fa-file-invoice me-1"></i> Generate Bill
                </a>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div id="printable-admission-record">
        <!-- Print Header (only visible on print/PDF) -->
        <div class="d-none d-print-block pdf-only-header mb-4">
            @include('partials.print_header', [
                'title' => 'ADMISSION & DISCHARGE RECORD',
                'subtitle' => "Admission No: {$admission->admission_number}\nStatus: " . strtoupper($admission->status)
            ])
        </div>

        <!-- Top Info Row -->
    <div class="row g-4 mb-4">
        <!-- Patient Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user text-danger me-2"></i>Patient Information</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto fw-bold" style="width:60px;height:60px;font-size:1.4rem;">
                            {{ strtoupper(substr($admission->patient->first_name ?? 'P', 0, 1)) }}{{ strtoupper(substr($admission->patient->last_name ?? '', 0, 1)) }}
                        </div>
                        <h5 class="fw-bold mb-1 mt-2">{{ $admission->patient->first_name }} {{ $admission->patient->last_name }}</h5>
                        <span class="badge bg-light text-dark border">PID: {{ $admission->patient_id }}</span>
                    </div>
                    <ul class="list-unstyled mb-0">
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Gender</span>
                            <span class="fw-semibold text-capitalize">{{ $admission->patient->gender ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Date of Birth</span>
                            <span class="fw-semibold">{{ $admission->patient->dob ? \Carbon\Carbon::parse($admission->patient->dob)->format('M d, Y') : 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Blood Group</span>
                            <span class="badge bg-danger">{{ $admission->patient->blood_group ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Phone</span>
                            <span class="fw-semibold">{{ $admission->patient->phone ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 d-flex justify-content-between">
                            <span class="text-muted small">Medical History</span>
                            <span class="fw-semibold text-end" style="font-size:0.82rem;max-width:55%;">{{ $admission->patient->medical_history ?? 'None' }}</span>
                        </li>
                    </ul>
                    <a href="{{ route('patients.show', $admission->patient_id) }}" class="btn btn-outline-primary w-100 mt-3 btn-sm">
                        <i class="fa-solid fa-eye me-1"></i> View Full Patient Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Admission Details Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom pt-4 pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clipboard-list text-danger me-2"></i>Admission Details</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="py-2 border-bottom d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Status</span>
                            {!! $admission->status_badge !!}
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Ward</span>
                            <span class="fw-semibold">{{ $admission->ward->name }} <small class="text-muted">({{ ucfirst($admission->ward->ward_type) }})</small></span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Bed</span>
                            <span class="fw-bold text-primary">{{ $admission->bed->bed_number ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Doctor</span>
                            <span class="fw-semibold">Dr. {{ $admission->staff->first_name }} {{ $admission->staff->last_name }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Department</span>
                            <span class="fw-semibold">{{ $admission->department->name ?? 'N/A' }}</span>
                        </li>
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Admission Date</span>
                            <span class="fw-semibold">{{ \Carbon\Carbon::parse($admission->admission_date)->format('M d, Y H:i') }}</span>
                        </li>
                        @if($admission->estimated_discharge_date)
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Est. Discharge</span>
                            <span class="fw-semibold">{{ \Carbon\Carbon::parse($admission->estimated_discharge_date)->format('M d, Y') }}</span>
                        </li>
                        @endif
                        @if($admission->actual_discharge_date)
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted small">Actual Discharge</span>
                            <span class="fw-semibold text-success">{{ \Carbon\Carbon::parse($admission->actual_discharge_date)->format('M d, Y H:i') }}</span>
                        </li>
                        @endif
                        <li class="py-2 d-flex justify-content-between">
                            <span class="text-muted small">Duration</span>
                            <span class="badge bg-info text-dark">{{ $admission->duration_days }} Day(s)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Diagnosis & Notes -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-stethoscope text-danger me-2"></i>Diagnosis</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0" style="font-size:0.9rem;">{{ $admission->diagnosis }}</p>
                </div>
            </div>
            @if($admission->notes)
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-3">
                <div class="card-header bg-white border-bottom pt-3 pb-2">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-note-sticky text-danger me-2"></i>Admission Notes</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0 text-muted" style="font-size:0.9rem;">{{ $admission->notes }}</p>
                </div>
            </div>
            @endif
            @if($admission->discharge_notes)
            <div class="card shadow-sm border-0 rounded-3 bg-warning bg-opacity-10 border-warning mb-3">
                <div class="card-body">
                    <h6 class="fw-bold text-warning mb-2"><i class="fa-solid fa-door-open me-2"></i>Discharge Notes</h6>
                    <p class="mb-0" style="font-size:0.9rem;">{{ $admission->discharge_notes }}</p>
                </div>
            </div>
            @endif

            <!-- Add Note Form (if not discharged) -->
            @if($admission->status !== 'discharged')
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white border-bottom pt-3 pb-2">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen-to-square text-danger me-2"></i>Add Progress Note</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('admissions.addNote', $admission) }}" method="POST">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label x-small text-muted">Note Type</label>
                                <select name="note_type" class="form-select form-select-sm">
                                    <option value="progress">Progress</option>
                                    <option value="vitals">Vitals</option>
                                    <option value="treatment">Treatment</option>
                                    <option value="nursing">Nursing</option>
                                </select>
                            </div>
                            <div class="col-3">
                                <label class="form-label x-small text-muted">BP</label>
                                <input type="text" name="blood_pressure" class="form-control form-control-sm" placeholder="120/80">
                            </div>
                            <div class="col-3">
                                <label class="form-label x-small text-muted">Pulse</label>
                                <input type="text" name="pulse" class="form-control form-control-sm" placeholder="72">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4">
                                <label class="form-label x-small text-muted">Temp (°C)</label>
                                <input type="text" name="temperature" class="form-control form-control-sm" placeholder="36.5">
                            </div>
                            <div class="col-4">
                                <label class="form-label x-small text-muted">SpO2 (%)</label>
                                <input type="text" name="oxygen_saturation" class="form-control form-control-sm" placeholder="98">
                            </div>
                            <div class="col-4">
                                <label class="form-label x-small text-muted">Weight (kg)</label>
                                <input type="text" name="weight" class="form-control form-control-sm" placeholder="70">
                            </div>
                        </div>
                        <textarea name="notes" class="form-control mb-2" rows="2" placeholder="Write progress note..." required></textarea>
                        <button type="submit" class="btn btn-danger-custom btn-sm w-100">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Note
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Tabs: Progress Notes, Bills, Prescriptions, Lab Reports -->
    <ul class="nav nav-tabs mb-3" id="admissionTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="notes-tab" data-bs-toggle="tab" data-bs-target="#notes-panel" type="button">
                <i class="fa-solid fa-notes-medical me-1"></i> Progress Notes ({{ $admission->notes_count ?? $admission->admissionNotes->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="bills-tab" data-bs-toggle="tab" data-bs-target="#bills-panel" type="button">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Bills ({{ $admission->bills->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions-panel" type="button">
                <i class="fa-solid fa-prescription me-1"></i> Prescriptions ({{ $admission->prescriptions->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="lab-tab" data-bs-toggle="tab" data-bs-target="#lab-panel" type="button">
                <i class="fa-solid fa-flask me-1"></i> Lab Reports ({{ $admission->labReports->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="mar-tab" data-bs-toggle="tab" data-bs-target="#mar-panel" type="button">
                <i class="fa-solid fa-clipboard-list me-1"></i> Medication Sheet (MAR) ({{ $admission->medicationSchedules->where('status', 'active')->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="admissionTabsContent">
        <!-- Progress Notes Tab -->
        <div class="tab-pane fade show active" id="notes-panel" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body p-0">
                    @forelse($admission->admissionNotes as $note)
                    <div class="p-4 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="d-flex gap-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:36px;height:36px;font-size:0.8rem;">
                                    {{ strtoupper(substr($note->staff->first_name ?? 'U', 0, 1)) }}
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold">{{ $note->staff->user->name ?? $note->staff->first_name . ' ' . $note->staff->last_name }}</h6>
                                    <small class="text-muted">{{ $note->created_at->format('M d, Y H:i') }} &bull; <span class="badge bg-secondary text-capitalize">{{ $note->note_type }}</span></small>
                                </div>
                            </div>
                            @if($note->blood_pressure || $note->pulse || $note->temperature || $note->oxygen_saturation)
                            <div class="d-flex gap-2 flex-wrap">
                                @if($note->blood_pressure) <span class="badge bg-light text-dark border"><i class="fa-solid fa-heart me-1 text-danger"></i>BP: {{ $note->blood_pressure }}</span> @endif
                                @if($note->pulse) <span class="badge bg-light text-dark border"><i class="fa-solid fa-heartbeat me-1 text-danger"></i>{{ $note->pulse }} bpm</span> @endif
                                @if($note->temperature) <span class="badge bg-light text-dark border"><i class="fa-solid fa-thermometer-half me-1 text-warning"></i>{{ $note->temperature }}°C</span> @endif
                                @if($note->oxygen_saturation) <span class="badge bg-light text-dark border"><i class="fa-solid fa-lungs me-1 text-info"></i>SpO2: {{ $note->oxygen_saturation }}%</span> @endif
                                @if($note->weight) <span class="badge bg-light text-dark border">{{ $note->weight }} kg</span> @endif
                            </div>
                            @endif
                        </div>
                        @if($note->notes)
                        <p class="mt-2 mb-0 ms-5 text-dark" style="font-size:0.9rem;">{{ $note->notes }}</p>
                        @endif
                    </div>
                    @empty
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-notes-medical fs-1 text-light mb-3 d-block"></i>
                        No progress notes yet.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Financial & Bills Tab -->
        <div class="tab-pane fade" id="bills-panel" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i> Admission Financial & Billing Summary</h6>
                        <a href="{{ route('bills.create', ['admission_id' => $admission->id, 'patient_id' => $admission->patient_id]) }}" class="btn btn-sm btn-success">
                            <i class="fa-solid fa-plus me-1"></i> Generate Admission Bill
                        </a>
                    </div>

                    @php
                        $totalBilled = $admission->bills->sum('total');
                        $totalPaid = $admission->bills->sum('paid_amount');
                        $totalOutstanding = max(0, $totalBilled - $totalPaid);
                    @endphp

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">Total IPD Billed</span>
                                <span class="fw-bold fs-5 text-dark">${{ number_format($totalBilled, 2) }}</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">Total Paid Against Admission</span>
                                <span class="fw-bold fs-5 text-success">${{ number_format($totalPaid, 2) }}</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <span class="text-muted small d-block">Outstanding Balance</span>
                                <span class="fw-bold fs-5 text-danger">${{ number_format($totalOutstanding, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark mb-2">Admission Invoices</h6>
                    @forelse($admission->bills as $bill)
                    <div class="d-flex justify-content-between align-items-center py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <h6 class="mb-0 fw-bold text-primary">
                                {{ $bill->bill_number }}
                                <span class="badge bg-purple text-white ms-1" style="background-color: #6f42c1; font-size: 0.65rem;">IPD Bill</span>
                            </h6>
                            <small class="text-muted">
                                Date: {{ $bill->bill_date ? \Carbon\Carbon::parse($bill->bill_date)->format('M d, Y') : $bill->created_at->format('M d, Y') }}
                                @if($bill->account) &bull; Account: {{ $bill->account->name }} @endif
                            </small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold">${{ number_format($bill->total, 2) }}</div>
                            <small class="text-muted d-block">Paid: ${{ number_format($bill->paid_amount, 2) }}</small>
                            @if($bill->payment_status === 'paid')
                                <span class="badge bg-success">Paid</span>
                            @elseif($bill->payment_status === 'partial')
                                <span class="badge bg-warning text-dark">Partial</span>
                            @else
                                <span class="badge bg-danger">Pending</span>
                            @endif
                        </div>
                        <a href="{{ route('bills.show', $bill) }}" class="btn btn-sm btn-light border ms-3"><i class="fa-solid fa-eye"></i></a>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">No admission bills generated yet.</div>
                    @endforelse

                    @if($admission->radiologyRequests && $admission->radiologyRequests->isNotEmpty())
                    <hr class="my-4">
                    <h6 class="fw-bold text-dark mb-2">Linked Radiology Services</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Request No</th>
                                    <th>Service</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="text-end">Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($admission->radiologyRequests as $rad)
                                <tr>
                                    <td class="fw-semibold text-primary">{{ $rad->request_number }}</td>
                                    <td>{{ $rad->service_name }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($rad->status) }}</span></td>
                                    <td>
                                        @if($rad->payment_status === 'paid')
                                            <span class="badge bg-success">Paid</span>
                                        @elseif($rad->payment_status === 'partial')
                                            <span class="badge bg-warning text-dark">Partial</span>
                                        @elseif($rad->payment_status === 'unpaid')
                                            <span class="badge bg-danger text-white">Unpaid</span>
                                        @else
                                            <span class="badge bg-secondary">N/A</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold">${{ number_format($rad->cost, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Prescriptions Tab -->
        <div class="tab-pane fade" id="prescriptions-panel" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    @forelse($admission->prescriptions as $rx)
                    <div class="d-flex justify-content-between align-items-center py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <h6 class="mb-0 fw-bold">#{{ $rx->id }} — {{ $rx->staff->first_name ?? '' }} {{ $rx->staff->last_name ?? '' }}</h6>
                            <small class="text-muted">{{ $rx->prescribed_at ? \Carbon\Carbon::parse($rx->prescribed_at)->format('M d, Y') : $rx->created_at->format('M d, Y') }}</small>
                        </div>
                        <a href="{{ route('prescriptions.show', $rx) }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-eye"></i></a>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">No prescriptions for this admission.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Lab Reports Tab -->
        <div class="tab-pane fade" id="lab-panel" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-body">
                    @forelse($admission->labReports as $lab)
                    <div class="d-flex justify-content-between align-items-center py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <h6 class="mb-0 fw-bold">{{ $lab->test_name ?? 'Lab Report #' . $lab->id }}</h6>
                            <small class="text-muted">{{ $lab->created_at->format('M d, Y') }}</small>
                        </div>
                        <a href="{{ route('lab_reports.show', $lab) }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-eye"></i></a>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted">No lab reports for this admission.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Medication Sheet (MAR) Tab -->
        <div class="tab-pane fade" id="mar-panel" role="tabpanel">
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pills text-danger me-2"></i> Inpatient Medication Orders (MAR)</h6>
                    <a href="{{ route('nursing_mar.patient', $admission->patient_id) }}" class="btn btn-sm btn-danger shadow-sm">
                        <i class="fa-solid fa-clipboard-check me-1"></i> Open Interactive Bedside MAR
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Medicine</th>
                                    <th>Dose / Route</th>
                                    <th>Frequency</th>
                                    <th>Daily Schedule Times</th>
                                    <th>Start / End Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($admission->medicationSchedules as $sch)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $sch->medicine_name }}</div>
                                        @if($sch->instructions)
                                            <div class="text-muted small">{{ $sch->instructions }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $sch->dose }}</div>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">{{ $sch->route }}</span>
                                    </td>
                                    <td>{{ $sch->frequency }}</td>
                                    <td>
                                        @php $times = is_array($sch->scheduled_times) ? $sch->scheduled_times : (json_decode($sch->scheduled_times, true) ?: []); @endphp
                                        @foreach($times as $t)
                                            <span class="badge bg-light text-dark border me-1">{{ $t }}</span>
                                        @endforeach
                                    </td>
                                    <td class="small">
                                        {{ \Carbon\Carbon::parse($sch->start_date)->format('M d, Y') }}
                                        {{ $sch->end_date ? ' - ' . \Carbon\Carbon::parse($sch->end_date)->format('M d, Y') : ' (Ongoing)' }}
                                    </td>
                                    <td>{!! $sch->status_badge !!}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No active medication schedules recorded for this admission.
                                        <div class="mt-2">
                                            <a href="{{ route('nursing_mar.patient', $admission->patient_id) }}" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-solid fa-plus me-1"></i> Transcribe Medication to MAR
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>{{-- #printable-admission-record --}}
</div>


<style>
.pdf-mode .pdf-only-header {
    display: block !important;
}
</style>
@endsection
