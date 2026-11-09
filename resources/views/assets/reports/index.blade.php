@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-file-lines text-danger me-2"></i> Asset Reports</h2>
            <p class="text-muted mb-0">Generate comprehensive reports on asset lifecycle, depreciation, transfers, and financial values.</p>
        </div>
    </div>

    <!-- Report Cards Grid -->
    <div class="row g-4">
        <!-- Asset Register -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'register') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-cubes fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Asset Register</h5>
                                <small class="text-muted">Full asset inventory listing</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Complete list of all registered fixed assets with their current status, category, department, and financial values. Filterable by category and status.</p>
                    </div>
                    <div class="card-footer bg-primary bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-primary small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Assignments Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'assignments') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-success bg-opacity-10 text-success rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-arrow-right-to-bracket fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Assignments Report</h5>
                                <small class="text-muted">Asset assignment tracking</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">View all currently assigned assets, their target entities (departments, staff, wards), and full assignment history including returned dates.</p>
                    </div>
                    <div class="card-footer bg-success bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-success small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Transfers Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'transfers') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-info bg-opacity-10 text-info rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-truck-arrow-right fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Transfer Audit</h5>
                                <small class="text-muted">Movement history</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Full audit trail of all inter-department and inter-ward asset transfers, request status, approval history, and movement justifications.</p>
                    </div>
                    <div class="card-footer bg-info bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-info small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Maintenance Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'maintenance') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-warning bg-opacity-10 text-warning rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-screwdriver-wrench fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Maintenance History</h5>
                                <small class="text-muted">Service & repair records</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">All scheduled, in-progress, and completed maintenance activities with technician details, dates, and cumulative maintenance cost analysis.</p>
                    </div>
                    <div class="card-footer bg-warning bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-warning small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Depreciation Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'depreciation') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-danger bg-opacity-10 text-danger rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-calculator fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Depreciation Schedule</h5>
                                <small class="text-muted">Book value & depreciation</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Per-asset straight-line depreciation schedules, accumulated depreciation to date, and current net book values across all active assets.</p>
                    </div>
                    <div class="card-footer bg-danger bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-danger small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Warranty Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'warranty') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-secondary bg-opacity-10 text-secondary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-shield-halved fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Warranty Tracker</h5>
                                <small class="text-muted">Expiry & coverage status</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Monitor warranty coverage status for all assets, identify warranties expiring within 30 days, and review expired coverage to plan renewals.</p>
                    </div>
                    <div class="card-footer bg-secondary bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-secondary small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Disposal Report -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'disposal') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-dark bg-opacity-10 text-dark rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-trash-can-arrow-up fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Disposal Summary</h5>
                                <small class="text-muted">Retired asset financials</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Audit log of all disposed assets including sale proceeds, net book values at disposal, and accounting gain/loss realization summary.</p>
                    </div>
                    <div class="card-footer bg-dark bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-dark small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Value Summary -->
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('assets.reports.show', 'value-summary') }}" class="text-decoration-none">
                <div class="card shadow-sm border-0 rounded-3 bg-white h-100 hover-lift">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center me-3" style="width:52px;height:52px;">
                                <i class="fa-solid fa-chart-pie fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Asset Value Summary</h5>
                                <small class="text-muted">Financial aggregate by category</small>
                            </div>
                        </div>
                        <p class="text-muted small mb-0">Consolidated financial view of total asset costs, current book values, and total accumulated depreciation aggregated by asset category for balance sheet reporting.</p>
                    </div>
                    <div class="card-footer bg-primary bg-opacity-5 border-0 py-2 px-4">
                        <span class="text-primary small fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> View Report</span>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
.hover-lift {
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.hover-lift:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1) !important;
}
</style>
@endsection
