@extends('layouts.app')

@section('title', 'My Performance & Financials' . ($doctor ? ' — Dr. ' . $doctor->first_name . ' ' . $doctor->last_name : ''))

@push('styles')
<style>
.stat-card { border: none; border-radius: 12px; overflow: hidden; transition: transform 0.15s ease, box-shadow 0.15s ease; }
.stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.08); }
.stat-card .stat-icon { width:46px; height:46px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
.stat-card .stat-val  { font-size:1.5rem; font-weight:700; line-height:1.1; }
.stat-card .stat-lbl  { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; margin-top:2px; }
.section-title { font-size:.72rem; text-transform:uppercase; letter-spacing:.08em; color:#6c757d; font-weight:700; }
.activity-table th { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; }

.icon-red    { background:rgba(220,53,69,.12);  color:#dc3545; }
.icon-blue   { background:rgba(13,110,253,.12); color:#0d6efd; }
.icon-green  { background:rgba(25,135,84,.12);  color:#198754; }
.icon-orange { background:rgba(253,126,20,.12); color:#fd7e14; }
.icon-purple { background:rgba(111,66,193,.12); color:#6f42c1; }
.icon-teal   { background:rgba(32,201,151,.12); color:#20c997; }

@media print {
    .no-print, .btn, .nav, .sidebar, header, nav, .filter-container { display: none !important; }
    .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; }
    body { background: #fff !important; color: #000 !important; }
    @page { size: auto; margin: 10mm; }
    table thead { display: table-header-group !important; }
    table tr { page-break-inside: avoid !important; break-inside: avoid !important; }
}
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    @if(!$hasDoctorProfile)
    <div class="alert alert-warning border-0 shadow-sm rounded-3 p-4 text-center my-4">
        <i class="fa-solid fa-user-doctor-slash fa-3x text-warning mb-3"></i>
        <h4 class="fw-bold">No Doctor Profile Linked</h4>
        <p class="text-muted mb-0">Your account has the Doctor role, but no linked Doctor Staff profile was found. Please contact your system administrator to link your doctor profile.</p>
    </div>
    @else

    {{-- Header & Breadcrumb --}}
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-danger">Home</a></li>
                    <li class="breadcrumb-item active">My Performance &amp; Financials</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-doctor text-danger me-2"></i>
                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
            </h2>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                <span class="badge bg-secondary-subtle text-secondary small">
                    <i class="fa-solid fa-id-badge me-1"></i>{{ $doctor->designation }}
                </span>
                <span class="badge bg-primary-subtle text-primary small">
                    <i class="fa-solid fa-building me-1"></i>{{ $doctor->department?->name ?? 'General Department' }}
                </span>
                <span class="badge bg-danger-subtle text-danger small">
                    <i class="fa-regular fa-calendar me-1"></i>
                    {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
                </span>
            </div>
        </div>

        <div class="d-flex gap-2 align-items-center flex-wrap no-print">
            {{-- Admin Doctor Selector --}}
            @if($isAdmin && $allDoctors->isNotEmpty())
            <form method="GET" action="{{ route('doctor.my_report') }}" class="d-flex align-items-center gap-1">
                <input type="hidden" name="period" value="{{ $period }}">
                @if($period === 'custom')
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                @endif
                <label for="doctorSelect" class="small text-muted fw-semibold me-1">Doctor:</label>
                <select id="doctorSelect" name="doctor_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 180px;">
                    @foreach($allDoctors as $doc)
                    <option value="{{ $doc->id }}" {{ $doctor->id === $doc->id ? 'selected' : '' }}>
                        Dr. {{ $doc->first_name }} {{ $doc->last_name }} ({{ $doc->department?->name ?? 'General' }})
                    </option>
                    @endforeach
                </select>
            </form>
            @endif

            @if(auth()->user()->canShowAction('doctor_my_report.export'))
            <a href="{{ route('doctor.my_report.export', request()->all()) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-file-export me-1"></i> Export
            </a>
            @endif
            @if(auth()->user()->canShowAction('doctor_my_report.print'))
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            @endif
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 filter-container">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('doctor.my_report') }}" class="row g-2 align-items-center">
                @if($isAdmin)
                <input type="hidden" name="doctor_id" value="{{ $doctor->id }}">
                @endif
                
                <div class="col-12 col-md-auto d-flex gap-1 flex-wrap">
                    @foreach(['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'year' => 'This Year'] as $pKey => $pLabel)
                    <a href="{{ route('doctor.my_report', array_merge(request()->except(['date_from', 'date_to']), ['period' => $pKey])) }}" 
                       class="btn btn-sm {{ $period === $pKey ? 'btn-danger' : 'btn-outline-secondary' }}">
                        {{ $pLabel }}
                    </a>
                    @endforeach
                    <a href="javascript:void(0)" onclick="document.getElementById('customRangeCollapse').classList.toggle('d-none')"
                       class="btn btn-sm {{ $period === 'custom' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        <i class="fa-regular fa-calendar me-1"></i> Custom Range
                    </a>
                </div>

                <div id="customRangeCollapse" class="col-12 col-md-auto {{ $period === 'custom' ? '' : 'd-none' }} mt-2 mt-md-0">
                    <input type="hidden" name="period" value="custom">
                    <div class="d-flex gap-2 align-items-center">
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="width:140px;">
                        <span class="text-muted small">to</span>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="width:140px;">
                        <button type="submit" class="btn btn-sm btn-danger">Apply</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Top KPI Cards --}}
    <div class="row g-3 mb-4">
        {{-- Unique Patients --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-blue">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div>
                            <div class="stat-val">{{ number_format($uniquePatientsCount) }}</div>
                            <div class="stat-lbl text-muted">Unique Patients</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Completed Consultations --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-green">
                            <i class="fa-solid fa-stethoscope"></i>
                        </div>
                        <div>
                            <div class="stat-val">{{ number_format($completedConsultationsCount) }}</div>
                            <div class="stat-lbl text-muted">Completed Consults</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Consultation Billed --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-red">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <div>
                            <div class="stat-val">${{ number_format($consultationBilled, 2) }}</div>
                            <div class="stat-lbl text-muted">Consultation Billed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Consultation Collected --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-teal">
                            <i class="fa-solid fa-hand-holding-dollar"></i>
                        </div>
                        <div>
                            <div class="stat-val">${{ number_format($consultationPaid, 2) }}</div>
                            <div class="stat-lbl text-muted">Consult Collected</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Consultation Outstanding --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-orange">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <div>
                            <div class="stat-val">${{ number_format($consultationOutstanding, 2) }}</div>
                            <div class="stat-lbl text-muted">Consult Outstanding</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Diagnostic Value Generated --}}
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon icon-purple">
                            <i class="fa-solid fa-microscope"></i>
                        </div>
                        <div>
                            <div class="stat-val">${{ number_format($diagnosticReferralValue, 2) }}</div>
                            <div class="stat-lbl text-muted">Diagnostic Value (Hospital)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Activity & Financial Breakdown Tabs --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs" id="reportTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="consults-tab" data-bs-toggle="tab" data-bs-target="#consults" type="button" role="tab">
                        <i class="fa-solid fa-stethoscope me-1 text-danger"></i> Consultations &amp; Visits ({{ $appointments->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="admissions-tab" data-bs-toggle="tab" data-bs-target="#admissions" type="button" role="tab">
                        <i class="fa-solid fa-bed me-1 text-primary"></i> IPD Admissions ({{ $admissions->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="diagnostics-tab" data-bs-toggle="tab" data-bs-target="#diagnostics" type="button" role="tab">
                        <i class="fa-solid fa-flask-vial me-1 text-success"></i> Diagnostic Referrals ({{ $labReports->count() + $radiologyRequests->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="prescriptions-tab" data-bs-toggle="tab" data-bs-target="#prescriptions" type="button" role="tab">
                        <i class="fa-solid fa-pills me-1 text-warning"></i> Prescriptions ({{ $prescriptions->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="surgeries-tab" data-bs-toggle="tab" data-bs-target="#surgeries" type="button" role="tab">
                        <i class="fa-solid fa-scalpel me-1 text-info"></i> Surgeries &amp; Procedures ({{ $operations->count() }})
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="reportTabsContent">

                {{-- Tab 1: Consultations --}}
                <div class="tab-pane fade show active" id="consults" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle activity-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Token / ID</th>
                                    <th>Patient</th>
                                    <th>Status</th>
                                    <th class="text-end">Card / Fee</th>
                                    <th class="text-end">Paid Amount</th>
                                    <th class="text-end">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($appointments as $apt)
                                @php
                                    $bTotal = $apt->bill_total !== null ? (float)$apt->bill_total : (float)$apt->card_fee;
                                    $bPaid  = $apt->paid_amount !== null ? (float)$apt->paid_amount : 0.0;
                                    $bBal   = max(0.0, $bTotal - $bPaid);
                                @endphp
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            #{{ $apt->token_card_no ?? $apt->appointment_id }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $apt->patient_name }}</div>
                                        <small class="text-muted">PID-{{ $apt->patient_id }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $apt->apt_status === 'completed' ? 'bg-success' : ($apt->apt_status === 'cancelled' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                            {{ ucfirst($apt->apt_status) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-semibold">${{ number_format($bTotal, 2) }}</td>
                                    <td class="text-end text-success fw-semibold">${{ number_format($bPaid, 2) }}</td>
                                    <td class="text-end {{ $bBal > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">${{ number_format($bBal, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No appointments found in the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 2: IPD Admissions --}}
                <div class="tab-pane fade" id="admissions" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle activity-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Admission Date</th>
                                    <th>Patient</th>
                                    <th>Ward &amp; Bed</th>
                                    <th>Status</th>
                                    <th>Discharge Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($admissions as $adm)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($adm->admission_date)->format('d M Y') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $adm->patient_name }}</div>
                                        <small class="text-muted">PID-{{ $adm->patient_id }}</small>
                                    </td>
                                    <td>
                                        {{ $adm->ward_name ?? 'Ward' }} — Bed #{{ $adm->bed_number ?? '—' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $adm->adm_status === 'discharged' ? 'bg-secondary' : 'bg-primary' }}">
                                            {{ ucfirst(str_replace('_', ' ', $adm->adm_status)) }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $adm->actual_discharge_date ? \Carbon\Carbon::parse($adm->actual_discharge_date)->format('d M Y') : '—' }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No inpatient admissions found in the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 3: Diagnostic Referrals (Lab & Radiology) --}}
                <div class="tab-pane fade" id="diagnostics" role="tabpanel">
                    <div class="alert alert-light border small text-muted mb-3">
                        <i class="fa-solid fa-info-circle me-1 text-primary"></i>
                        Diagnostic referral figures reflect laboratory and radiology service volumes generated for hospital diagnostic departments.
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle activity-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Investigation / Test</th>
                                    <th>Category</th>
                                    <th>Patient</th>
                                    <th>Status</th>
                                    <th class="text-end">Tariff / Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $combinedDiagnostics = collect();
                                    foreach($labReports as $lr) {
                                        $combinedDiagnostics->push([
                                            'date'      => $lr->test_date,
                                            'name'      => $lr->test_name,
                                            'category'  => 'Lab',
                                            'patient'   => $lr->patient_name,
                                            'pid'       => 'PID-'.$lr->patient_id,
                                            'status'    => $lr->status,
                                            'cost'      => (float)$lr->test_cost,
                                        ]);
                                    }
                                    foreach($radiologyRequests as $rr) {
                                        $combinedDiagnostics->push([
                                            'date'      => $rr->request_date,
                                            'name'      => $rr->service_name,
                                            'category'  => 'Radiology',
                                            'patient'   => $rr->patient_name,
                                            'pid'       => 'PID-'.$rr->patient_id,
                                            'status'    => $rr->status,
                                            'cost'      => (float)$rr->cost,
                                        ]);
                                    }
                                    $combinedSorted = $combinedDiagnostics->sortByDesc('date');
                                @endphp

                                @forelse($combinedSorted as $diag)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($diag['date'])->format('d M Y') }}</td>
                                    <td class="fw-semibold">{{ $diag['name'] }}</td>
                                    <td>
                                        <span class="badge {{ $diag['category'] === 'Lab' ? 'bg-success-subtle text-success' : 'bg-purple-subtle text-purple' }}">
                                            {{ $diag['category'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <div>{{ $diag['patient'] }}</div>
                                        <small class="text-muted">{{ $diag['pid'] }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $diag['status'] === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">
                                            {{ ucfirst($diag['status']) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-semibold">${{ number_format($diag['cost'], 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No diagnostic referrals found in the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 4: Prescriptions --}}
                <div class="tab-pane fade" id="prescriptions" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle activity-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Prescribed Date</th>
                                    <th>Prescription #</th>
                                    <th>Patient</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prescriptions as $rx)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($rx->prescribed_date)->format('d M Y') }}</td>
                                    <td class="fw-semibold">{{ $rx->prescription_number ?? 'RX-'.$rx->id }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $rx->patient_name }}</div>
                                        <small class="text-muted">PID-{{ $rx->patient_id }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ $rx->status === 'dispensed' ? 'bg-success' : 'bg-primary' }}">
                                            {{ ucfirst($rx->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No prescriptions recorded in the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 5: Surgeries & Procedures --}}
                <div class="tab-pane fade" id="surgeries" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle activity-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Operation Date</th>
                                    <th>Patient</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($operations as $op)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($op->operation_date)->format('d M Y H:i') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $op->patient_name }}</div>
                                        <small class="text-muted">PID-{{ $op->patient_id }}</small>
                                    </td>
                                    <td><span class="badge bg-info-subtle text-info">Surgeon</span></td>
                                    <td>
                                        <span class="badge {{ $op->status === 'completed' ? 'bg-success' : 'bg-warning text-dark' }}">
                                            {{ ucfirst($op->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No surgical procedures recorded in the selected period.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @endif
</div>
@endsection