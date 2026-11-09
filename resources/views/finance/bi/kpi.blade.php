@extends('layouts.app')

@section('title', 'KPI Analytics')

@section('styles')
<style>
    @media print {
        body { background: #fff !important; color: #000 !important; }
        .no-print { display: none !important; }
        .card { box-shadow: none !important; border: none !important; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark mb-1">
                    <i class="fa-solid fa-gauge-high text-danger me-2"></i>KPI & Performance Analytics
                </h2>
                <p class="text-muted mb-0 small">Key Performance Indicators, collections tracking, and operational efficiency analysis.</p>
            </div>

        </div>
    </div>

    {{-- Period Filters (No Print) --}}
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.bi.kpi') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Quick Period</label>
                    <select name="period" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="this_week" {{ $period === 'this_week' ? 'selected' : '' }}>This Week</option>
                        <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="this_quarter" {{ $period === 'this_quarter' ? 'selected' : '' }}>This Quarter</option>
                        <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>This Year</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Custom From</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Custom To</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ $to }}">
                </div>
                <div class="col-md-3 d-flex">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply Filters</button>
                    <a href="{{ route('finance.bi.kpi') }}" class="btn btn-light border w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Print Header --}}
    <div class="d-none d-print-block mb-4">
        <div class="text-center">
            <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
            <h5 class="text-muted mb-2">Hospital BI & KPI Performance Statement</h5>
            <h4 class="fw-bold text-dark mt-3 mb-1">KEY PERFORMANCE INDICATORS (KPI) REPORT</h4>
            <p class="text-muted small">Period: <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
            <hr style="border-top: 2px solid #333;">
        </div>
    </div>

    {{-- Top Revenue Metrics Scorecard --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="small opacity-75">Today's Revenue</div>
                    <h3 class="fw-bold my-1">${{ number_format($todayRevenue, 2) }}</h3>
                    <div class="small opacity-75">Real-time billing intake</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="small opacity-75">Weekly Revenue</div>
                    <h3 class="fw-bold my-1">${{ number_format($weekRevenue, 2) }}</h3>
                    <div class="small opacity-75">Rolling 7-day total</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info text-white">
                <div class="card-body">
                    <div class="small opacity-75">Monthly Revenue</div>
                    <h3 class="fw-bold my-1">${{ number_format($monthRevenue, 2) }}</h3>
                    <div class="small opacity-75">Current calendar month</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-dark text-white">
                <div class="card-body">
                    <div class="small opacity-75">Annual Revenue</div>
                    <h3 class="fw-bold my-1">${{ number_format($yearRevenue, 2) }}</h3>
                    <div class="small opacity-75">Fiscal year total</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Clinical Performance Indicators --}}
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-hospital text-purple me-2" style="color:#7c3aed"></i>Operational Performance Indicators</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary" style="width:48px;height:48px;flex-shrink:0">
                        <i class="fa-solid fa-calendar-check fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Appointments</div>
                        <h4 class="fw-bold mb-0">{{ $totalAppointments }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success" style="width:48px;height:48px;flex-shrink:0">
                        <i class="fa-solid fa-vial fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Lab Test Runs</div>
                        <h4 class="fw-bold mb-0">{{ $totalLabTests }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning text-dark" style="width:48px;height:48px;flex-shrink:0">
                        <i class="fa-solid fa-bed fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Admissions</div>
                        <h4 class="fw-bold mb-0">{{ $totalAdmissions }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info" style="width:48px;height:48px;flex-shrink:0">
                        <i class="fa-solid fa-prescription-bottle-medical fs-5"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Pharmacy Sales</div>
                        <h4 class="fw-bold mb-0">{{ $totalPharmSales }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Financial Health and Dials --}}
    <div class="row g-4 mb-4">
        <!-- Collection Rate Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <h6 class="fw-bold text-dark mb-3">Billing Collection Rate</h6>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small text-muted">Billed Amount: <strong>${{ number_format($totalBilled, 2) }}</strong></span>
                        <span class="small text-muted">Collected: <strong>${{ number_format($totalCollected, 2) }}</strong></span>
                    </div>
                    <div class="progress mb-2" style="height:12px">
                        <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: {{ $collectionRate }}%" aria-valuenow="{{ $collectionRate }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Cash Conversion Index</span>
                        <span class="fw-bold text-success fs-5">{{ $collectionRate }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bed Occupancy Rate Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <h6 class="fw-bold text-dark mb-3">Bed Occupancy Rate</h6>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small text-muted">Active Beds: <strong>{{ $totalBeds }}</strong></span>
                        <span class="small text-muted">Occupied: <strong>{{ $occupiedBeds }}</strong></span>
                    </div>
                    <div class="progress mb-2" style="height:12px">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $bedOccupancyRate }}%" aria-valuenow="{{ $bedOccupancyRate }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Clinical Space Utilization</span>
                        <span class="fw-bold text-warning text-dark fs-5">{{ $bedOccupancyRate }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Operating Profit Margin Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <h6 class="fw-bold text-dark mb-3">Operating Profit Margin</h6>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small text-muted">Revenue: <strong>${{ number_format($summary['revenue'], 2) }}</strong></span>
                        <span class="small text-muted">Net surplus: <strong>${{ number_format($summary['net_income'], 2) }}</strong></span>
                    </div>
                    <div class="progress mb-2" style="height:12px">
                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ max(0, min(100, $opMargin)) }}%" aria-valuenow="{{ $opMargin }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Operating Surplus %</span>
                        <span class="fw-bold text-info fs-5">{{ $opMargin }}%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Block (No Print) --}}
    <div class="row g-4 mb-4 no-print">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <h6 class="fw-bold text-dark mb-3">Daily Billing Revenue Trend (Last 30 Days)</h6>
                <div style="height: 350px;">
                    <canvas id="dailyRevenueChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <h6 class="fw-bold text-dark mb-3">Monthly Operating Trend (Revenue vs Expense)</h6>
                <div style="height: 350px;">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Ratios & Indicators Table --}}
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="fw-bold mb-0">Financial & Performance Ratios Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Performance Ratio</th>
                            <th>Calculation / Purpose</th>
                            <th class="text-end pe-3">Ratio Percentage (%) / Index</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="ps-3 fw-bold text-dark">Operating Margin</td>
                            <td class="text-muted">Net Surplus / Total Operating Revenue. Measures overall hospital operational profitability.</td>
                            <td class="text-end fw-bold pe-3 text-info">{{ $opMargin }}%</td>
                        </tr>
                        <tr>
                            <td class="ps-3 fw-bold text-dark">Billing Collection Index</td>
                            <td class="text-muted">Cash Collected / Total Billing Invoiced. Evaluates collections department performance.</td>
                            <td class="text-end fw-bold pe-3 text-success">{{ $collectionRate }}%</td>
                        </tr>
                        <tr>
                            <td class="ps-3 fw-bold text-dark">Bed Occupancy Index</td>
                            <td class="text-muted">Occupied Beds / Total Available Beds. Measures clinical space and patient load capacity.</td>
                            <td class="text-end fw-bold pe-3 text-warning text-dark">{{ $bedOccupancyRate }}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Print Footer -->
    <div class="d-none d-print-block mt-5 pt-4">
        <div class="row text-center small text-muted">
            <div class="col-4"><hr class="mx-4"><p class="mb-0">Prepared By</p><p class="fw-bold">{{ auth()->user()->name }}</p></div>
            <div class="col-4"><p class="mt-3">Run Date: {{ date('d M Y H:i') }}</p></div>
            <div class="col-4"><hr class="mx-4"><p class="mb-0">Authorized Signature</p><p class="fw-bold">Chief Financial Officer</p></div>
        </div>
    </div>

</div>

@endsection

{{-- Chart.js via CDN --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // 30 Days Daily Revenue chart
    var dailyRevenueCtx = document.getElementById('dailyRevenueChart').getContext('2d');
    var dailyData = @json($dailyRevenue);
    var dailyLabels = dailyData.map(item => item.date);
    var dailyValues = dailyData.map(item => item.revenue);

    new Chart(dailyRevenueCtx, {
        type: 'line',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Revenue ($)',
                data: dailyValues,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Monthly Revenue vs Expense chart
    var monthlyCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    var monthlyData = @json($monthlyTrend);
    var monthlyLabels = monthlyData.map(item => item.month);
    var monthlyRevenue = monthlyData.map(item => item.revenue);
    var monthlyExpense = monthlyData.map(item => item.expense);

    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthlyLabels,
            datasets: [
                {
                    label: 'Revenue ($)',
                    data: monthlyRevenue,
                    backgroundColor: 'rgba(59, 130, 246, 0.75)',
                    borderColor: '#3b82f6',
                    borderWidth: 1
                },
                {
                    label: 'Expense ($)',
                    data: monthlyExpense,
                    backgroundColor: 'rgba(239, 68, 68, 0.75)',
                    borderColor: '#ef4444',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>
@endpush
