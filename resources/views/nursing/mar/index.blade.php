@extends('layouts.app')

@section('title', 'Medication Administration Record (MAR)')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-clipboard-list text-danger me-2"></i> Medication Administration Record (MAR)
            </h2>
            <p class="text-muted mb-0 small">Bedside nursing medication tracking & dosage administration log</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form action="{{ route('nursing_mar.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <input type="date" name="date" class="form-control form-control-sm" value="{{ $date }}" onchange="this.form.submit()" style="width: 150px;">
                @if($wardId)
                    <input type="hidden" name="ward_id" value="{{ $wardId }}">
                @endif
            </form>
            <a href="{{ route('nursing.dashboard') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-user-nurse me-1"></i> Nursing Station
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Slots</div>
                            <h4 class="fw-bold mb-0 text-dark">{{ $totalSlotsToday }}</h4>
                        </div>
                        <div class="p-2 bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="fa-solid fa-clock-rotate-left fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Given</div>
                            <h4 class="fw-bold mb-0 text-success">{{ $totalGiven }}</h4>
                        </div>
                        <div class="p-2 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-circle-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Pending</div>
                            <h4 class="fw-bold mb-0 text-info">{{ $totalPending }}</h4>
                        </div>
                        <div class="p-2 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-hourglass-half fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Not Given</div>
                            <h4 class="fw-bold mb-0 text-danger">{{ $totalNotGiven }}</h4>
                        </div>
                        <div class="p-2 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-circle-xmark fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Refused</div>
                            <h4 class="fw-bold mb-0 text-warning">{{ $totalRefused }}</h4>
                        </div>
                        <div class="p-2 bg-warning bg-opacity-10 text-warning rounded-3">
                            <i class="fa-solid fa-hand fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Held</div>
                            <h4 class="fw-bold mb-0 text-secondary">{{ $totalHeld }}</h4>
                        </div>
                        <div class="p-2 bg-secondary bg-opacity-10 text-secondary rounded-3">
                            <i class="fa-solid fa-pause fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Ward Filter Bar -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="small fw-semibold text-muted me-1"><i class="fa-solid fa-filter me-1"></i> Wards:</span>
                    <a href="{{ route('nursing_mar.index', ['date' => $date]) }}" class="btn btn-sm {{ empty($wardId) ? 'btn-danger text-white fw-bold' : 'btn-outline-secondary' }}">
                        All ({{ $admissions->count() }})
                    </a>
                    @foreach($wards as $w)
                        @php
                            $wCount = $admissions->where('ward_id', $w->id)->count();
                        @endphp
                        @if($wCount > 0 || empty($wardId))
                        <a href="{{ route('nursing_mar.index', ['date' => $date, 'ward_id' => $w->id]) }}" class="btn btn-sm {{ $wardId == $w->id ? 'btn-danger text-white fw-bold' : 'btn-outline-secondary' }}">
                            {{ $w->name }} ({{ $wCount }})
                        </a>
                        @endif
                    @endforeach
                </div>
                <div class="text-muted small">
                    Showing for: <span class="fw-bold text-dark">{{ \Carbon\Carbon::parse($date)->format('M d, Y') }}</span>
                    @if($date == today()->toDateString())
                        <span class="badge bg-success bg-opacity-10 text-success ms-1">Today</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Main Inpatient Census with Medication Grid -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-bed-pulse text-danger me-2"></i> Admitted Inpatients Medication Sheet
            </h5>
            <span class="badge bg-secondary bg-opacity-10 text-secondary">
                {{ $admissions->count() }} Active Inpatients
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Patient / ID</th>
                            <th>Ward & Bed</th>
                            <th>Admitting Doctor</th>
                            <th>Active Med Orders</th>
                            <th>Today's Scheduled Slots</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $adm)
                            @php
                                $patient = $adm->patient;
                                $patientSchedules = $schedules->get($patient->id, collect());
                                $todayAdminCount = 0;
                                $todaySlotsCount = 0;
                                foreach($patientSchedules as $sch) {
                                    $times = is_array($sch->scheduled_times) ? $sch->scheduled_times : (json_decode($sch->scheduled_times, true) ?: []);
                                    $todaySlotsCount += count($times);
                                    $todayAdminCount += $sch->administrations->count();
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-2 d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger rounded-circle fw-bold" style="width:36px; height:36px;">
                                            {{ substr($patient->first_name ?? 'P', 0, 1) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('nursing_mar.patient', $patient->id) }}" class="fw-bold text-decoration-none text-dark">
                                                {{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}
                                            </a>
                                            <div class="text-muted small">
                                                PID: #{{ $patient->id }} | {{ $patient->gender ? ucfirst($patient->gender) : 'N/A' }} | {{ $patient->age ? $patient->age . ' yrs' : 'N/A' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">
                                        <i class="fa-solid fa-hospital me-1"></i> {{ $adm->ward->name ?? 'N/A' }}
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary ms-1">
                                        Bed {{ $adm->bed->bed_number ?? 'N/A' }}
                                    </span>
                                    <div class="text-muted small mt-1">Adm: #{{ $adm->admission_number }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $adm->staff->name ?? ($adm->staff->user->name ?? 'N/A') }}</div>
                                    <div class="text-muted small">{{ $adm->staff->specialization ?? 'Attending Physician' }}</div>
                                </td>
                                <td>
                                    @if($patientSchedules->count() > 0)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success">
                                            <i class="fa-solid fa-pills me-1"></i> {{ $patientSchedules->count() }} Meds
                                        </span>
                                        <div class="text-muted small mt-1" style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $patientSchedules->pluck('medicine_name')->join(', ') }}">
                                            {{ $patientSchedules->pluck('medicine_name')->join(', ') }}
                                        </div>
                                    @else
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning">
                                            No active schedule
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($todaySlotsCount > 0)
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="badge {{ $todayAdminCount == $todaySlotsCount ? 'bg-success' : 'bg-primary' }}">
                                                {{ $todayAdminCount }} / {{ $todaySlotsCount }} Given/Logged
                                            </span>
                                        </div>
                                        <div class="progress" style="height: 6px; width: 120px;">
                                            @php
                                                $pct = ($todaySlotsCount > 0) ? round(($todayAdminCount / $todaySlotsCount) * 100) : 0;
                                            @endphp
                                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    @else
                                        <span class="text-muted small">None scheduled today</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('nursing_mar.patient', ['patient' => $patient->id, 'date' => $date]) }}" class="btn btn-sm btn-danger shadow-sm">
                                        <i class="fa-solid fa-clipboard-check me-1"></i> Open MAR
                                    </a>
                                    <a href="{{ route('nursing_mar.history', $patient->id) }}" class="btn btn-sm btn-outline-secondary shadow-sm" title="Administration History">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </a>
                                    <a href="{{ route('nursing_mar.print', ['patient' => $patient->id, 'date' => $date]) }}" target="_blank" class="btn btn-sm btn-outline-dark shadow-sm" title="Print MAR">
                                        <i class="fa-solid fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-hospital-user fa-3x mb-3 text-secondary opacity-50"></i>
                                    <p class="mb-0 fw-semibold">No admitted patients found for the selected ward/criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
