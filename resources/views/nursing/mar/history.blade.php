@extends('layouts.app')

@section('title', 'MAR Administration History — ' . ($patient->name ?? ($patient->first_name . ' ' . $patient->last_name)))

@section('content')
<div class="container-fluid py-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('nursing.dashboard') }}">Nursing Station</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('nursing_mar.index') }}">Medication Sheet (MAR)</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('nursing_mar.patient', $patient->id) }}">{{ $patient->name ?? 'Patient' }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Administration History</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Patient Medication Administration History
            </h2>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('nursing_mar.patient', $patient->id) }}" class="btn btn-danger shadow-sm">
                <i class="fa-solid fa-clipboard-check me-1"></i> Open Active MAR
            </a>
            <a href="{{ route('nursing_mar.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Census
            </a>
        </div>
    </div>

    <!-- Patient Header Summary -->
    <div class="card shadow-sm border-0 rounded-3 mb-4 bg-white">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center fw-bold fs-5" style="width: 42px; height: 42px;">
                        {{ substr($patient->first_name ?? 'P', 0, 1) }}
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">
                            {{ $patient->name ?? ($patient->first_name . ' ' . $patient->last_name) }}
                        </h5>
                        <div class="text-muted small">
                            PID: #{{ $patient->id }} | Gender: {{ ucfirst($patient->gender ?? 'N/A') }} | Age: {{ $patient->age ? $patient->age . ' yrs' : 'N/A' }} | Blood Group: {{ $patient->blood_group ?? 'N/A' }}
                        </div>
                    </div>
                </div>
                <div class="text-muted small">
                    Total Administration Records: <strong class="text-dark">{{ $records->total() }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body py-3 px-4">
            <form action="{{ route('nursing_mar.history', $patient->id) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- All Statuses --</option>
                        <option value="given" {{ $status == 'given' ? 'selected' : '' }}>Given</option>
                        <option value="not_given" {{ $status == 'not_given' ? 'selected' : '' }}>Not Given</option>
                        <option value="refused" {{ $status == 'refused' ? 'selected' : '' }}>Refused</option>
                        <option value="held" {{ $status == 'held' ? 'selected' : '' }}>Held</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('nursing_mar.history', $patient->id) }}" class="btn btn-sm btn-outline-secondary">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Administration Records Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 border-0">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-list-check text-danger me-2"></i> Chronological Administration Log
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Scheduled Time</th>
                            <th>Actual Time</th>
                            <th>Medicine & Order</th>
                            <th>Dose / Route</th>
                            <th>Status</th>
                            <th>Administered By</th>
                            <th>Remarks / Clinical Reason</th>
                            <th class="text-end">Prescription</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records as $rec)
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark">{{ \Carbon\Carbon::parse($rec->scheduled_at)->format('M d, Y') }}</div>
                                    <div class="badge bg-light text-dark border">{{ \Carbon\Carbon::parse($rec->scheduled_at)->format('H:i') }}</div>
                                </td>
                                <td>
                                    @if($rec->administered_at)
                                        <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($rec->administered_at)->format('M d, Y') }}</div>
                                        <div class="text-muted small">{{ \Carbon\Carbon::parse($rec->administered_at)->format('H:i:s') }}</div>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $rec->schedule->medicine_name ?? 'N/A' }}</div>
                                    <div class="text-muted small">Freq: {{ $rec->schedule->frequency ?? 'N/A' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $rec->schedule->dose ?? 'N/A' }}</div>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary mt-1">
                                        {{ $rec->schedule->route ?? 'N/A' }}
                                    </span>
                                </td>
                                <td>
                                    {!! $rec->status_badge !!}
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $rec->administrator->name ?? 'Staff' }}</div>
                                    <div class="text-muted small">{{ ucfirst($rec->administrator->role ?? 'Staff') }}</div>
                                </td>
                                <td>
                                    @if($rec->remarks)
                                        <span class="text-dark small fst-italic">"{{ $rec->remarks }}"</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($rec->schedule && $rec->schedule->prescription)
                                        <a href="{{ route('prescriptions.show', $rec->schedule->prescription_id) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                                            {{ $rec->schedule->prescription->prescription_number ?? 'RX-#' . $rec->schedule->prescription_id }}
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-clipboard-question fa-3x mb-3 text-secondary opacity-50"></i>
                                    <p class="mb-0 fw-semibold">No administration events found for the selected filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <div class="card-footer bg-white py-3 border-0 d-flex justify-content-end">
                    {{ $records->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
