@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-hospital-user text-danger me-2"></i> Inpatient (IPD) Admissions</h2>
        @if(auth()->user()->canShowAction('admissions.create'))
        <a href="{{ route('admissions.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> New Admission
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stat Summary Card Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-user-check fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Active Admissions</p>
                        <h5 class="fw-bold mb-0">{{ $stats['admitted'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-triangle-exclamation fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Critical Patients</p>
                        <h5 class="fw-bold mb-0 text-danger">{{ $stats['critical'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-circle-check fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Discharged Today</p>
                        <h5 class="fw-bold mb-0 text-success">{{ $stats['discharged_today'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-bed fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Occupied Beds</p>
                        <h5 class="fw-bold mb-0 text-info">{{ $stats['occupied_beds'] }} / {{ $stats['total_beds'] }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body">
            <form action="{{ route('admissions.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status Filter</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="admitted" {{ request('status') === 'admitted' ? 'selected' : '' }}>Admitted</option>
                        <option value="under_treatment" {{ request('status') === 'under_treatment' ? 'selected' : '' }}>Under Treatment</option>
                        <option value="critical" {{ request('status') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="stable" {{ request('status') === 'stable' ? 'selected' : '' }}>Stable</option>
                        <option value="discharged" {{ request('status') === 'discharged' ? 'selected' : '' }}>Discharged</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Ward Filter</label>
                    <select name="ward_id" class="form-select">
                        <option value="">All Wards</option>
                        @foreach($wards as $ward)
                            <option value="{{ $ward->id }}" {{ request('ward_id') == $ward->id ? 'selected' : '' }}>{{ $ward->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search Query</label>
                    <input type="text" name="search" class="form-control" placeholder="Patient name, Admission number..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('admissions.index') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable" data-order='[[4,"desc"]]'>
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Admission No.</th>
                            <th>Patient Name</th>
                            <th>Ward / Bed</th>
                            <th>Doctor in Charge</th>
                            <th>Admission Date</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('admissions.view', 'admissions.edit', 'admissions.discharge', 'admissions.delete'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $admission)
                        <tr>
                            <td class="ps-4 fw-semibold text-primary">
                                <a href="{{ route('admissions.show', $admission) }}" class="text-decoration-none fw-bold">
                                    {{ $admission->admission_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">
                                    {{ $admission->patient->full_name }}
                                </div>
                                <small class="text-muted">PID: {{ $admission->patient_id }} &bull; {{ $admission->patient->gender ?? '' }}, {{ $admission->patient->dob ? \Carbon\Carbon::parse($admission->patient->dob)->age . ' yrs' : '' }}</small>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $admission->ward->name }}</span>
                                <span class="text-muted d-block small">Bed: {{ $admission->bed->bed_number ?? 'N/A' }}</span>
                            </td>
                            <td>
                                <div class="text-dark small">{{ $admission->staff->user->name ?? $admission->staff->first_name . ' ' . $admission->staff->last_name }}</div>
                                <small class="text-muted">{{ $admission->department->name ?? 'No Department' }}</small>
                            </td>
                            <td class="small text-muted">
                                @if($admission->admitted_at)
                                    {{ $admission->admitted_at->format('M d, Y h:i A') }}
                                @else
                                    {{ \Carbon\Carbon::parse($admission->admission_date)->format('M d, Y') }}
                                @endif
                            </td>
                            <td>
                                {!! $admission->status_badge !!}
                            </td>
                            @if(auth()->user()->canShowAnyAction('admissions.view', 'admissions.edit', 'admissions.discharge', 'admissions.delete'))
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-1">
                                    @if(auth()->user()->canShowAction('admissions.view'))
                                    <a href="{{ route('admissions.show', $admission) }}" class="btn btn-sm btn-light border text-primary" title="View details"><i class="fa-solid fa-eye"></i></a>
                                    @endif
                                    
                                    @if($admission->status !== 'discharged')
                                         @if(auth()->user()->canShowAction('admissions.edit'))
                                         <a href="{{ route('admissions.edit', $admission) }}" class="btn btn-sm btn-light border text-success" title="Edit admission"><i class="fa-solid fa-pen"></i></a>
                                         @endif
                                         @if(auth()->user()->canShowAction('admissions.discharge'))
                                         <a href="{{ route('admissions.discharge', $admission) }}" class="btn btn-sm btn-light border text-warning" title="Discharge patient"><i class="fa-solid fa-door-open"></i></a>
                                         @endif
                                     @endif

                                     @if(auth()->user()->canShowAction('admissions.delete'))
                                     <form action="{{ route('admissions.destroy', $admission) }}" method="POST" class="d-inline delete-form">
                                         @csrf
                                         @method('DELETE')
                                         <button type="submit" class="btn btn-sm btn-light border text-danger" title="Cancel/Delete Admission"><i class="fa-solid fa-trash"></i></button>
                                     </form>
                                     @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-hospital-user fs-1 text-light mb-3 d-block"></i>
                                No admissions found.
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
