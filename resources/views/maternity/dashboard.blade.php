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
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('maternity.create'))
            <a href="{{ route('maternity.partograph.create') }}" class="btn btn-outline-warning text-dark shadow-sm">
                <i class="fa-solid fa-chart-line me-1"></i> New Partograph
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