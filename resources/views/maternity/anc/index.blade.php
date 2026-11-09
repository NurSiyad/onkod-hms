@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-stethoscope text-danger me-2"></i> Antenatal Care (ANC) Visits
            </h2>
            <p class="text-muted small mb-0">Record antenatal consultations, maternal vitals, fetal monitoring, and treatment</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
        <a href="{{ route('maternity.anc.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Record New ANC Visit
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

    <!-- Search / Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.anc.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by visit #, patient name, maternity #..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" placeholder="From date">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" placeholder="To date">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'date_from', 'date_to']))
                    <a href="{{ route('maternity.anc.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>Visit #</th>
                            <th>Mother / Maternity #</th>
                            <th>Visit Date</th>
                            <th>G.A.</th>
                            <th>Vitals (BP / Wt)</th>
                            <th>Fetal (Ht / FHR)</th>
                            <th>Lab (Prot/Hb)</th>
                            <th>Clinician</th>
                            <th>Next Visit</th>
                            <th>Payment</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visits as $v)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.anc.show', $v->id) }}" class="fw-bold text-info">
                                    {{ $v->visit_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $v->patient->full_name ?? 'N/A' }}</div>
                                <div class="small">
                                    <a href="{{ route('maternity.mothers.show', $v->maternity_id) }}" class="text-muted text-decoration-none">
                                        <i class="fa-solid fa-link me-1"></i>{{ $v->maternity->maternity_number ?? 'Mat #' . $v->maternity_id }}
                                    </a>
                                </div>
                            </td>
                            <td>{{ $v->visit_date ? $v->visit_date->format('d M Y') : '—' }}</td>
                            <td>{{ $v->gestational_age_weeks ? $v->gestational_age_weeks . ' wks' : '—' }}</td>
                            <td>
                                <div>{{ $v->systolic_bp && $v->diastolic_bp ? $v->systolic_bp . '/' . $v->diastolic_bp : '—' }} mmHg</div>
                                <div class="small text-muted">{{ $v->weight ? $v->weight . ' kg' : '' }}</div>
                            </td>
                            <td>
                                <div>{{ $v->fundal_height ? $v->fundal_height . ' cm' : '—' }}</div>
                                <div class="small text-muted">{{ $v->fetal_heart_rate ? $v->fetal_heart_rate . ' bpm' : '' }}</div>
                            </td>
                            <td class="small">
                                <div>Prot: {{ $v->urine_protein ?? '—' }}</div>
                                <div>Hb: {{ $v->hemoglobin ? $v->hemoglobin . ' g/dL' : '—' }}</div>
                            </td>
                            <td class="small">{{ $v->staff->full_name ?? $v->midwife->full_name ?? '—' }}</td>
                            <td class="small fw-semibold text-danger">{{ $v->next_visit_date ? $v->next_visit_date->format('d M Y') : '—' }}</td>
                            <td>
                                <span class="badge {{ $v->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ ucfirst($v->payment_status ?? 'unpaid') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.anc.show', $v->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.anc.edit', $v->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-stethoscope fa-2x mb-2 text-secondary d-block"></i>
                                No ANC visits found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($visits->hasPages())
            <div class="p-3 border-top">
                {{ $visits->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection