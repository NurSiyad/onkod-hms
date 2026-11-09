@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-file-waveform text-danger me-2"></i> Maternal &amp; Child Module Reports
            </h2>
            <p class="text-muted small mb-0">Delivery mode analytics, antenatal care summaries, newborn statistics, clinical outcomes</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
    </div>

    <!-- Filter Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maternity.reports') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>
                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-danger-custom flex-grow-1">Generate Report</button>
                    <a href="{{ route('maternity.reports') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-danger border-4">
                <div class="text-muted small">Registered Mothers</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($maternities->count()) }}</div>
                <div class="small text-muted">In filtered date range</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-info border-4">
                <div class="text-muted small">ANC Visits Conducted</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ number_format($ancVisits->count()) }}</div>
                <div class="small text-muted">Antenatal consultations</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-success border-4">
                <div class="text-muted small">Total Deliveries</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ number_format($deliveries->count()) }}</div>
                <div class="small text-muted">All delivery modes</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3 h-100 border-start border-primary border-4">
                <div class="text-muted small">Live Newborns Registered</div>
                <div class="fs-3 fw-bold text-primary mt-1">{{ number_format($newborns->count()) }}</div>
                <div class="small text-muted">Registered babies</div>
            </div>
        </div>
    </div>

    <!-- Delivery Breakdown by Mode -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-chart-pie text-success me-2"></i> Deliveries by Mode / Procedure</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Delivery Mode</th>
                                    <th class="text-center">Count</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalDel = max(1, $deliveries->count()); @endphp
                                @foreach($deliverySummary as $type => $count)
                                <tr>
                                    <td class="fw-semibold">{{ $type }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border fs-6">{{ $count }}</span></td>
                                    <td class="text-end fw-bold">{{ number_format(($count / $totalDel) * 100, 1) }}%</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-baby text-primary me-2"></i> Newborn Health Outcomes</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Health Status</th>
                                    <th class="text-center">Count</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                $totalNb = max(1, $newborns->count());
                                $statuses = ['healthy' => 'Healthy', 'in_nicu' => 'In NICU', 'under_observation' => 'Under Observation', 'critical' => 'Critical', 'deceased' => 'Deceased'];
                                @endphp
                                @foreach($statuses as $k => $label)
                                @php $c = $newborns->where('health_status', $k)->count(); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $label }}</td>
                                    <td class="text-center"><span class="badge bg-light text-dark border fs-6">{{ $c }}</span></td>
                                    <td class="text-end fw-bold">{{ number_format(($c / $totalNb) * 100, 1) }}%</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Deliveries in Range -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list text-danger me-2"></i> Deliveries Log in Period</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Delivery #</th>
                            <th>Mother Name</th>
                            <th>Date</th>
                            <th>Mode</th>
                            <th>Attending Doctor</th>
                            <th>Attending Midwife</th>
                            <th>Outcome</th>
                            <th class="text-end">Fee</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $del)
                        <tr>
                            <td class="fw-bold text-success">{{ $del->delivery_number }}</td>
                            <td>{{ $del->patient->full_name ?? 'N/A' }}</td>
                            <td>{{ $del->delivery_date ? $del->delivery_date->format('d M Y') : '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $del->delivery_type }}</span></td>
                            <td>{{ $del->attendingDoctor->full_name ?? '—' }}</td>
                            <td>{{ $del->attendingMidwife->full_name ?? '—' }}</td>
                            <td><span class="badge {{ $del->delivery_status === 'successful' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($del->delivery_status) }}</span></td>
                            <td class="text-end fw-bold text-success">${{ number_format($del->charges, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No delivery records found in this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection