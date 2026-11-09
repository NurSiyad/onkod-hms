@extends('layouts.app')

@section('title', 'Nursing Station')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user-nurse text-danger me-2"></i> Nursing Station</h2>
        <a href="{{ route('nursing.shift_report') }}" class="btn btn-outline-secondary shadow-sm">
            <i class="fa-solid fa-clipboard-list me-1"></i> View Shift Report
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Admitted</h6>
                            <h3 class="fw-bold mb-0">{{ $totalAdmitted }}</h3>
                        </div>
                        <div class="p-3 bg-primary bg-opacity-10 text-primary rounded-3">
                            <i class="fa-solid fa-bed-pulse fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Critical Patients</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ $criticalCount }}</h3>
                        </div>
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <i class="fa-solid fa-heart-crack fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Vitals Today</h6>
                            <h3 class="fw-bold mb-0 text-info">{{ $vitalsToday }}</h3>
                        </div>
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <i class="fa-solid fa-heart-pulse fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Nursing Notes Today</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $notesToday }}</h3>
                        </div>
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <i class="fa-solid fa-file-medical fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Active Patients -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-hospital-user me-2"></i> Currently Admitted Patients</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 datatable" data-order='[[4,"desc"]]'>
                            <thead class="table-light">
                                <tr>
                                    <th>Patient</th>
                                    <th>Ward & Bed</th>
                                    <th>Admitting Doctor</th>
                                    <th>Status</th>
                                    <th>Admitted Date</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($admissions as $adm)
                                <tr>
                                    <td>
                                        <a href="{{ route('patients.show', $adm->patient_id) }}" class="text-decoration-none text-dark fw-semibold">
                                            {{ $adm->patient->first_name }} {{ $adm->patient->last_name }}
                                        </a>
                                        <span class="d-block text-muted small">No: {{ $adm->patient->patient_number }}</span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $adm->ward ? $adm->ward->name : 'N/A' }}</span>
                                        <span class="d-block text-muted small">Bed: {{ $adm->bed ? $adm->bed->bed_number : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @if($adm->staff)
                                            Dr. {{ $adm->staff->first_name }} {{ $adm->staff->last_name }}
                                        @else
                                            <span class="text-muted small">N/A</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($adm->status == 'critical')
                                            <span class="badge bg-danger">Critical</span>
                                        @elseif($adm->status == 'under_treatment')
                                            <span class="badge bg-info text-dark">Under Treatment</span>
                                        @elseif($adm->status == 'stable')
                                            <span class="badge bg-success">Stable</span>
                                        @else
                                            <span class="badge bg-primary">Admitted</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($adm->admission_date)->format('Y-m-d') }}</td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="{{ route('nursing.vitals', $adm->patient_id) }}" class="btn btn-sm btn-light border text-info" title="Record Vitals">
                                                <i class="fa-solid fa-heart-pulse"></i> Vitals
                                            </a>
                                            <a href="{{ route('nursing.notes', $adm->patient_id) }}" class="btn btn-sm btn-light border text-success" title="Add Note">
                                                <i class="fa-solid fa-notes-medical"></i> Notes
                                            </a>
                                            <a href="{{ route('admissions.show', $adm->id) }}" class="btn btn-sm btn-light border text-primary" title="View Admission">
                                                <i class="fa-solid fa-hospital-user"></i> View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Vitals sidebar -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-heart-pulse me-2"></i> Recent Vital Signs</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($recentVitals as $rv)
                        <li class="list-group-item py-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <a href="{{ route('patients.show', $rv->patient_id) }}" class="text-decoration-none text-dark fw-bold small">
                                    {{ $rv->patient->first_name }} {{ $rv->patient->last_name }}
                                </a>
                                <span class="text-muted small fs-7">{{ \Carbon\Carbon::parse($rv->recorded_at)->diffForHumans() }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2 text-center mt-2 small">
                                <span class="badge bg-light text-dark border"><i class="fa-solid fa-temperature-half text-danger me-1"></i>{{ $rv->temperature ?? '-' }}°C</span>
                                <span class="badge bg-light text-dark border"><i class="fa-solid fa-heart text-danger me-1"></i>{{ $rv->pulse ?? '-' }} bpm</span>
                                <span class="badge bg-light text-dark border"><i class="fa-solid fa-gauge-high text-info me-1"></i>{{ $rv->blood_pressure ?? '-' }}</span>
                                <span class="badge bg-light text-dark border"><i class="fa-solid fa-droplet text-primary me-1"></i>SpO2: {{ $rv->oxygen_saturation ?? '-' }}%</span>
                            </div>
                        </li>
                        @empty
                        <li class="list-group-item py-3 text-muted text-center">No vital signs recorded today.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('.datatable')) {
        $('.datatable').DataTable({
            responsive: true,
            language: {
                searchPlaceholder: "Search patient...",
                search: ""
            }
        });
        $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
    }
});
</script>
@endpush
