@extends('layouts.app')

@section('content')
<style>
.stats-flex-container {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 1.5rem !important;
}
.stat-card-col {
    flex: 1 1 220px !important;
    min-width: 200px !important;
    margin-bottom: 0 !important;
}
.chart-card {
    height: 380px;
}
</style>

<div class="container-fluid py-4">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark"><i class="fa-solid fa-chart-pie text-danger me-2"></i> Fixed Assets Dashboard</h2>
                <p class="text-muted mb-0">Overview of hospital fixed assets, warranty statuses, and maintenance events.</p>
            </div>
            <div class="mt-2 mt-md-0">
                @if(auth()->user()->canShowAction('assets.create'))
                <a href="{{ route('assets.items.create') }}" class="btn btn-danger me-2">
                    <i class="fa-solid fa-plus me-1"></i> Register New Asset
                </a>
                @endif
                <a href="{{ route('assets.items.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-cubes me-1"></i> Asset Register
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Counters Row -->
    <div class="stats-flex-container mb-4">
        <!-- Total Assets -->
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-primary border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.75rem;">Total Assets</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalAssets) }}</h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="fa-solid fa-cubes fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small">
                        Valued at: <strong>${{ number_format($totalValue, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- In Use -->
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-success border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.75rem;">Assets In Use</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($inUse) }}</h3>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small">
                        Available: <strong>{{ $available }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Under Maintenance -->
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-warning border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.75rem;">Under Maintenance</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($underMaintenance) }}</h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="fa-solid fa-screwdriver-wrench fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-danger small font-semibold">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> Due list: <strong>{{ $maintenanceDue }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Expiring Warranties -->
        <div class="stat-card-col">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-danger border-4 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.75rem;">Warranty Alerts</p>
                            <h3 class="fw-bold mb-0 text-dark">{{ number_format($warrantyExpiring) }}</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                            <i class="fa-solid fa-shield-halved fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small">
                        Expiring within 30 Days
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Content Columns -->
    <div class="row">
        <!-- Recently Registered Assets -->
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-danger"></i> Recently Added Assets</h5>
                    <a href="{{ route('assets.items.index') }}" class="btn btn-sm btn-outline-danger py-1">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Asset No.</th>
                                    <th>Asset Name</th>
                                    <th>Category</th>
                                    <th>Purchase Cost</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentAssets as $asset)
                                <tr>
                                    <td class="ps-3 fw-bold">
                                        <a href="{{ route('assets.items.show', $asset) }}" class="text-danger text-decoration-none">
                                            {{ $asset->asset_number }}
                                        </a>
                                    </td>
                                    <td>{{ $asset->name }}</td>
                                    <td>{{ optional($asset->category)->name ?? 'N/A' }}</td>
                                    <td>${{ number_format($asset->purchase_cost, 2) }}</td>
                                    <td>
                                        <span class="badge bg-{{ $asset->status_badge }} px-2 py-1 text-capitalize">
                                            {{ str_replace('_', ' ', $asset->status) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No assets found in register.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column Widgets -->
        <div class="col-xl-4 col-lg-5">
            <!-- Warranty Expirations Widget -->
            <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-shield-exclamation me-2 text-warning"></i> Warranty Expirations</h5>
                </div>
                <div class="card-body pt-0">
                    <ul class="list-group list-group-flush">
                        @forelse($warrantyExpiringSoon as $asset)
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-bold">
                                    <a href="{{ route('assets.items.show', $asset) }}" class="text-dark text-decoration-none">{{ $asset->name }}</a>
                                </h6>
                                <small class="text-muted">{{ $asset->asset_number }} | {{ optional($asset->vendor)->name ?? $asset->supplier_name ?? 'Unknown Vendor' }}</small>
                            </div>
                            <span class="badge bg-danger">
                                Expires: {{ $asset->warranty_expiry->format('M d') }}
                            </span>
                        </li>
                        @empty
                        <li class="list-group-item px-0 py-3 text-center text-muted">
                            <i class="fa-solid fa-circle-check text-success fs-4 mb-2 d-block"></i>
                            No warranties expiring within 30 days.
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <!-- Maintenance Schedule Widget -->
            <div class="card shadow-sm border-0 rounded-3 bg-white">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-screwdriver-wrench me-2 text-info"></i> Maintenance Schedule</h5>
                    <a href="{{ route('assets.maintenances.index') }}" class="small text-danger text-decoration-none">Manage</a>
                </div>
                <div class="card-body pt-0">
                    <ul class="list-group list-group-flush">
                        @forelse($upcomingMaintenance as $mx)
                        <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-bold">
                                    <a href="{{ route('assets.maintenances.show', $mx) }}" class="text-dark text-decoration-none">{{ $mx->asset->name }}</a>
                                </h6>
                                <small class="text-muted">{{ $mx->maintenance_number }} | {{ ucfirst($mx->maintenance_type) }}</small>
                            </div>
                            <span class="text-muted small fw-semibold">
                                {{ $mx->scheduled_date->format('M d') }}
                            </span>
                        </li>
                        @empty
                        <li class="list-group-item px-0 py-3 text-center text-muted">
                            No scheduled maintenance events in next 7 days.
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
