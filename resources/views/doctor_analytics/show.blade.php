@extends('layouts.app')

@section('title', 'Dr. {{ $doctor->first_name }} {{ $doctor->last_name }} — Performance Detail')

@push('styles')
<style>
.stat-card { border: none; border-radius: 12px; overflow: hidden; }
.stat-card .stat-icon { width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.2rem; }
.stat-card .stat-val  { font-size:1.6rem;font-weight:700;line-height:1.1; }
.stat-card .stat-lbl  { font-size:.72rem;text-transform:uppercase;letter-spacing:.05em; }
.section-title { font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:#6c757d;font-weight:700; }
.activity-table th { font-size:.73rem;text-transform:uppercase;letter-spacing:.04em;color:#6c757d; }
.icon-red    { background:rgba(220,53,69,.12);  color:#dc3545; }
.icon-blue   { background:rgba(13,110,253,.12); color:#0d6efd; }
.icon-green  { background:rgba(25,135,84,.12);  color:#198754; }
.icon-orange { background:rgba(253,126,20,.12); color:#fd7e14; }
.icon-purple { background:rgba(111,66,193,.12); color:#6f42c1; }
.icon-teal   { background:rgba(32,201,151,.12); color:#20c997; }
.activity-link { cursor:pointer; }
.activity-link:hover { text-decoration:underline; color:#dc3545; }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    {{-- Breadcrumb & Header --}}
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('doctor-analytics.index') }}" class="text-danger">Doctor Analytics</a></li>
                    <li class="breadcrumb-item active">{{ $doctor->first_name }} {{ $doctor->last_name }}</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-user-doctor text-danger me-2"></i>
                Dr. {{ $doctor->first_name }} {{ $doctor->last_name }}
            </h2>
            <div class="d-flex gap-3 mt-1">
                <span class="text-muted small"><i class="fa-solid fa-id-badge me-1"></i>{{ $doctor->designation }}</span>
                <span class="text-muted small"><i class="fa-solid fa-building me-1"></i>{{ $doctor->department?->name ?? '—' }}</span>
                <span class="badge bg-danger-subtle text-danger small">
                    <i class="fa-regular fa-calendar me-1"></i>
                    {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
                </span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('doctor-analytics.index') }}?period={{ $period }}&date_from={{ $dateFrom }}&date_to={{ $dateTo }}"
               class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
            @if(auth()->user()->canShowAction('doctor_analytics.print'))
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            @endif
        </div>
    </div>

    {{-- Summary Stat Cards --}}
    <div class="row g-3 mb-4">
        @php $stats = [
            ['icon'=>'fa-users','cls'=>'icon-blue',   'val'=>$patientsSeenIds,       'lbl'=>'Unique Patients Seen',       'fmt'=>'num'],
            ['icon'=>'fa-stethoscope','cls'=>'icon-green','val'=>$consultationCount,  'lbl'=>'Appointments/Consultations', 'fmt'=>'num'],
            ['icon'=>'fa-dollar-sign','cls'=>'icon-red',  'val'=>$consultationRevBilled,'lbl'=>'Consultation Revenue (Billed)','fmt'=>'money'],
            ['icon'=>'fa-flask','cls'=>'icon-orange',  'val'=>$labCount,              'lbl'=>'Lab Tests Referred',         'fmt'=>'num'],
            ['icon'=>'fa-flask-vial','cls'=>'icon-teal',  'val'=>$labRevBilled,       'lbl'=>'Lab Revenue Associated',     'fmt'=>'money'],
            ['icon'=>'fa-radiation','cls'=>'icon-purple', 'val'=>$radCount,           'lbl'=>'Radiology Requests',         'fmt'=>'num'],
            ['icon'=>'fa-x-ray','cls'=>'icon-purple',     'val'=>$radRevBilled,       'lbl'=>'Radiology Revenue Associated','fmt'=>'money'],
            ['icon'=>'fa-pills','cls'=>'icon-orange',     'val'=>$prescriptionCount,  'lbl'=>'Prescriptions Written',      'fmt'=>'num'],
            ['icon'=>'fa-coins','cls'=>'icon-red',         'val'=>$totalBilledRev,    'lbl'=>'Total Associated Revenue',   'fmt'=>'money'],
            ['icon'=>'fa-chart-bar','cls'=>'icon-blue',    'val'=>$avgRevPerPatient,  'lbl'=>'Avg Revenue per Patient',    'fmt'=>'money'],
        ]; @endphp

        @foreach($stats as $s)
        <div class="col-6 col-sm-4 col-xl-2dot4">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-2 py-3">
                    <div class="stat-icon {{ $s['cls'] }}">
                        <i class="fa-solid {{ $s['icon'] }}"></i>
                    </div>
                    <div>
                        <div class="stat-val">
                            @if($s['fmt']==='money') ${{ number_format($s['val'], 2) }}
                            @else {{ number_format($s['val']) }}
                            @endif
                        </div>
                        <div class="stat-lbl text-muted">{{ $s['lbl'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Revenue Breakdown Bar --}}
    @if($totalBilledRev > 0)
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body py-3">
            <div class="section-title mb-2">Revenue Breakdown</div>
            <div class="d-flex gap-4 flex-wrap small">
                <div><span class="badge" style="background:#20c997">Consultation</span> ${{ number_format($consultationRevBilled, 2) }}
                    <span class="text-muted">({{ $totalBilledRev>0 ? round($consultationRevBilled/$totalBilledRev*100,1) : 0 }}%)</span>
                </div>
                <div><span class="badge" style="background:#fd7e14">Lab</span> ${{ number_format($labRevBilled, 2) }}
                    <span class="text-muted">({{ $totalBilledRev>0 ? round($labRevBilled/$totalBilledRev*100,1) : 0 }}%)</span>
                </div>
                <div><span class="badge" style="background:#6f42c1">Radiology</span> ${{ number_format($radRevBilled, 2) }}
                    <span class="text-muted">({{ $totalBilledRev>0 ? round($radRevBilled/$totalBilledRev*100,1) : 0 }}%)</span>
                </div>
                <div class="ms-auto fw-bold"><strong>Total: ${{ number_format($totalBilledRev, 2) }}</strong></div>
            </div>
            <div class="progress mt-2" style="height:10px;border-radius:6px">
                @php
                    $cp = $totalBilledRev > 0 ? round($consultationRevBilled/$totalBilledRev*100,1) : 0;
                    $lp = $totalBilledRev > 0 ? round($labRevBilled/$totalBilledRev*100,1) : 0;
                    $rp = $totalBilledRev > 0 ? round($radRevBilled/$totalBilledRev*100,1) : 0;
                @endphp
                <div class="progress-bar" role="progressbar" style="width:{{ $cp }}%;background:#20c997"></div>
                <div class="progress-bar" role="progressbar" style="width:{{ $lp }}%;background:#fd7e14"></div>
                <div class="progress-bar" role="progressbar" style="width:{{ $rp }}%;background:#6f42c1"></div>
            </div>
        </div>
    </div>
    @endif

    {{-- Appointments Table --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-calendar-check text-danger me-2"></i>
                Appointments & Consultations
                <span class="badge bg-secondary ms-1">{{ $appointments->count() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover activity-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Patient</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Card Fee</th>
                            <th class="text-center">Bill</th>
                            <th class="text-end">Bill Total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-center">Payment Status</th>
                            <th class="text-center">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appointments as $apt)
                        <tr>
                            <td class="ps-3 small">{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('patients.show', $apt->patient_id) }}" class="activity-link text-dark fw-semibold" target="_blank">
                                    {{ $apt->patient_name }}
                                </a>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $apt->apt_status==='completed'?'success':($apt->apt_status==='cancelled'?'danger':'warning') }}-subtle text-{{ $apt->apt_status==='completed'?'success':($apt->apt_status==='cancelled'?'danger':'warning') }} small">
                                    {{ ucfirst($apt->apt_status) }}
                                </span>
                            </td>
                            <td class="text-end">${{ number_format($apt->card_fee, 2) }}</td>
                            <td class="text-center small text-muted">
                                @if($apt->bill_id)
                                    <a href="{{ route('bills.show', $apt->bill_id) }}" class="activity-link" target="_blank">{{ $apt->bill_number }}</a>
                                @else — @endif
                            </td>
                            <td class="text-end">${{ number_format($apt->bill_total ?? 0, 2) }}</td>
                            <td class="text-end">${{ number_format($apt->paid_amount ?? 0, 2) }}</td>
                            <td class="text-center">
                                @if($apt->payment_status)
                                <span class="badge bg-{{ $apt->payment_status==='paid'?'success':($apt->payment_status==='pending'?'warning':'info') }}-subtle text-{{ $apt->payment_status==='paid'?'success':($apt->payment_status==='pending'?'warning':'info') }} small">
                                    {{ ucfirst($apt->payment_status) }}
                                </span>
                                @else <span class="text-muted">—</span> @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('appointments.show', $apt->appointment_id) }}" target="_blank"
                                   class="btn btn-xs btn-outline-secondary py-0 px-1 small">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center py-3 text-muted small">No appointments in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Lab Reports Table --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-flask text-danger me-2"></i>
                Lab Tests Referred
                <span class="badge bg-secondary ms-1">{{ $labReports->count() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover activity-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Patient</th>
                            <th>Test Name</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Test Cost</th>
                            <th class="text-center">Bill</th>
                            <th class="text-center">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($labReports as $lab)
                        <tr>
                            <td class="ps-3 small">{{ \Carbon\Carbon::parse($lab->test_date)->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('patients.show', $lab->patient_id) }}" class="activity-link text-dark fw-semibold" target="_blank">
                                    {{ $lab->patient_name }}
                                </a>
                            </td>
                            <td>{{ $lab->test_name }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary small">{{ ucfirst($lab->status) }}</span>
                            </td>
                            <td class="text-end">${{ number_format($lab->test_cost, 2) }}</td>
                            <td class="text-center small text-muted">
                                @if($lab->bill_id)
                                    <a href="{{ route('bills.show', $lab->bill_id) }}" class="activity-link" target="_blank">{{ $lab->bill_number }}</a>
                                @else — @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('lab_reports.show', $lab->lab_id) }}" target="_blank"
                                   class="btn btn-xs btn-outline-secondary py-0 px-1 small">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center py-3 text-muted small">No lab referrals in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Radiology Requests Table --}}
    @if($radiologyRequests->count() > 0)
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-radiation text-danger me-2"></i>
                Radiology Requests
                <span class="badge bg-secondary ms-1">{{ $radiologyRequests->count() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover activity-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Patient</th>
                            <th>Service</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Cost</th>
                            <th class="text-center">Bill</th>
                            <th class="text-center">Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($radiologyRequests as $rad)
                        <tr>
                            <td class="ps-3 small">{{ \Carbon\Carbon::parse($rad->request_date)->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('patients.show', $rad->patient_id) }}" class="activity-link text-dark fw-semibold" target="_blank">
                                    {{ $rad->patient_name }}
                                </a>
                            </td>
                            <td>{{ $rad->service_name }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary small">{{ ucfirst($rad->status) }}</span>
                            </td>
                            <td class="text-end">${{ number_format($rad->cost, 2) }}</td>
                            <td class="text-center small text-muted">
                                @if($rad->bill_id)
                                    <a href="{{ route('bills.show', $rad->bill_id) }}" class="activity-link" target="_blank">{{ $rad->bill_number }}</a>
                                @else — @endif
                            </td>
                            <td class="text-center">
                                @php
                                    $radPs = $rad->payment_status ?? 'na';
                                @endphp
                                @if($radPs === 'paid')
                                    <span class="badge bg-success-subtle text-success small">Paid</span>
                                @elseif($radPs === 'partial')
                                    <span class="badge bg-warning-subtle text-warning small">Partial</span>
                                @elseif($radPs === 'unpaid')
                                    <span class="badge bg-danger-subtle text-danger small">Unpaid</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary small">N/A</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Prescriptions Table --}}
    @if($prescriptions->count() > 0)
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 pt-3">
            <h6 class="fw-bold mb-0">
                <i class="fa-solid fa-pills text-danger me-2"></i>
                Prescriptions Written
                <span class="badge bg-secondary ms-1">{{ $prescriptions->count() }}</span>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover activity-table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Patient</th>
                            <th>Prescription #</th>
                            <th class="text-center">Medicines</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($prescriptions as $rx)
                        @php
                            $meds = is_string($rx->medicines) ? json_decode($rx->medicines, true) : $rx->medicines;
                            $medCount = is_array($meds) ? count($meds) : 0;
                        @endphp
                        <tr>
                            <td class="ps-3 small">{{ \Carbon\Carbon::parse($rx->prescribed_date)->format('d M Y') }}</td>
                            <td>
                                <a href="{{ route('patients.show', $rx->patient_id) }}" class="activity-link text-dark fw-semibold" target="_blank">
                                    {{ $rx->patient_name }}
                                </a>
                            </td>
                            <td class="small text-muted">{{ $rx->prescription_number }}</td>
                            <td class="text-center">{{ $medCount }} medicine(s)</td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary small">{{ ucfirst($rx->status) }}</span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('prescriptions.show', $rx->id) }}" target="_blank"
                                   class="btn btn-xs btn-outline-secondary py-0 px-1 small">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Disclaimer --}}
    <div class="alert alert-light border small">
        <i class="fa-solid fa-circle-info text-primary me-2"></i>
        Revenue figures are <strong>billed amounts associated with this doctor's activity</strong>, not personal income.
        This is a read-only report. No records have been created or modified.
    </div>

</div>
@endsection
