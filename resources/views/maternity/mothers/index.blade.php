@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-person-pregnant text-danger me-2"></i> Mothers &amp; Maternity Records
            </h2>
            <p class="text-muted small mb-0">Manage obstetric history, pregnancy profiles, risk assessments, and care plans</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create'))
        <a href="{{ route('maternity.mothers.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register New Mother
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

    <!-- Search & Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.mothers.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by maternity #, patient name, phone..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active (Under Care)</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="aborted" {{ request('status') === 'aborted' ? 'selected' : '' }}>Aborted</option>
                        <option value="transferred" {{ request('status') === 'transferred' ? 'selected' : '' }}>Transferred</option>
                        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="risk_level" class="form-select form-select-sm">
                        <option value="">All Risk Levels</option>
                        <option value="low" {{ request('risk_level') === 'low' ? 'selected' : '' }}>Low Risk</option>
                        <option value="moderate" {{ request('risk_level') === 'moderate' ? 'selected' : '' }}>Moderate Risk</option>
                        <option value="high" {{ request('risk_level') === 'high' ? 'selected' : '' }}>High Risk</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'risk_level']))
                    <a href="{{ route('maternity.mothers.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Maternity #</th>
                            <th>Mother Name</th>
                            <th>Obstetric History</th>
                            <th>LMP / EDD</th>
                            <th>Gestational Age</th>
                            <th>Risk Level</th>
                            <th>Assigned Staff</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maternities as $mat)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.mothers.show', $mat->id) }}" class="fw-bold text-danger">
                                    {{ $mat->maternity_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $mat->patient->full_name ?? 'N/A' }}</div>
                                <div class="small text-muted">{{ $mat->patient->phone ?? '' }} | Blood: <strong>{{ $mat->blood_group ?? $mat->patient->blood_group ?? 'N/A' }}</strong></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">G{{ $mat->gravida }} P{{ $mat->para }} A{{ $mat->abortions }} L{{ $mat->living_children }}</span>
                            </td>
                            <td>
                                <div class="small">LMP: {{ $mat->lmp ? $mat->lmp->format('d M Y') : '—' }}</div>
                                <div class="small fw-semibold text-danger">EDD: {{ $mat->edd ? $mat->edd->format('d M Y') : '—' }}</div>
                            </td>
                            <td>
                                <span class="fw-semibold">{{ $mat->current_gestational_age ?? ($mat->gestational_age_weeks ? $mat->gestational_age_weeks . ' wks' : '—') }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $mat->risk_badge }}">{{ ucfirst($mat->risk_level) }}</span>
                            </td>
                            <td class="small">
                                <div><i class="fa-solid fa-user-doctor me-1 text-muted"></i>{{ $mat->attendingDoctor->full_name ?? '—' }}</div>
                                <div><i class="fa-solid fa-user-nurse me-1 text-muted"></i>{{ $mat->attendingMidwife->full_name ?? '—' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $mat->status_badge }}">{{ ucfirst($mat->status) }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.mothers.show', $mat->id) }}" class="btn btn-outline-secondary" title="View Profile">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('prescriptions.view'))
                                    <a href="{{ route('prescriptions.index', ['patient_id' => $mat->patient_id]) }}" class="btn btn-outline-secondary" title="View Prescriptions">
                                        <i class="fa-solid fa-prescription-bottle-medical"></i>
                                    </a>
                                    @endif
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.mothers.edit', $mat->id) }}" class="btn btn-outline-secondary" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-person-pregnant fa-2x mb-2 text-secondary d-block"></i>
                                No maternity records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($maternities->hasPages())
            <div class="p-3 border-top">
                {{ $maternities->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection