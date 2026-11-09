@extends('layouts.app')

@section('title', 'Patient MAR — ' . ($patient->name ?? ($patient->first_name . ' ' . $patient->last_name)))

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('nursing.dashboard') }}">Nursing Station</a></li>
                <li class="breadcrumb-item"><a href="{{ route('nursing_mar.index') }}">Medication Sheet (MAR)</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('nursing_mar.history', $patient->id) }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Admin History
            </a>
            <a href="{{ route('nursing_mar.print', ['patient' => $patient->id, 'date' => $date]) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fa-solid fa-print me-1"></i> Print 24h MAR
            </a>
            <a href="{{ route('nursing_mar.index') }}" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Census
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Patient Header Card -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 bg-white">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-lg bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center fw-bold fs-3" style="width: 54px; height: 54px;">
                            {{ substr($patient->first_name ?? 'P', 0, 1) }}
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-1">
                                {{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}
                            </h4>
                            <div class="d-flex flex-wrap gap-2 align-items-center text-muted small">
                                <span><strong>PID:</strong> #{{ $patient->id }}</span>
                                <span>•</span>
                                <span><strong>Gender:</strong> {{ ucfirst($patient->gender ?? 'N/A') }}</span>
                                <span>•</span>
                                <span><strong>Age:</strong> {{ $patient->age ? $patient->age . ' yrs' : 'N/A' }}</span>
                                <span>•</span>
                                <span><strong>Blood Group:</strong> <span class="badge bg-danger bg-opacity-10 text-danger">{{ $patient->blood_group ?? 'N/A' }}</span></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5 mt-3 mt-md-0 text-md-end">
                    @if($admission)
                        <div class="d-inline-block text-start p-2 bg-light rounded-3 border">
                            <div class="small fw-bold text-dark">
                                <i class="fa-solid fa-bed me-1 text-primary"></i> {{ $admission->ward->name ?? 'Ward' }} — Bed {{ $admission->bed->bed_number ?? 'N/A' }}
                            </div>
                            <div class="text-muted small">
                                <span>Adm: #{{ $admission->admission_number }}</span> | 
                                <span>Dr: {{ $admission->staff->name ?? ($admission->staff->user->name ?? 'N/A') }}</span>
                            </div>
                        </div>
                    @else
                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary p-2">
                            <i class="fa-solid fa-user-tag me-1"></i> Outpatient / Day Care
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Date Navigation Toolbar -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body py-2 px-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                @php
                    $prevDate = \Carbon\Carbon::parse($date)->subDay()->toDateString();
                    $nextDate = \Carbon\Carbon::parse($date)->addDay()->toDateString();
                @endphp
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('nursing_mar.patient', ['patient' => $patient->id, 'date' => $prevDate]) }}" class="btn btn-sm btn-outline-secondary" title="Previous Day">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                    <form action="{{ route('nursing_mar.patient', $patient->id) }}" method="GET" class="d-inline-flex align-items-center gap-2">
                        <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}" onchange="this.form.submit()" style="width:150px;">
                    </form>
                    <a href="{{ route('nursing_mar.patient', ['patient' => $patient->id, 'date' => $nextDate]) }}" class="btn btn-sm btn-outline-secondary" title="Next Day">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                    @if($date != today()->toDateString())
                        <a href="{{ route('nursing_mar.patient', ['patient' => $patient->id, 'date' => today()->toDateString()]) }}" class="btn btn-sm btn-outline-primary">
                            Today
                        </a>
                    @else
                        <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">Today's Chart</span>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Dropdown for Available Prescriptions to Schedule -->
                    @if($prescriptions->count() > 0)
                        <div class="dropdown">
                            <button class="btn btn-sm btn-danger dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-plus me-1"></i> Transcribe Prescription to MAR
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li><h6 class="dropdown-header">Select Doctor Prescription</h6></li>
                                @foreach($prescriptions as $rx)
                                    <li>
                                        <a class="dropdown-item" href="{{ route('nursing_mar.schedule.create', $rx->id) }}">
                                            <div class="fw-bold">{{ $rx->prescription_number ?? 'RX-#' . $rx->id }} ({{ \Carbon\Carbon::parse($rx->prescribed_date)->format('M d') }})</div>
                                            <div class="text-muted small">Dr. {{ $rx->staff->name ?? ($rx->staff->user->name ?? 'N/A') }}</div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <span class="text-muted small">No prescriptions available for transcription</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Active Medication Administration Grid -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-tablets text-danger me-2"></i> Scheduled Medication Sheet
                </h5>
                <span class="text-muted small">Date: <strong>{{ \Carbon\Carbon::parse($date)->format('l, F d, Y') }}</strong></span>
            </div>
            <div class="d-flex align-items-center gap-3 small">
                <span><i class="fa-solid fa-circle text-success me-1"></i> Given</span>
                <span><i class="fa-solid fa-circle text-danger me-1"></i> Not Given</span>
                <span><i class="fa-solid fa-circle text-warning me-1"></i> Refused</span>
                <span><i class="fa-solid fa-circle text-secondary me-1"></i> Held</span>
                <span><i class="fa-regular fa-clock text-info me-1"></i> Scheduled (Pending)</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light text-center">
                        <tr>
                            <th class="text-start" style="width: 250px;">Medication & Prescribed Order</th>
                            <th style="width: 110px;">Dose / Route</th>
                            <th style="width: 120px;">Frequency</th>
                            <th>Administration Slots ({{ \Carbon\Carbon::parse($date)->format('M d') }})</th>
                            <th style="width: 100px;">Status</th>
                            <th style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schedules as $sch)
                            @php
                                $times = is_array($sch->scheduled_times) ? $sch->scheduled_times : (json_decode($sch->scheduled_times, true) ?: []);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark fs-6">{{ $sch->medicine_name }}</div>
                                    @if($sch->instructions)
                                        <div class="text-muted small mt-1"><i class="fa-solid fa-circle-info me-1 text-info"></i> {{ $sch->instructions }}</div>
                                    @endif
                                    <div class="text-muted small mt-1">
                                        <span class="badge bg-light text-dark border">
                                            Rx: {{ $sch->prescription->prescription_number ?? 'RX-#' . $sch->prescription_id }}
                                        </span>
                                        @if($sch->creator)
                                            <span class="ms-1" title="Transcribed by {{ $sch->creator->name }}">
                                                By: {{ $sch->creator->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="fw-semibold text-dark">{{ $sch->dose }}</div>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary mt-1">
                                        {{ $sch->route }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="fw-semibold text-dark small">{{ $sch->frequency }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        {{ \Carbon\Carbon::parse($sch->start_date)->format('M d') }}
                                        {{ $sch->end_date ? ' - ' . \Carbon\Carbon::parse($sch->end_date)->format('M d') : ' (Ongoing)' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        @forelse($times as $t)
                                            @php
                                                $key = $sch->id . '_' . $t;
                                                $admin = $administrations->get($key);
                                                $targetSlotDatetime = $date . ' ' . $t . ':00';
                                            @endphp

                                            @if($admin)
                                                <!-- Logged Dose Slot Pill -->
                                                <button type="button" 
                                                        class="btn btn-sm text-start p-2 rounded-3 border d-flex align-items-center gap-2 shadow-sm
                                                        {{ $admin->status == 'given' ? 'border-success bg-success bg-opacity-10 text-success' : '' }}
                                                        {{ $admin->status == 'not_given' ? 'border-danger bg-danger bg-opacity-10 text-danger' : '' }}
                                                        {{ $admin->status == 'refused' ? 'border-warning bg-warning bg-opacity-10 text-warning text-dark' : '' }}
                                                        {{ $admin->status == 'held' ? 'border-secondary bg-secondary bg-opacity-10 text-secondary' : '' }}"
                                                        onclick="openAdministerModal({{ $sch->id }}, '{{ addslashes($sch->medicine_name) }}', '{{ $sch->dose }}', '{{ $sch->route }}', '{{ $targetSlotDatetime }}', '{{ $t }}', '{{ $admin->status }}', '{{ addslashes($admin->remarks ?? '') }}', '{{ $admin->administrator->name ?? 'Staff' }}')"
                                                        title="Click to view/update administration record">
                                                    @if($admin->status == 'given')
                                                        <i class="fa-solid fa-circle-check fs-5"></i>
                                                    @elseif($admin->status == 'not_given')
                                                        <i class="fa-solid fa-circle-xmark fs-5"></i>
                                                    @elseif($admin->status == 'refused')
                                                        <i class="fa-solid fa-hand fs-5"></i>
                                                    @elseif($admin->status == 'held')
                                                        <i class="fa-solid fa-pause fs-5"></i>
                                                    @endif
                                                    <div>
                                                        <div class="fw-bold" style="font-size: 0.85rem;">{{ $t }} — {{ ucfirst(str_replace('_', ' ', $admin->status)) }}</div>
                                                        <div style="font-size: 0.72rem;">
                                                            By {{ $admin->administrator->name ?? 'Nurse' }}
                                                            @if($admin->administered_at)
                                                                @ {{ \Carbon\Carbon::parse($admin->administered_at)->format('H:i') }}
                                                            @endif
                                                        </div>
                                                        @if($admin->remarks)
                                                            <div class="text-truncate" style="font-size:0.7rem; max-width:140px;"><em>"{{ $admin->remarks }}"</em></div>
                                                        @endif
                                                    </div>
                                                </button>
                                            @else
                                                <!-- Actionable Pending Slot -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-primary text-start p-2 rounded-3 border d-flex align-items-center gap-2 shadow-sm"
                                                        onclick="openAdministerModal({{ $sch->id }}, '{{ addslashes($sch->medicine_name) }}', '{{ $sch->dose }}', '{{ $sch->route }}', '{{ $targetSlotDatetime }}', '{{ $t }}', 'given', '', '{{ auth()->user()->name }}')">
                                                    <i class="fa-regular fa-clock fs-5 text-primary"></i>
                                                    <div>
                                                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">{{ $t }}</div>
                                                        <div class="text-primary fw-semibold" style="font-size: 0.72rem;">Record Dose &raquo;</div>
                                                    </div>
                                                </button>
                                            @endif
                                        @empty
                                            <span class="text-muted small">No scheduled times specified</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-center">
                                    {!! $sch->status_badge !!}
                                </td>
                                <td class="text-center">
                                    @if($sch->status == 'active')
                                        <form action="{{ route('nursing_mar.schedule.discontinue', $sch->id) }}" method="POST" onsubmit="return confirm('Discontinue schedule for {{ addslashes($sch->medicine_name) }}?');" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Discontinue Schedule">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-prescription fa-3x mb-3 text-secondary opacity-50"></i>
                                    <p class="mb-2 fw-semibold">No active medication schedules for this patient.</p>
                                    @if($prescriptions->count() > 0)
                                        <p class="small text-muted mb-3">Transcribe an existing doctor prescription to begin bedside tracking.</p>
                                        <a href="{{ route('nursing_mar.schedule.create', $prescriptions->first()->id) }}" class="btn btn-sm btn-danger shadow-sm">
                                            <i class="fa-solid fa-plus me-1"></i> Transcribe Latest Prescription
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Medication Administration Modal -->
<div class="modal fade" id="administerModal" tabindex="-1" aria-labelledby="administerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('nursing_mar.administer') }}" method="POST" id="administerForm">
                @csrf
                <input type="hidden" name="medication_schedule_id" id="modal_schedule_id">
                <input type="hidden" name="scheduled_at" id="modal_scheduled_at">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="administerModalLabel">
                        <i class="fa-solid fa-syringe me-2"></i> Record Medication Administration
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- Medicine Summary Header -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="fw-bold text-dark mb-1" id="modal_med_name">Medicine Name</h5>
                                <div class="text-muted small">
                                    Dose: <strong id="modal_med_dose"></strong> | Route: <strong id="modal_med_route"></strong>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-primary fs-6" id="modal_med_time">08:00</span>
                                <div class="text-muted small mt-1" id="modal_med_date">{{ \Carbon\Carbon::parse($date)->format('M d, Y') }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Administration Status Selection -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark">Administration Status <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="status" id="status_given" value="given" checked onchange="toggleRemarksRequirement()">
                                <label class="btn btn-outline-success w-100 text-start p-2 d-flex align-items-center gap-2" for="status_given">
                                    <i class="fa-solid fa-circle-check fs-5"></i>
                                    <div>
                                        <div class="fw-bold">Given</div>
                                        <div class="small" style="font-size:0.75rem;">Administered to patient</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="status" id="status_not_given" value="not_given" onchange="toggleRemarksRequirement()">
                                <label class="btn btn-outline-danger w-100 text-start p-2 d-flex align-items-center gap-2" for="status_not_given">
                                    <i class="fa-solid fa-circle-xmark fs-5"></i>
                                    <div>
                                        <div class="fw-bold">Not Given</div>
                                        <div class="small" style="font-size:0.75rem;">Missed / Unavailable</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="status" id="status_refused" value="refused" onchange="toggleRemarksRequirement()">
                                <label class="btn btn-outline-warning w-100 text-start p-2 d-flex align-items-center gap-2" for="status_refused">
                                    <i class="fa-solid fa-hand fs-5"></i>
                                    <div>
                                        <div class="fw-bold text-dark">Refused</div>
                                        <div class="small text-muted" style="font-size:0.75rem;">Patient declined dose</div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="status" id="status_held" value="held" onchange="toggleRemarksRequirement()">
                                <label class="btn btn-outline-secondary w-100 text-start p-2 d-flex align-items-center gap-2" for="status_held">
                                    <i class="fa-solid fa-pause fs-5"></i>
                                    <div>
                                        <div class="fw-bold">Held</div>
                                        <div class="small" style="font-size:0.75rem;">Clinically withheld</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Authenticated Staff Identity (Server Authority) -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted small">Administered / Recorded By (Authenticated User)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-user-nurse text-primary"></i></span>
                            <input type="text" class="form-control bg-light" value="{{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})" readonly>
                        </div>
                        <div class="form-text text-muted" style="font-size:0.72rem;">Server automatically records your user identity for clinical audit compliance.</div>
                    </div>

                    <!-- Clinical Remarks -->
                    <div class="mb-2">
                        <label class="form-label fw-bold text-dark">
                            Clinical Remarks / Reason <span id="remarksRequiredAsterisk" class="text-danger d-none">*</span>
                        </label>
                        <textarea name="remarks" id="modal_remarks" rows="2" class="form-control" placeholder="Optional notes for Given; mandatory reason for Not Given / Refused / Held..."></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold shadow-sm" id="btnSubmitAdmin">
                        <i class="fa-solid fa-check me-1"></i> Save Administration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAdministerModal(scheduleId, medName, dose, route, scheduledAt, timeStr, status, remarks, staffName) {
    document.getElementById('modal_schedule_id').value = scheduleId;
    document.getElementById('modal_scheduled_at').value = scheduledAt;
    document.getElementById('modal_med_name').innerText = medName;
    document.getElementById('modal_med_dose').innerText = dose;
    document.getElementById('modal_med_route').innerText = route;
    document.getElementById('modal_med_time').innerText = timeStr;
    document.getElementById('modal_remarks').value = remarks || '';

    // Set radio button status
    if (status === 'not_given') {
        document.getElementById('status_not_given').checked = true;
    } else if (status === 'refused') {
        document.getElementById('status_refused').checked = true;
    } else if (status === 'held') {
        document.getElementById('status_held').checked = true;
    } else {
        document.getElementById('status_given').checked = true;
    }

    toggleRemarksRequirement();

    var modal = new bootstrap.Modal(document.getElementById('administerModal'));
    modal.show();
}

function toggleRemarksRequirement() {
    var isGiven = document.getElementById('status_given').checked;
    var asterisk = document.getElementById('remarksRequiredAsterisk');
    var remarksField = document.getElementById('modal_remarks');

    if (!isGiven) {
        asterisk.classList.remove('d-none');
        remarksField.setAttribute('required', 'required');
    } else {
        asterisk.classList.add('d-none');
        remarksField.removeAttribute('required');
    }
}
</script>
@endsection
