@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-baby text-danger me-2"></i> Newborn Birth Records
            </h2>
            <p class="text-muted small mb-0">Record newborn clinical metrics, APGAR scores, health status, and mother linkage</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
        <a href="{{ route('maternity.newborns.create') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Register New Baby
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

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.newborns.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search newborn #, baby name, mother name..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="gender" class="form-select form-select-sm">
                        <option value="">All Genders</option>
                        <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="health_status" class="form-select form-select-sm">
                        <option value="">All Health Statuses</option>
                        <option value="healthy" {{ request('health_status') === 'healthy' ? 'selected' : '' }}>Healthy</option>
                        <option value="in_nicu" {{ request('health_status') === 'in_nicu' ? 'selected' : '' }}>In NICU</option>
                        <option value="under_observation" {{ request('health_status') === 'under_observation' ? 'selected' : '' }}>Under Observation</option>
                        <option value="critical" {{ request('health_status') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="deceased" {{ request('health_status') === 'deceased' ? 'selected' : '' }}>Deceased</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Filter</button>
                    @if(request()->hasAny(['search', 'gender', 'health_status']))
                    <a href="{{ route('maternity.newborns.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                            <th>Newborn #</th>
                            <th>Baby Name</th>
                            <th>Mother Name</th>
                            <th>Gender</th>
                            <th>Birth Date &amp; Time</th>
                            <th>Weight / Length</th>
                            <th>APGAR (1/5/10m)</th>
                            <th>Health Status</th>
                            <th>Patient Profile</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($newborns as $nb)
                        <tr>
                            <td>
                                <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold text-primary">
                                    {{ $nb->newborn_number }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $nb->baby_name ?: 'Baby of ' . ($nb->mother->full_name ?? 'Mother') }}</div>
                                <div class="small text-muted">Delivery: {{ $nb->delivery->delivery_number ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $nb->mother->full_name ?? 'N/A' }}</div>
                                <div class="small text-muted">{{ $nb->mother->phone ?? '' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $nb->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">
                                    {{ ucfirst($nb->gender) }}
                                </span>
                            </td>
                            <td>{{ $nb->birth_date_time ? $nb->birth_date_time->format('d M Y H:i') : '—' }}</td>
                            <td>
                                <div>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '—' }}</div>
                                <div class="small text-muted">{{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : '' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $nb->health_badge }}">
                                    {{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}
                                </span>
                            </td>
                            <td>
                                @if($nb->patient_id)
                                <a href="{{ route('patients.show', $nb->patient_id) }}" class="badge bg-success text-decoration-none">
                                    <i class="fa-solid fa-id-card me-1"></i> P-{{ str_pad($nb->patient_id, 5, '0', STR_PAD_LEFT) }}
                                </a>
                                @else
                                <span class="text-muted small">Not linked</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="btn btn-outline-secondary" title="View"><i class="fa-solid fa-eye"></i></a>
                                    @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
                                    <a href="{{ route('maternity.newborns.edit', $nb->id) }}" class="btn btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-baby fa-2x mb-2 text-secondary d-block"></i>
                                No newborn records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($newborns->hasPages())
            <div class="p-3 border-top">
                {{ $newborns->links() }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection