<?php

$views = [];

// 1. DASHBOARD
$views['resources/views/maternity/dashboard.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-person-breastfeeding text-danger me-2"></i> Maternal &amp; Child Health Dashboard
            </h2>
            <p class="text-muted small mb-0">Maternity, Antenatal Care (ANC), Labour &amp; Delivery, Newborn Care Management</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create'))
            <a href="{{ route('maternity.mothers.create') }}" class="btn btn-danger-custom shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Register Mother
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
            <a href="{{ route('maternity.anc.create') }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-stethoscope me-1"></i> New ANC Visit
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
            <a href="{{ route('maternity.deliveries.create') }}" class="btn btn-outline-primary shadow-sm">
                <i class="fa-solid fa-baby-carriage me-1"></i> Record Delivery
            </a>
            @endif
        </div>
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

    <!-- Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-danger border-4">
                <div class="text-muted small fw-semibold">Active Pregnancies</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($stats['active_pregnancies']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-person-pregnant me-1 text-danger"></i> Under Care</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-warning border-4">
                <div class="text-muted small fw-semibold">High Risk Cases</div>
                <div class="fs-3 fw-bold text-warning mt-1">{{ number_format($stats['high_risk']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-triangle-exclamation me-1 text-warning"></i> Close Monitoring</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-info border-4">
                <div class="text-muted small fw-semibold">ANC Visits (Month)</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ number_format($stats['anc_this_month']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-calendar-check me-1 text-info"></i> Recorded</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-success border-4">
                <div class="text-muted small fw-semibold">Deliveries (Month)</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ number_format($stats['deliveries_this_month']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-baby-carriage me-1 text-success"></i> Recorded</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-primary border-4">
                <div class="text-muted small fw-semibold">Newborns (Month)</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($stats['newborns_this_month']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-baby me-1 text-primary"></i> Registered</div>
            </div>
        </div>
        <div class="col-md-2 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-secondary border-4">
                <div class="text-muted small fw-semibold">Total Mothers</div>
                <div class="fs-3 fw-bold text-dark mt-1">{{ number_format($stats['total_mothers']) }}</div>
                <div class="small text-muted mt-1"><i class="fa-solid fa-hospital-user me-1 text-secondary"></i> All time</div>
            </div>
        </div>
    </div>

    <!-- Active Pregnancies & Quick Overview -->
    <div class="row g-4 mb-4">
        <!-- Active Pregnancies -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-person-pregnant text-danger me-2"></i> Active Pregnancies Under Care</h5>
                    <a href="{{ route('maternity.mothers.index') }}" class="btn btn-sm btn-outline-danger">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Maternity #</th>
                                    <th>Mother Name</th>
                                    <th>G / P</th>
                                    <th>EDD</th>
                                    <th>G.A.</th>
                                    <th>Risk Level</th>
                                    <th>Doctor / Midwife</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($activePregnancies as $preg)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.mothers.show', $preg->id) }}" class="fw-bold text-danger">
                                            {{ $preg->maternity_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $preg->patient->full_name ?? 'N/A' }}</div>
                                        <div class="small text-muted">{{ $preg->patient->phone ?? '' }}</div>
                                    </td>
                                    <td><span class="badge bg-light text-dark">G{{ $preg->gravida }}P{{ $preg->para }}</span></td>
                                    <td>{{ $preg->edd ? $preg->edd->format('d M Y') : 'N/A' }}</td>
                                    <td>{{ $preg->current_gestational_age ?? ($preg->gestational_age_weeks ? $preg->gestational_age_weeks . ' wks' : 'N/A') }}</td>
                                    <td>
                                        <span class="badge {{ $preg->risk_badge }}">{{ ucfirst($preg->risk_level) }}</span>
                                    </td>
                                    <td class="small">
                                        {{ $preg->attendingDoctor->full_name ?? $preg->attendingMidwife->full_name ?? '—' }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.mothers.show', $preg->id) }}" class="btn btn-sm btn-outline-secondary" title="View">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No active pregnancy records found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links & Actions -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-bolt text-warning me-2"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('maternity.mothers.create') }}" class="btn btn-outline-danger text-start">
                            <i class="fa-solid fa-person-pregnant me-2 text-danger"></i> Register New Maternity Case
                        </a>
                        <a href="{{ route('maternity.anc.create') }}" class="btn btn-outline-info text-start">
                            <i class="fa-solid fa-stethoscope me-2 text-info"></i> Record Antenatal Care (ANC) Visit
                        </a>
                        <a href="{{ route('maternity.deliveries.create') }}" class="btn btn-outline-success text-start">
                            <i class="fa-solid fa-baby-carriage me-2 text-success"></i> Record Labour &amp; Delivery
                        </a>
                        <a href="{{ route('maternity.newborns.create') }}" class="btn btn-outline-primary text-start">
                            <i class="fa-solid fa-baby me-2 text-primary"></i> Register Newborn Baby
                        </a>
                        <a href="{{ route('maternity.reports') }}" class="btn btn-outline-secondary text-start">
                            <i class="fa-solid fa-chart-line me-2 text-secondary"></i> View Maternity Reports
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Newborns -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Recent Newborns</h6>
                    <a href="{{ route('maternity.newborns.index') }}" class="small text-danger text-decoration-none">View All</a>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($recentNewborns as $nb)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div>
                                <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold text-primary text-decoration-none small">
                                    {{ $nb->baby_name ?: 'Baby of ' . ($nb->mother->full_name ?? 'Mother') }}
                                </a>
                                <div class="small text-muted">
                                    {{ ucfirst($nb->gender) }} • {{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '' }} • {{ $nb->birth_date_time ? $nb->birth_date_time->format('d M, H:i') : '' }}
                                </div>
                            </div>
                            <span class="badge {{ $nb->health_badge }}">{{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}</span>
                        </li>
                        @empty
                        <li class="list-group-item text-center py-3 text-muted small">No recent newborn records.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent ANC Visits and Deliveries -->
    <div class="row g-4">
        <!-- Recent ANC Visits -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-stethoscope text-info me-2"></i> Recent ANC Visits</h5>
                    <a href="{{ route('maternity.anc.index') }}" class="btn btn-sm btn-outline-info">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Visit #</th>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>BP / Weight</th>
                                    <th>FHR</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentAnc as $anc)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.anc.show', $anc->id) }}" class="fw-bold text-info">
                                            {{ $anc->visit_number }}
                                        </a>
                                    </td>
                                    <td>{{ $anc->patient->full_name ?? 'N/A' }}</td>
                                    <td>{{ $anc->visit_date ? $anc->visit_date->format('d M Y') : 'N/A' }}</td>
                                    <td>{{ $anc->systolic_bp && $anc->diastolic_bp ? $anc->systolic_bp . '/' . $anc->diastolic_bp : '—' }} {{ $anc->weight ? '(' . $anc->weight . 'kg)' : '' }}</td>
                                    <td>{{ $anc->fetal_heart_rate ? $anc->fetal_heart_rate . ' bpm' : '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.anc.show', $anc->id) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No ANC visits recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Deliveries -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby-carriage text-success me-2"></i> Recent Deliveries</h5>
                    <a href="{{ route('maternity.deliveries.index') }}" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Delivery #</th>
                                    <th>Mother</th>
                                    <th>Date</th>
                                    <th>Delivery Type</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentDeliveries as $del)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="fw-bold text-success">
                                            {{ $del->delivery_number }}
                                        </a>
                                    </td>
                                    <td>{{ $del->patient->full_name ?? 'N/A' }}</td>
                                    <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y') : 'N/A' }}</td>
                                    <td><span class="badge bg-light text-dark">{{ $del->delivery_type }}</span></td>
                                    <td><span class="badge bg-success">{{ ucfirst($del->delivery_status) }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No delivery records found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
BLADE;

// 2. MOTHERS INDEX
$views['resources/views/maternity/mothers/index.blade.php'] = <<<'BLADE'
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
BLADE;

// 3. MOTHERS CREATE
$views['resources/views/maternity/mothers/create.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-person-pregnant text-danger me-2"></i> Register New Maternity Case
            </h2>
            <p class="text-muted small mb-0">Create mother profile, baseline obstetric history, risk assessment</p>
        </div>
        <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to List
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('maternity.mothers.store') }}">
        @csrf
        <div class="row g-4">
            <!-- Mother & Admission Details -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-user text-danger me-2"></i> Mother Identification</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select Patient (Mother) <span class="text-danger">*</span></label>
                            <select name="patient_id" class="form-select @error('patient_id') is-invalid @enderror" required>
                                <option value="">-- Select Female Patient --</option>
                                @foreach($patients as $p)
                                <option value="{{ $p->id }}" {{ old('patient_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->full_name }} (DOB: {{ $p->dob ?? 'N/A' }} | Phone: {{ $p->phone ?? 'N/A' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Inpatient Admission (Optional)</label>
                            <select name="admission_id" class="form-select">
                                <option value="">-- None / Outpatient --</option>
                                @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id') == $adm->id ? 'selected' : '' }}>
                                    Admission #{{ $adm->id }} — {{ $adm->patient->full_name ?? 'Patient' }} (Ward/Bed: {{ $adm->bed->bed_number ?? 'N/A' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group') == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Case Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Under Care)</option>
                                    <option value="delivered" {{ old('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="aborted" {{ old('status') === 'aborted' ? 'selected' : '' }}>Aborted</option>
                                    <option value="transferred" {{ old('status') === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                    <option value="closed" {{ old('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor / Obstetrician</label>
                                <select name="attending_doctor_id" class="form-select">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id') == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name }} ({{ $doc->designation }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Primary Midwife / Nurse</label>
                                <select name="attending_midwife_id" class="form-select">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id') == $mw->id ? 'selected' : '' }}>
                                        {{ $mw->full_name }} ({{ $mw->designation }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Obstetric Profile & Risk Assessment -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clipboard-list text-danger me-2"></i> Obstetric History &amp; Risk</h5>
                    </div>
                    <div class="card-body">
                        <!-- Gravida / Para / Abortions / Living -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Gravida <span class="text-danger">*</span></label>
                                <input type="number" name="gravida" min="1" max="25" class="form-control" value="{{ old('gravida', 1) }}" required>
                                <div class="form-text small">Total Pregnancies</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Para <span class="text-danger">*</span></label>
                                <input type="number" name="para" min="0" max="25" class="form-control" value="{{ old('para', 0) }}" required>
                                <div class="form-text small">Births >20 wks</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Abortions</label>
                                <input type="number" name="abortions" min="0" max="20" class="form-control" value="{{ old('abortions', 0) }}">
                                <div class="form-text small">Miscarriage/Termination</div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Living</label>
                                <input type="number" name="living_children" min="0" max="25" class="form-control" value="{{ old('living_children', 0) }}">
                                <div class="form-text small">Living Children</div>
                            </div>
                        </div>

                        <!-- LMP & EDD -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LMP Date</label>
                                <input type="date" name="lmp" id="lmp_input" class="form-control" value="{{ old('lmp') }}">
                                <div class="form-text small">Last Menstrual Period</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">EDD Date</label>
                                <input type="date" name="edd" id="edd_input" class="form-control" value="{{ old('edd') }}">
                                <div class="form-text small">Est. Due Date (Auto +280d)</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Baseline G.A. (wks)</label>
                                <input type="number" step="0.1" min="0" max="45" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks') }}" placeholder="e.g. 12.5">
                            </div>
                        </div>

                        <!-- Risk Assessment -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Classification <span class="text-danger">*</span></label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_low" value="low" {{ old('risk_level', 'low') === 'low' ? 'checked' : '' }}>
                                    <label class="form-check-label text-success fw-semibold" for="risk_low">Low Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_moderate" value="moderate" {{ old('risk_level') === 'moderate' ? 'checked' : '' }}>
                                    <label class="form-check-label text-warning fw-semibold" for="risk_moderate">Moderate Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_high" value="high" {{ old('risk_level') === 'high' ? 'checked' : '' }}>
                                    <label class="form-check-label text-danger fw-semibold" for="risk_high">High Risk</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Factors / Medical Alert</label>
                            <textarea name="risk_factors" rows="2" class="form-control" placeholder="e.g., Previous C-section, Gestational Diabetes, Pre-eclampsia, Rh Negative...">{{ old('risk_factors') }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="notes" rows="2" class="form-control" placeholder="General clinical and maternity notes...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Save Maternity Record
            </button>
        </div>
    </form>
</div>

<script>
document.getElementById('lmp_input')?.addEventListener('change', function() {
    const lmpVal = this.value;
    if (lmpVal && !document.getElementById('edd_input').value) {
        const d = new Date(lmpVal);
        d.setDate(d.getDate() + 280);
        document.getElementById('edd_input').value = d.toISOString().split('T')[0];
    }
});
</script>
@endsection
BLADE;

// 4. MOTHERS SHOW
$views['resources/views/maternity/mothers/show.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-person-pregnant text-danger me-2"></i> {{ $maternity->patient->full_name ?? 'Mother Record' }}
                </h2>
                <span class="badge {{ $maternity->risk_badge }} fs-6">{{ ucfirst($maternity->risk_level) }} Risk</span>
                <span class="badge {{ $maternity->status_badge }} fs-6">{{ ucfirst($maternity->status) }}</span>
            </div>
            <p class="text-muted small mb-0">Maternity Record: <strong>{{ $maternity->maternity_number }}</strong> | Registered: {{ $maternity->created_at->format('d M Y') }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
            <a href="{{ route('maternity.anc.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-outline-info btn-sm">
                <i class="fa-solid fa-stethoscope me-1"></i> New ANC Visit
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
            <a href="{{ route('maternity.deliveries.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-baby-carriage me-1"></i> Record Delivery
            </a>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.edit'))
            <a href="{{ route('maternity.mothers.edit', $maternity->id) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Case
            </a>
            @endif
            <a href="{{ route('maternity.mothers.index') }}" class="btn btn-outline-dark btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Back
            </a>
        </div>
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

    <!-- Profile Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Obstetric Score</div>
                <div class="fs-4 fw-bold text-dark mt-1">G{{ $maternity->gravida }} P{{ $maternity->para }} A{{ $maternity->abortions }} L{{ $maternity->living_children }}</div>
                <div class="small text-muted">Gravida {{ $maternity->gravida }} • Para {{ $maternity->para }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Expected Due Date (EDD)</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $maternity->edd ? $maternity->edd->format('d M Y') : 'N/A' }}</div>
                <div class="small text-muted">LMP: {{ $maternity->lmp ? $maternity->lmp->format('d M Y') : 'N/A' }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Gestational Age</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $maternity->current_gestational_age ?? ($maternity->gestational_age_weeks ? $maternity->gestational_age_weeks . ' wks' : 'N/A') }}</div>
                <div class="small text-muted">Blood Group: <strong>{{ $maternity->blood_group ?? $maternity->patient->blood_group ?? 'N/A' }}</strong></div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100">
                <div class="text-muted small">Care Team</div>
                <div class="fw-bold text-dark mt-1">{{ $maternity->attendingDoctor->full_name ?? 'No Doctor' }}</div>
                <div class="small text-muted">Midwife: {{ $maternity->attendingMidwife->full_name ?? 'Not assigned' }}</div>
            </div>
        </div>
    </div>

    @if($maternity->risk_factors)
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Clinical Risk Factors / Alerts:</h6>
        <div>{{ $maternity->risk_factors }}</div>
    </div>
    @endif

    <!-- Tabs for ANC Visits, Deliveries, Newborns, Case Info -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white p-0">
            <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="maternityTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-semibold" id="anc-tab" data-bs-toggle="tab" data-bs-target="#anc-pane" type="button">
                        <i class="fa-solid fa-stethoscope text-info me-1"></i> ANC Visits ({{ $maternity->ancVisits->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="deliveries-tab" data-bs-toggle="tab" data-bs-target="#deliveries-pane" type="button">
                        <i class="fa-solid fa-baby-carriage text-success me-1"></i> Deliveries ({{ $maternity->deliveries->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="newborns-tab" data-bs-toggle="tab" data-bs-target="#newborns-pane" type="button">
                        <i class="fa-solid fa-baby text-primary me-1"></i> Newborns ({{ $maternity->newborns->count() }})
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-semibold" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-pane" type="button">
                        <i class="fa-solid fa-circle-info text-secondary me-1"></i> Patient &amp; Case Details
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="maternityTabContent">
                <!-- 1. ANC Visits Tab -->
                <div class="tab-pane fade show active" id="anc-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Antenatal Care Visit Log</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.anc'))
                        <a href="{{ route('maternity.anc.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-sm btn-info text-white">
                            <i class="fa-solid fa-plus me-1"></i> Add ANC Visit
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Visit #</th>
                                    <th>Date</th>
                                    <th>G.A.</th>
                                    <th>Weight / BP</th>
                                    <th>Fundal Ht / FHR</th>
                                    <th>Urine Prot/Sug</th>
                                    <th>Hb</th>
                                    <th>Clinician</th>
                                    <th>Next Visit</th>
                                    <th>Payment</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->ancVisits as $visit)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.anc.show', $visit->id) }}" class="fw-bold text-info">
                                            {{ $visit->visit_number }}
                                        </a>
                                    </td>
                                    <td>{{ $visit->visit_date ? $visit->visit_date->format('d M Y') : '—' }}</td>
                                    <td>{{ $visit->gestational_age_weeks ? $visit->gestational_age_weeks . ' wks' : '—' }}</td>
                                    <td>
                                        <div>{{ $visit->weight ? $visit->weight . ' kg' : '—' }}</div>
                                        <div class="small text-muted">{{ $visit->systolic_bp && $visit->diastolic_bp ? $visit->systolic_bp . '/' . $visit->diastolic_bp . ' mmHg' : '—' }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $visit->fundal_height ? $visit->fundal_height . ' cm' : '—' }}</div>
                                        <div class="small text-muted">{{ $visit->fetal_heart_rate ? $visit->fetal_heart_rate . ' bpm' : '—' }}</div>
                                    </td>
                                    <td class="small">{{ $visit->urine_protein ?? '—' }} / {{ $visit->urine_sugar ?? '—' }}</td>
                                    <td>{{ $visit->hemoglobin ? $visit->hemoglobin . ' g/dL' : '—' }}</td>
                                    <td class="small">{{ $visit->staff->full_name ?? $visit->midwife->full_name ?? '—' }}</td>
                                    <td class="small text-danger fw-semibold">{{ $visit->next_visit_date ? $visit->next_visit_date->format('d M Y') : '—' }}</td>
                                    <td><span class="badge {{ $visit->payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($visit->payment_status ?? 'unpaid') }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.anc.show', $visit->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">No ANC visits recorded yet.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Deliveries Tab -->
                <div class="tab-pane fade" id="deliveries-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Labour &amp; Delivery Records</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.delivery'))
                        <a href="{{ route('maternity.deliveries.create', ['maternity_id' => $maternity->id]) }}" class="btn btn-sm btn-success">
                            <i class="fa-solid fa-plus me-1"></i> Record Delivery
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Delivery #</th>
                                    <th>Date &amp; Time</th>
                                    <th>Delivery Type</th>
                                    <th>Attending Team</th>
                                    <th>Blood Loss</th>
                                    <th>Placenta</th>
                                    <th>Newborns</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($maternity->deliveries as $del)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="fw-bold text-success">
                                            {{ $del->delivery_number }}
                                        </a>
                                    </td>
                                    <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y H:i') : '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                                    <td class="small">
                                        <div>Doc: {{ $del->attendingDoctor->full_name ?? '—' }}</div>
                                        <div>Midwife: {{ $del->attendingMidwife->full_name ?? '—' }}</div>
                                    </td>
                                    <td>{{ $del->blood_loss_ml ? $del->blood_loss_ml . ' ml' : '—' }}</td>
                                    <td class="small">{{ $del->placenta_delivery_mode }} ({{ $del->placenta_complete ? 'Complete' : 'Incomplete' }})</td>
                                    <td><span class="badge bg-primary">{{ $del->newborns->count() }} baby(ies)</span></td>
                                    <td><span class="badge bg-success">{{ ucfirst($del->delivery_status) }}</span></td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.deliveries.show', $del->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No delivery recorded yet for this maternity case.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. Newborns Tab -->
                <div class="tab-pane fade" id="newborns-pane">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Delivered Newborns</h5>
                        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.newborn'))
                        <a href="{{ route('maternity.newborns.create') }}" class="btn btn-sm btn-primary">
                            <i class="fa-solid fa-plus me-1"></i> Register Newborn
                        </a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Newborn #</th>
                                    <th>Baby Name</th>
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
                                @forelse($maternity->newborns as $nb)
                                <tr>
                                    <td>
                                        <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="fw-bold text-primary">
                                            {{ $nb->newborn_number }}
                                        </a>
                                    </td>
                                    <td class="fw-semibold">{{ $nb->baby_name ?: 'Baby of ' . ($maternity->patient->full_name ?? 'Mother') }}</td>
                                    <td><span class="badge {{ $nb->gender === 'male' ? 'bg-primary' : 'bg-danger' }}">{{ ucfirst($nb->gender) }}</span></td>
                                    <td>{{ $nb->birth_date_time ? $nb->birth_date_time->format('d M Y H:i') : '—' }}</td>
                                    <td>{{ $nb->birth_weight_kg ? $nb->birth_weight_kg . ' kg' : '—' }} / {{ $nb->birth_length_cm ? $nb->birth_length_cm . ' cm' : '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $nb->apgar_score_1min ?? '-' }} / {{ $nb->apgar_score_5min ?? '-' }} / {{ $nb->apgar_score_10min ?? '-' }}</span></td>
                                    <td><span class="badge {{ $nb->health_badge }}">{{ ucfirst(str_replace('_', ' ', $nb->health_status)) }}</span></td>
                                    <td>
                                        @if($nb->patient_id)
                                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> P-{{ str_pad($nb->patient_id, 5, '0', STR_PAD_LEFT) }}</span>
                                        @else
                                        <span class="text-muted small">Not created</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('maternity.newborns.show', $nb->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye"></i></a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No newborn records for this maternity case.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4. Patient & Case Details Tab -->
                <div class="tab-pane fade" id="details-pane">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-dark border-bottom pb-2">Mother Contact &amp; Demographics</h6>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted">Full Name:</dt>
                                <dd class="col-sm-8 fw-semibold">{{ $maternity->patient->full_name ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Date of Birth / Age:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->dob ? $maternity->patient->dob->format('d M Y') . ' (' . $maternity->patient->dob->age . ' yrs)' : 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Phone:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->phone ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Address:</dt>
                                <dd class="col-sm-8">{{ $maternity->patient->address ?? 'N/A' }}</dd>
                                <dt class="col-sm-4 text-muted">Blood Group:</dt>
                                <dd class="col-sm-8 fw-bold text-danger">{{ $maternity->blood_group ?? $maternity->patient->blood_group ?? 'N/A' }}</dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-dark border-bottom pb-2">Case Information</h6>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted">Maternity Case #:</dt>
                                <dd class="col-sm-8 fw-bold">{{ $maternity->maternity_number }}</dd>
                                <dt class="col-sm-4 text-muted">Admission Status:</dt>
                                <dd class="col-sm-8">{{ $maternity->admission ? 'Inpatient (Adm #' . $maternity->admission_id . ')' : 'Outpatient' }}</dd>
                                <dt class="col-sm-4 text-muted">Created By:</dt>
                                <dd class="col-sm-8">{{ $maternity->creator->name ?? 'System' }} on {{ $maternity->created_at->format('d M Y, H:i') }}</dd>
                                <dt class="col-sm-4 text-muted">Notes:</dt>
                                <dd class="col-sm-8">{{ $maternity->notes ?: 'None' }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
BLADE;

// 5. MOTHERS EDIT
$views['resources/views/maternity/mothers/edit.blade.php'] = <<<'BLADE'
@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Edit Maternity Case: {{ $maternity->maternity_number }}
            </h2>
            <p class="text-muted small mb-0">Update pregnancy data, risk status, care assignments</p>
        </div>
        <a href="{{ route('maternity.mothers.show', $maternity->id) }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Case
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('maternity.mothers.update', $maternity->id) }}">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <!-- Mother & Care Team -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-user text-danger me-2"></i> Mother &amp; Care Team</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Patient (Mother)</label>
                            <input type="text" class="form-control" value="{{ $maternity->patient->full_name ?? 'N/A' }} ({{ $maternity->patient->phone ?? '' }})" disabled readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Linked Admission</label>
                            <select name="admission_id" class="form-select">
                                <option value="">-- None / Outpatient --</option>
                                @foreach($admissions as $adm)
                                <option value="{{ $adm->id }}" {{ old('admission_id', $maternity->admission_id) == $adm->id ? 'selected' : '' }}>
                                    Admission #{{ $adm->id }} — {{ $adm->patient->full_name ?? 'Patient' }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Blood Group</label>
                                <select name="blood_group" class="form-select">
                                    <option value="">-- Select --</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group', $maternity->blood_group) == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Case Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="active" {{ old('status', $maternity->status) === 'active' ? 'selected' : '' }}>Active (Under Care)</option>
                                    <option value="delivered" {{ old('status', $maternity->status) === 'delivered' ? 'selected' : '' }}>Delivered</option>
                                    <option value="aborted" {{ old('status', $maternity->status) === 'aborted' ? 'selected' : '' }}>Aborted</option>
                                    <option value="transferred" {{ old('status', $maternity->status) === 'transferred' ? 'selected' : '' }}>Transferred</option>
                                    <option value="closed" {{ old('status', $maternity->status) === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Doctor</label>
                                <select name="attending_doctor_id" class="form-select">
                                    <option value="">-- Select Doctor --</option>
                                    @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}" {{ old('attending_doctor_id', $maternity->attending_doctor_id) == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Attending Midwife</label>
                                <select name="attending_midwife_id" class="form-select">
                                    <option value="">-- Select Midwife --</option>
                                    @foreach($midwives as $mw)
                                    <option value="{{ $mw->id }}" {{ old('attending_midwife_id', $maternity->attending_midwife_id) == $mw->id ? 'selected' : '' }}>
                                        {{ $mw->full_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Obstetric History & Risk -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-3 h-100">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-clipboard-list text-danger me-2"></i> Obstetric History &amp; Risk</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Gravida <span class="text-danger">*</span></label>
                                <input type="number" name="gravida" min="1" max="25" class="form-control" value="{{ old('gravida', $maternity->gravida) }}" required>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Para <span class="text-danger">*</span></label>
                                <input type="number" name="para" min="0" max="25" class="form-control" value="{{ old('para', $maternity->para) }}" required>
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Abortions</label>
                                <input type="number" name="abortions" min="0" max="20" class="form-control" value="{{ old('abortions', $maternity->abortions) }}">
                            </div>
                            <div class="col-md-3 col-6">
                                <label class="form-label fw-semibold">Living</label>
                                <input type="number" name="living_children" min="0" max="25" class="form-control" value="{{ old('living_children', $maternity->living_children) }}">
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">LMP Date</label>
                                <input type="date" name="lmp" id="lmp_input" class="form-control" value="{{ old('lmp', $maternity->lmp ? $maternity->lmp->toDateString() : '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">EDD Date</label>
                                <input type="date" name="edd" id="edd_input" class="form-control" value="{{ old('edd', $maternity->edd ? $maternity->edd->toDateString() : '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">G.A. (wks)</label>
                                <input type="number" step="0.1" name="gestational_age_weeks" class="form-control" value="{{ old('gestational_age_weeks', $maternity->gestational_age_weeks) }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Classification <span class="text-danger">*</span></label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_low" value="low" {{ old('risk_level', $maternity->risk_level) === 'low' ? 'checked' : '' }}>
                                    <label class="form-check-label text-success fw-semibold" for="risk_low">Low Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_moderate" value="moderate" {{ old('risk_level', $maternity->risk_level) === 'moderate' ? 'checked' : '' }}>
                                    <label class="form-check-label text-warning fw-semibold" for="risk_moderate">Moderate Risk</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="risk_level" id="risk_high" value="high" {{ old('risk_level', $maternity->risk_level) === 'high' ? 'checked' : '' }}>
                                    <label class="form-check-label text-danger fw-semibold" for="risk_high">High Risk</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Risk Factors</label>
                            <textarea name="risk_factors" rows="2" class="form-control">{{ old('risk_factors', $maternity->risk_factors) }}</textarea>
                        </div>

                        <div>
                            <label class="form-label fw-semibold">Clinical Notes</label>
                            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $maternity->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('maternity.mothers.show', $maternity->id) }}" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-danger-custom px-4 shadow-sm">
                <i class="fa-solid fa-save me-1"></i> Update Maternity Case
            </button>
        </div>
    </form>
</div>
@endsection
BLADE;

foreach ($views as $path => $content) {
    file_put_contents($path, $content);
    echo "Wrote $path\n";
}

