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
            @php
                $visibleTabs = $visibleTabs ?? [
                    'appointments' => true, 'admissions' => true, 'emergency' => true, 'bills' => true,
                    'prescriptions' => true, 'pharmacy' => true, 'labs' => true, 'radiology' => true,
                    'operations' => true, 'referrals' => true, 'ambulance' => true, 'maternity' => true,
                    'blood_requests' => true, 'blood_issues' => true,
                ];
                $canOpenTabRecord = $canOpenTabRecord ?? [];
                $tabOrder = [
                    'appointments', 'admissions', 'emergency', 'bills', 'prescriptions', 'pharmacy',
                    'labs', 'radiology', 'operations', 'referrals', 'ambulance', 'maternity',
                    'blood_requests', 'blood_issues',
                ];
                $firstVisibleTab = null;
                foreach ($tabOrder as $tk) {
                    if (!empty($visibleTabs[$tk])) {
                        $firstVisibleTab = $tk;
                        break;
                    }
                }
            @endphp

            @if(!$firstVisibleTab)
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="fa-solid fa-lock fs-2 mb-3 d-block text-secondary"></i>
                        <h5 class="fw-bold text-dark">No Profile Tabs Enabled</h5>
                        <p class="mb-0 small">Your role has access to view the patient summary, but no service or clinical tabs are currently enabled for your account.</p>
                    </div>
                </div>
            @else
            <ul class="nav nav-tabs mb-3 flex-wrap" id="patientTabs" role="tablist">
                @if(!empty($visibleTabs['appointments']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'appointments' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#appointments">Appointments ({{ $appointments->count() }})</button></li>@endif
                @if(!empty($visibleTabs['admissions']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'admissions' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#admissions">Admissions ({{ $admissions->count() }})</button></li>@endif
                @if(!empty($visibleTabs['emergency']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'emergency' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#emergency">Emergency ({{ $emergencyCases->count() }})</button></li>@endif
                @if(!empty($visibleTabs['bills']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'bills' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bills">Bills ({{ $bills->count() }})</button></li>@endif
                @if(!empty($visibleTabs['prescriptions']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'prescriptions' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#prescriptions">Prescriptions ({{ $prescriptions->count() }})</button></li>@endif
                @if(!empty($visibleTabs['pharmacy']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'pharmacy' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#pharmacy">Pharmacy Sales ({{ $pharmacySales->count() }})</button></li>@endif
                @if(!empty($visibleTabs['labs']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'labs' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#labs">Lab Reports ({{ $labReports->count() }})</button></li>@endif
                @if(!empty($visibleTabs['radiology']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'radiology' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#radiology">Radiology ({{ $radRequests->count() }})</button></li>@endif
                @if(!empty($visibleTabs['operations']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'operations' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#operations">Operations ({{ $operations->count() }})</button></li>@endif
                @if(!empty($visibleTabs['referrals']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'referrals' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#referrals">Referrals ({{ $referrals->count() }})</button></li>@endif
                @if(!empty($visibleTabs['ambulance']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'ambulance' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#ambulance">Ambulance ({{ $ambulanceRequests->count() }})</button></li>@endif
                @if(!empty($visibleTabs['maternity']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'maternity' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#maternity">Maternity ({{ $maternities->count() }})</button></li>@endif
                @if(!empty($visibleTabs['blood_requests']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'blood_requests' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bloodRequests">Blood Requests ({{ $bloodRequests->count() }})</button></li>@endif
                @if(!empty($visibleTabs['blood_issues']))<li class="nav-item"><button class="nav-link {{ $firstVisibleTab === 'blood_issues' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#bloodIssues">Blood Issues ({{ $bloodIssues->count() }})</button></li>@endif
            </ul>
            <div class="tab-content" id="patientTabsContent">
                <!-- Appointments Tab -->
                @if(!empty($visibleTabs['appointments']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'appointments' ? 'show active' : '' }}" id="appointments">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Doctor / Staff</th><th>Department</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($appointments as $apt)
                                    @php $aptHref = (!empty($canOpenTabRecord['appointments']) && Route::has('appointments.show')) ? route('appointments.show', $apt->id) : null; @endphp
                                    <tr @if($aptHref) class="patient-record-row" data-href="{{ $aptHref }}" style="cursor:pointer;" title="Double-click to open appointment" @endif>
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
                @endif

                <!-- Admissions Tab -->
                @if(!empty($visibleTabs['admissions']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'admissions' ? 'show active' : '' }}" id="admissions">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Admission No.</th><th>Ward / Bed</th><th>Admitted Date</th><th>Doctor</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($admissions as $adm)
                                    @php $admHref = (!empty($canOpenTabRecord['admissions']) && Route::has('admissions.show')) ? route('admissions.show', $adm->id) : null; @endphp
                                    <tr @if($admHref) class="patient-record-row" data-href="{{ $admHref }}" style="cursor:pointer;" title="Double-click to open admission" @endif>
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
                @endif

                <!-- Emergency Cases Tab -->
                @if(!empty($visibleTabs['emergency']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'emergency' ? 'show active' : '' }}" id="emergency">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Case No.</th><th>Triage Level</th><th>Arrival Date</th><th>Attending Staff</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($emergencyCases as $emg)
                                    @php $emgHref = (!empty($canOpenTabRecord['emergency']) && Route::has('emergency.show')) ? route('emergency.show', $emg->id) : null; @endphp
                                    <tr @if($emgHref) class="patient-record-row" data-href="{{ $emgHref }}" style="cursor:pointer;" title="Double-click to open emergency case" @endif>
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
                @endif

                <!-- Bills Tab -->
                @if(!empty($visibleTabs['bills']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'bills' ? 'show active' : '' }}" id="bills">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Bill No.</th><th>Total</th><th>Status</th><th>Date</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($bills as $bill)
                                    @php $billHref = (!empty($canOpenTabRecord['bills']) && Route::has('bills.show')) ? route('bills.show', $bill->id) : null; @endphp
                                    <tr @if($billHref) class="patient-record-row" data-href="{{ $billHref }}" style="cursor:pointer;" title="Double-click to open invoice" @endif>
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
                @endif

                <!-- Prescriptions Tab -->
                @if(!empty($visibleTabs['prescriptions']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'prescriptions' ? 'show active' : '' }}" id="prescriptions">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Prescribed By</th><th>Medicines</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($prescriptions as $rx)
                                    @php $rxHref = (!empty($canOpenTabRecord['prescriptions']) && Route::has('prescriptions.show')) ? route('prescriptions.show', $rx->id) : null; @endphp
                                    <tr @if($rxHref) class="patient-record-row" data-href="{{ $rxHref }}" style="cursor:pointer;" title="Double-click to open prescription" @endif>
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
                @endif

                <!-- Pharmacy Sales Tab -->
                @if(!empty($visibleTabs['pharmacy']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'pharmacy' ? 'show active' : '' }}" id="pharmacy">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Invoice #</th><th>Sale Date</th><th>Total</th><th>Paid</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($pharmacySales as $sale)
                                    @php $saleHref = (!empty($canOpenTabRecord['pharmacy']) && Route::has('pharmacy_sales.show')) ? route('pharmacy_sales.show', $sale->id) : null; @endphp
                                    <tr @if($saleHref) class="patient-record-row" data-href="{{ $saleHref }}" style="cursor:pointer;" title="Double-click to open pharmacy sale" @endif>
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
                @endif

                <!-- Lab Reports Tab -->
                @if(!empty($visibleTabs['labs']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'labs' ? 'show active' : '' }}" id="labs">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Test Name</th><th>Result</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($labReports as $lr)
                                    @php
                                        $labHref = (!empty($canOpenTabRecord['labs']) && Route::has('lab_reports.show') && (!auth()->user()->isLabTechnician() || $lr->is_released))
                                            ? route('lab_reports.show', $lr->id)
                                            : null;
                                    @endphp
                                    <tr @if($labHref) class="patient-record-row" data-href="{{ $labHref }}" style="cursor:pointer;" title="Double-click to open lab report" @endif>
                                        <td>{{ $lr->labTest->name ?? 'N/A' }}</td>
                                        <td>{{ $lr->result_summary ?? 'Pending' }}</td>
                                        <td>{{ $lr->created_at->format('M d, Y') }}</td>
                                        <td>
                                            @if(!$lr->is_released)
                                                <span class="badge bg-secondary">Awaiting Release</span>
                                            @else
                                                <span class="badge bg-{{ $lr->status == 'completed' ? 'success' : 'warning text-dark' }}">{{ ucfirst($lr->status) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No lab reports yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Radiology Tab -->
                @if(!empty($visibleTabs['radiology']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'radiology' ? 'show active' : '' }}" id="radiology">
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
                                    @php
                                        $radHref = (!empty($canOpenTabRecord['radiology']) && Route::has('radiology.show') && (!auth()->user()->isRadiologyTechnician() || ($rad->is_released && $rad->bill_id)))
                                            ? route('radiology.show', $rad->id)
                                            : null;
                                    @endphp
                                    <tr @if($radHref) class="patient-record-row" data-href="{{ $radHref }}" style="cursor:pointer;" title="Double-click to open radiology record" @endif>
                                        <td class="fw-semibold text-primary">{{ $rad->request_number }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $rad->service_name }}</span>
                                            <small class="d-block text-muted">{{ strtoupper(str_replace('_', ' ', $rad->service_type)) }}</small>
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($rad->request_date)->format('M d, Y') }}</td>
                                        <td>
                                            @if(!$rad->is_released)
                                                <span class="badge bg-secondary"><i class="fa-solid fa-lock me-1"></i> Waiting Release</span>
                                            @elseif($rad->status === 'completed')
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
                @endif

                <!-- Operations Tab -->
                @if(!empty($visibleTabs['operations']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'operations' ? 'show active' : '' }}" id="operations">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Operation No.</th><th>Procedure</th><th>Surgeon</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($operations as $op)
                                    @php $opHref = (!empty($canOpenTabRecord['operations']) && Route::has('operations.show')) ? route('operations.show', $op->id) : null; @endphp
                                    <tr @if($opHref) class="patient-record-row" data-href="{{ $opHref }}" style="cursor:pointer;" title="Double-click to open operation" @endif>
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
                @endif

                <!-- Referrals Tab -->
                @if(!empty($visibleTabs['referrals']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'referrals' ? 'show active' : '' }}" id="referrals">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Referral No.</th><th>Referring Doctor</th><th>Destination / Receiving</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($referrals as $ref)
                                    @php $refHref = (!empty($canOpenTabRecord['referrals']) && Route::has('referrals.show')) ? route('referrals.show', $ref->id) : null; @endphp
                                    <tr @if($refHref) class="patient-record-row" data-href="{{ $refHref }}" style="cursor:pointer;" title="Double-click to open referral" @endif>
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
                @endif

                <!-- Ambulance Requests Tab -->
                @if(!empty($visibleTabs['ambulance']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'ambulance' ? 'show active' : '' }}" id="ambulance">
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Request No.</th><th>Pickup Location</th><th>Destination</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($ambulanceRequests as $amb)
                                    @php $ambHref = (!empty($canOpenTabRecord['ambulance']) && Route::has('ambulance_requests.show')) ? route('ambulance_requests.show', $amb->id) : null; @endphp
                                    <tr @if($ambHref) class="patient-record-row" data-href="{{ $ambHref }}" style="cursor:pointer;" title="Double-click to open ambulance request" @endif>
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
                @endif

                <!-- Maternity Tab -->
                @if(!empty($visibleTabs['maternity']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'maternity' ? 'show active' : '' }}" id="maternity">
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
                                    @php $matHref = (!empty($canOpenTabRecord['maternity']) && Route::has('maternity.mothers.show')) ? route('maternity.mothers.show', $m) : null; @endphp
                                    <tr @if($matHref) class="patient-record-row" data-href="{{ $matHref }}" style="cursor:pointer;" title="Double-click to open maternity record" @endif>
                                        <td>
                                            @if($matHref)
                                            <a href="{{ $matHref }}" class="fw-semibold text-primary text-decoration-none">{{ $m->maternity_number }}</a>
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
                                            @if($matHref)
                                            <a href="{{ $matHref }}" class="btn btn-sm btn-outline-primary" title="View Maternity Record">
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
                @endif

                <!-- Blood Requests Tab -->
                @if(!empty($visibleTabs['blood_requests']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'blood_requests' ? 'show active' : '' }}" id="bloodRequests">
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
                                    @php $brHref = (!empty($canOpenTabRecord['blood_requests']) && Route::has('blood_requests.show')) ? route('blood_requests.show', $br) : null; @endphp
                                    <tr @if($brHref) class="patient-record-row" data-href="{{ $brHref }}" style="cursor:pointer;" title="Double-click to open blood request" @endif>
                                        <td>
                                            @if($brHref)
                                            <a href="{{ $brHref }}" class="fw-semibold text-primary text-decoration-none">{{ $br->request_number }}</a>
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
                                            @if($brHref)
                                            <a href="{{ $brHref }}" class="btn btn-sm btn-outline-primary" title="View Blood Request">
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
                @endif

                <!-- Blood Issues Tab -->
                @if(!empty($visibleTabs['blood_issues']))
                <div class="tab-pane fade {{ $firstVisibleTab === 'blood_issues' ? 'show active' : '' }}" id="bloodIssues">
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
                                    @php
                                        $biRequestOwned = $bi->bloodRequest && $bi->bloodRequest->patient_id === $patient->id;
                                        $biHref = ($biRequestOwned && !empty($canOpenTabRecord['blood_issues']) && Route::has('blood_requests.show'))
                                            ? route('blood_requests.show', $bi->blood_request_id)
                                            : null;
                                    @endphp
                                    <tr @if($biHref) class="patient-record-row" data-href="{{ $biHref }}" style="cursor:pointer;" title="Double-click to open associated blood request" @endif>
                                        <td class="fw-semibold text-primary">{{ $bi->issue_number }}</td>
                                        <td>
                                            @if($biRequestOwned && !empty($canOpenTabRecord['blood_issues']) && Route::has('blood_requests.show'))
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
                                            @if($bi->bill && Route::has('bills.show') && auth()->user()->hasPermission('billing.view'))
                                                <a href="{{ route('bills.show', $bi->bill_id) }}" class="badge bg-info text-dark text-decoration-none ms-1" title="View Bill #{{ $bi->bill->bill_number }}">#{{ $bi->bill->bill_number }}</a>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($biHref)
                                            <a href="{{ $biHref }}" class="btn btn-sm btn-outline-primary" title="View Associated Blood Request">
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
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabsContent = document.getElementById('patientTabsContent');
    if (!tabsContent) return;

    tabsContent.addEventListener('dblclick', function (e) {
        if (e.target.closest('a, button, input, select, textarea, label, .btn')) {
            return;
        }
        const row = e.target.closest('tr.patient-record-row[data-href]');
        if (row) {
            const href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        }
    });
});
</script>
@endpush
@endsection
