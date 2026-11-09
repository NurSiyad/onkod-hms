@extends('layouts.app')

@section('title', 'Patient Profile')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('patients.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
            </a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user text-danger me-2"></i> {{ $patient->first_name }} {{ $patient->last_name }}</h2>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->canShowAction('patients.medical_report'))
            <a href="{{ route('reports.medical', ['patient_id' => $patient->id]) }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-file-medical me-1"></i> Medical Report
            </a>
            @endif
            @if(auth()->user()->canShowAction('patients.edit'))
            <a href="{{ route('patients.edit', $patient->id) }}" class="btn btn-danger-custom">
                <i class="fa-solid fa-pen me-1"></i> Edit Patient
            </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Patient Info Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-body text-center py-5">
                    <div class="mx-auto bg-danger text-white rounded-circle d-flex justify-content-center align-items-center fw-bold text-uppercase mb-3" style="width:80px;height:80px;font-size:1.8rem;">
                        {{ substr($patient->first_name, 0, 1) }}{{ substr($patient->last_name, 0, 1) }}
                    </div>
                    <h4 class="fw-bold">{{ $patient->first_name }} {{ $patient->last_name }}</h4>
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle mb-3">
                        PT-{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
                    </span>
                    <ul class="list-unstyled text-start mt-3">
                        <li class="py-2 border-bottom"><i class="fa-solid fa-envelope text-danger me-2 w-5"></i>{{ $patient->email ?? 'No email' }}</li>
                        <li class="py-2 border-bottom"><i class="fa-solid fa-phone text-danger me-2"></i>{{ $patient->phone ?? 'N/A' }}</li>
                        <li class="py-2 border-bottom"><i class="fa-solid fa-location-dot text-danger me-2"></i>{{ $patient->address ?? 'N/A' }}</li>
                        <li class="py-2 border-bottom"><i class="fa-solid fa-cake-candles text-danger me-2"></i>{{ $patient->dob ? \Carbon\Carbon::parse($patient->dob)->format('M d, Y') : 'N/A' }}</li>
                        <li class="py-2 border-bottom"><i class="fa-solid fa-venus-mars text-danger me-2"></i>{{ $patient->gender }}</li>
                        <li class="py-2"><i class="fa-solid fa-droplet text-danger me-2"></i><span class="badge bg-danger">{{ $patient->blood_group ?? 'Unknown' }}</span></li>
                    </ul>
                </div>
            </div>
            @if($patient->medical_history)
            <div class="card shadow-sm border-0 rounded-3 mt-3">
                <div class="card-header bg-white border-bottom pt-3">
                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-notes-medical text-danger me-2"></i> Medical History</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-0" style="white-space: pre-line;">{{ $patient->medical_history }}</p>
                </div>
            </div>
            @endif
        </div>

        <!-- Tabs -->
        <div class="col-lg-8">
            <ul class="nav nav-tabs mb-3 flex-wrap" id="patientTabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#appointments">Appointments ({{ $appointments->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#admissions">Admissions ({{ $admissions->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#emergency">Emergency ({{ $emergencyCases->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#bills">Bills ({{ $bills->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#prescriptions">Prescriptions ({{ $prescriptions->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pharmacy">Pharmacy Sales ({{ $pharmacySales->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#labs">Lab Reports ({{ $labReports->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#radiology">Radiology ({{ $radRequests->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#operations">Operations ({{ $operations->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#referrals">Referrals ({{ $referrals->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ambulance">Ambulance ({{ $ambulanceRequests->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#maternity">Maternity ({{ $maternities->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#bloodRequests">Blood Requests ({{ $bloodRequests->count() }})</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#bloodIssues">Blood Issues ({{ $bloodIssues->count() }})</button></li>
            </ul>
            <div class="tab-content">
                <!-- Appointments Tab -->
                <div class="tab-pane fade show active" id="appointments">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Doctor / Staff</th><th>Department</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($appointments as $apt)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('M d, Y') }}</td>
                                        <td>{{ $apt->staff ? $apt->staff->first_name . ' ' . $apt->staff->last_name : 'N/A' }}</td>
                                        <td>{{ $apt->department->name ?? 'N/A' }}</td>
                                        <td>
                                            @php $bc = ['pending'=>'warning text-dark','confirmed'=>'primary','completed'=>'success','cancelled'=>'danger']; @endphp
                                            <span class="badge bg-{{ $bc[$apt->status] ?? 'secondary' }}">{{ ucfirst($apt->status) }}</span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No appointments yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Admissions Tab -->
                <div class="tab-pane fade" id="admissions">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Admission No.</th><th>Ward / Bed</th><th>Admitted Date</th><th>Doctor</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($admissions as $adm)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $adm->admission_number }}</td>
                                        <td>{{ $adm->ward->name ?? 'N/A' }} (Bed: {{ $adm->bed->bed_number ?? 'N/A' }})</td>
                                        <td>{{ \Carbon\Carbon::parse($adm->admitted_at ?? $adm->admission_date)->format('M d, Y') }}</td>
                                        <td>{{ $adm->staff ? $adm->staff->first_name . ' ' . $adm->staff->last_name : 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $adm->status == 'admitted' || $adm->status == 'under_treatment' ? 'success' : ($adm->status == 'discharged' ? 'secondary' : 'warning text-dark') }}">
                                                {{ ucfirst(str_replace('_', ' ', $adm->status)) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No admissions found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Emergency Cases Tab -->
                <div class="tab-pane fade" id="emergency">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Case No.</th><th>Triage Level</th><th>Arrival Date</th><th>Attending Staff</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($emergencyCases as $emg)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $emg->case_number }}</td>
                                        <td>
                                            <span class="badge bg-{{ strtolower($emg->triage_level) == 'red' || strtolower($emg->triage_level) == 'immediate' ? 'danger' : (strtolower($emg->triage_level) == 'yellow' ? 'warning text-dark' : 'success') }}">
                                                {{ ucfirst($emg->triage_level) }}
                                            </span>
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($emg->arrival_time ?? $emg->created_at)->format('M d, Y h:i A') }}</td>
                                        <td>{{ $emg->staff ? $emg->staff->first_name . ' ' . $emg->staff->last_name : 'N/A' }}</td>
                                        <td><span class="badge bg-secondary">{{ ucfirst($emg->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No emergency cases found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bills Tab -->
                <div class="tab-pane fade" id="bills">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Bill No.</th><th>Total</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($bills as $bill)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $bill->bill_number }}</td>
                                        <td>${{ number_format($bill->total, 2) }}</td>
                                        <td><span class="badge bg-{{ $bill->payment_status == 'paid' ? 'success' : ($bill->payment_status == 'partial' ? 'info text-dark' : 'warning text-dark') }}">{{ ucfirst($bill->payment_status) }}</span></td>
                                        <td>{{ $bill->created_at->format('M d, Y') }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No bills found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Prescriptions Tab -->
                <div class="tab-pane fade" id="prescriptions">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Prescribed By</th><th>Medicines</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($prescriptions as $rx)
                                    <tr>
                                        <td>{{ $rx->created_at->format('M d, Y') }}</td>
                                        <td>{{ $rx->staff ? $rx->staff->first_name . ' ' . $rx->staff->last_name : 'N/A' }}</td>
                                        <td>{{ $rx->medicines }}</td>
                                        <td><span class="badge bg-{{ $rx->status == 'dispensed' ? 'success' : ($rx->status == 'cancelled' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($rx->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No prescriptions yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pharmacy Sales Tab -->
                <div class="tab-pane fade" id="pharmacy">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Invoice #</th><th>Sale Date</th><th>Total</th><th>Paid</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($pharmacySales as $sale)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $sale->invoice_number }}</td>
                                        <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('M d, Y') }}</td>
                                        <td class="fw-bold">${{ number_format($sale->total_amount, 2) }}</td>
                                        <td>${{ number_format($sale->paid_amount ?? 0, 2) }}</td>
                                        <td>
                                            @if(($sale->paid_amount ?? 0) >= $sale->total_amount || $sale->status === 'completed')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i>Paid</span>
                                            @else
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-hourglass-half me-1"></i>Not Paid</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No pharmacy sales recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Lab Reports Tab -->
                <div class="tab-pane fade" id="labs">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Test Name</th><th>Result</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($labReports as $lr)
                                    <tr>
                                        <td>{{ $lr->labTest->name ?? 'N/A' }}</td>
                                        <td>{{ $lr->result_summary ?? 'Pending' }}</td>
                                        <td>{{ $lr->created_at->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $lr->status == 'completed' ? 'success' : 'warning text-dark' }}">{{ ucfirst($lr->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No lab reports yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Radiology Tab -->
                <div class="tab-pane fade" id="radiology">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Request No.</th>
                                        <th>Service</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        @if(auth()->user()->hasPermission('radiology.payment_status'))
                                        <th>Payment</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($radRequests as $rad)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $rad->request_number }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $rad->service_name }}</span>
                                            <small class="d-block text-muted">{{ strtoupper(str_replace('_', ' ', $rad->service_type)) }}</small>
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($rad->request_date)->format('M d, Y') }}</td>
                                        <td>
                                            @if($rad->status === 'completed')
                                                <span class="badge bg-success">Completed</span>
                                            @elseif($rad->status === 'in_progress')
                                                <span class="badge bg-info text-dark">In Progress</span>
                                            @elseif($rad->status === 'cancelled')
                                                <span class="badge bg-danger">Cancelled</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            @endif
                                        </td>
                                        @if(auth()->user()->hasPermission('radiology.payment_status'))
                                        <td>
                                            @if($rad->payment_status === 'paid')
                                                <span class="badge bg-success">Paid</span>
                                            @elseif($rad->payment_status === 'partial')
                                                <span class="badge bg-warning text-dark">Partial</span>
                                            @elseif($rad->payment_status === 'unpaid')
                                                <span class="badge bg-danger">Unpaid</span>
                                            @else
                                                <span class="badge bg-secondary">N/A</span>
                                            @endif
                                        </td>
                                        @endif
                                    </tr>
                                    @empty
                                    <tr><td colspan="{{ auth()->user()->hasPermission('radiology.payment_status') ? 5 : 4 }}" class="text-center py-3 text-muted">No radiology requests yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Operations Tab -->
                <div class="tab-pane fade" id="operations">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Operation No.</th><th>Procedure</th><th>Surgeon</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($operations as $op)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $op->operation_number }}</td>
                                        <td class="fw-semibold">{{ $op->operation_name ?? $op->procedure_name ?? 'N/A' }}</td>
                                        <td>{{ $op->surgeon ? $op->surgeon->first_name . ' ' . $op->surgeon->last_name : 'N/A' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($op->operation_date)->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $op->status == 'completed' ? 'success' : 'warning text-dark' }}">{{ ucfirst($op->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No operations recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Referrals Tab -->
                <div class="tab-pane fade" id="referrals">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Referral No.</th><th>Referring Doctor</th><th>Destination / Receiving</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($referrals as $ref)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $ref->referral_number }}</td>
                                        <td>{{ $ref->referringStaff ? $ref->referringStaff->first_name . ' ' . $ref->referringStaff->last_name : 'N/A' }}</td>
                                        <td>{{ $ref->receivingStaff ? $ref->receivingStaff->first_name . ' ' . $ref->receivingStaff->last_name : ($ref->external_facility ?? 'Internal') }}</td>
                                        <td>{{ \Carbon\Carbon::parse($ref->referral_date)->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $ref->status == 'completed' ? 'success' : 'secondary' }}">{{ ucfirst($ref->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No referrals recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Ambulance Requests Tab -->
                <div class="tab-pane fade" id="ambulance">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Request No.</th><th>Pickup Location</th><th>Destination</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($ambulanceRequests as $amb)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $amb->request_number }}</td>
                                        <td>{{ $amb->pickup_location }}</td>
                                        <td>{{ $amb->destination }}</td>
                                        <td>{{ \Carbon\Carbon::parse($amb->created_at)->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $amb->status == 'completed' ? 'success' : 'warning text-dark' }}">{{ ucfirst($amb->status) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No ambulance requests found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Maternity Tab -->
                <div class="tab-pane fade" id="maternity">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Maternity No.</th>
                                        <th>Doctor</th>
                                        <th>Gravida / Para</th>
                                        <th>Gestational Age</th>
                                        <th>EDD</th>
                                        <th>Risk Level</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($maternities as $m)
                                    <tr>
                                        <td>
                                            @if(Route::has('maternity.mothers.show'))
                                            <a href="{{ route('maternity.mothers.show', $m) }}" class="fw-semibold text-primary text-decoration-none">{{ $m->maternity_number }}</a>
                                            @else
                                            <span class="fw-semibold text-primary">{{ $m->maternity_number }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $m->attendingDoctor ? $m->attendingDoctor->first_name . ' ' . $m->attendingDoctor->last_name : 'N/A' }}</td>
                                        <td>G{{ $m->gravida ?? 0 }} / P{{ $m->para ?? 0 }}</td>
                                        <td>{{ $m->gestational_age_weeks ? $m->gestational_age_weeks . ' wks' : ($m->current_gestational_age ? $m->current_gestational_age . ' wks' : 'N/A') }}</td>
                                        <td>{{ $m->edd ? \Carbon\Carbon::parse($m->edd)->format('M d, Y') : 'N/A' }}</td>
                                        <td><span class="badge {{ $m->risk_badge }}">{{ ucfirst($m->risk_level ?? 'N/A') }}</span></td>
                                        <td><span class="badge {{ $m->status_badge }}">{{ ucfirst($m->status ?? 'N/A') }}</span></td>
                                        <td class="text-end">
                                            @if(Route::has('maternity.mothers.show'))
                                            <a href="{{ route('maternity.mothers.show', $m) }}" class="btn btn-sm btn-outline-primary" title="View Maternity Record">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="8" class="text-center py-3 text-muted">No maternity records found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Blood Requests Tab -->
                <div class="tab-pane fade" id="bloodRequests">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Request No.</th>
                                        <th>Blood Group</th>
                                        <th>Units</th>
                                        <th>Priority</th>
                                        <th>Doctor</th>
                                        <th>Request Date</th>
                                        <th>Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bloodRequests as $br)
                                    <tr>
                                        <td>
                                            @if(Route::has('blood_requests.show'))
                                            <a href="{{ route('blood_requests.show', $br) }}" class="fw-semibold text-primary text-decoration-none">{{ $br->request_number }}</a>
                                            @else
                                            <span class="fw-semibold text-primary">{{ $br->request_number }}</span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-danger">{{ $br->blood_group }}</span></td>
                                        <td>{{ $br->required_units }}</td>
                                        <td>{!! $br->priority_badge !!}</td>
                                        <td>{{ $br->doctor ? $br->doctor->first_name . ' ' . $br->doctor->last_name : 'N/A' }}</td>
                                        <td>{{ $br->request_date ? \Carbon\Carbon::parse($br->request_date)->format('M d, Y') : 'N/A' }}</td>
                                        <td>{!! $br->status_badge !!}</td>
                                        <td class="text-end">
                                            @if(Route::has('blood_requests.show'))
                                            <a href="{{ route('blood_requests.show', $br) }}" class="btn btn-sm btn-outline-primary" title="View Blood Request">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="8" class="text-center py-3 text-muted">No blood requests found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Blood Issues Tab -->
                <div class="tab-pane fade" id="bloodIssues">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Issue No.</th>
                                        <th>Request No.</th>
                                        <th>Blood Group</th>
                                        <th>Units Issued</th>
                                        <th>Issue Date</th>
                                        <th>Issued By</th>
                                        <th>Billing Status</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bloodIssues as $bi)
                                    <tr>
                                        <td class="fw-semibold text-primary">{{ $bi->issue_number }}</td>
                                        @php
                                            $biRequestOwned = $bi->bloodRequest && $bi->bloodRequest->patient_id === $patient->id;
                                        @endphp
                                        <td>
                                            @if($biRequestOwned && Route::has('blood_requests.show'))
                                            <a href="{{ route('blood_requests.show', $bi->blood_request_id) }}" class="text-decoration-none fw-medium">{{ $bi->bloodRequest->request_number }}</a>
                                            @elseif($biRequestOwned)
                                            <span>{{ $bi->bloodRequest->request_number }}</span>
                                            @elseif($bi->bloodRequest)
                                            {{-- Parent request belongs to a different patient; show number but suppress link --}}
                                            <span class="text-muted" title="Request belongs to another patient">{{ $bi->bloodRequest->request_number }}</span>
                                            @else
                                            <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-danger">{{ $bi->blood_group }}</span></td>
                                        <td>{{ $bi->units_issued }}</td>
                                        <td>{{ $bi->issue_date ? \Carbon\Carbon::parse($bi->issue_date)->format('M d, Y') : 'N/A' }}</td>
                                        <td>{{ $bi->issuedBy?->name ?? 'N/A' }}</td>
                                        <td>
                                            @if($bi->billing_status === 'billed')
                                                <span class="badge bg-success">Billed</span>
                                            @elseif($bi->billing_status === 'not_billed')
                                                <span class="badge bg-warning text-dark">Not Billed</span>
                                            @else
                                                <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $bi->billing_status ?? 'N/A')) }}</span>
                                            @endif
                                            @if($bi->bill && Route::has('bills.show'))
                                                <a href="{{ route('bills.show', $bi->bill_id) }}" class="badge bg-info text-dark text-decoration-none ms-1" title="View Bill #{{ $bi->bill->bill_number }}">#{{ $bi->bill->bill_number }}</a>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($biRequestOwned && Route::has('blood_requests.show'))
                                            <a href="{{ route('blood_requests.show', $bi->blood_request_id) }}" class="btn btn-sm btn-outline-primary" title="View Associated Blood Request">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            @else
                                            <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="8" class="text-center py-3 text-muted">No blood issues found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
