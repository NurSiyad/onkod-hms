@extends('layouts.app')

@section('title', 'Financial Analytics')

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
                    <i class="fa-solid fa-chart-line text-purple me-2" style="color:#7c3aed"></i>Detailed Financial Analytics
                </h2>
                <p class="text-muted mb-0 small">Module revenue breakdown, top doctor revenue attribution, categories analysis, and supplier spending.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
            </div>
        </div>
    </div>

    {{-- Period Filters (No Print) --}}
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.bi.analytics') }}" method="GET" class="row g-3 align-items-end">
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
                    <a href="{{ route('finance.bi.analytics') }}" class="btn btn-light border w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Print Header --}}
    <div class="d-none d-print-block mb-4">
        <div class="text-center">
            <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
            <h5 class="text-muted mb-2">Hospital BI & Financial Performance Report</h5>
            <h4 class="fw-bold text-dark mt-3 mb-1">FINANCIAL ANALYTICS BREAKDOWN</h4>
            <p class="text-muted small">Period: <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
            <hr style="border-top: 2px solid #333;">
        </div>
    </div>

    {{-- Strip KPI card --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white text-center py-2">
                <p class="mb-1 small opacity-75">Operating Revenues</p>
                <h4 class="fw-bold mb-0">${{ number_format($summary['revenue'] ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-danger text-white text-center py-2">
                <p class="mb-1 small opacity-75">Operating Expenses</p>
                <h4 class="fw-bold mb-0">${{ number_format($summary['expense'] ?? 0, 2) }}</h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-{{ ($summary['net_income'] ?? 0) >= 0 ? 'success' : 'danger' }} text-white text-center py-2">
                <p class="mb-1 small opacity-75">Net Income / surplus</p>
                <h4 class="fw-bold mb-0">${{ number_format($summary['net_income'] ?? 0, 2) }}</h4>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Revenue by Module -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Revenue by Clinical Module</h5>
                </div>
                <div class="card-body">
                    <div style="height: 250px;" class="mb-3 no-print">
                        <canvas id="moduleRevenueChart"></canvas>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th>Hospital Module</th><th class="text-end">Revenue Total</th></tr>
                            </thead>
                            <tbody>
                                @forelse($revenueByModule as $row)
                                <tr>
                                    <td class="text-capitalize fw-semibold text-dark">{{ $row['module'] ?? 'N/A' }}</td>
                                    <td class="text-end fw-bold">${{ number_format($row['total'] ?? 0, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center py-3 text-muted">No module revenue found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Expense Categories -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0">Operational Expenditures by Category</h5>
                </div>
                <div class="card-body">
                    <div style="height: 250px;" class="mb-3 no-print">
                        <canvas id="expenseCategoryChart"></canvas>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th>Expense Category</th><th class="text-end">Expense Total</th></tr>
                            </thead>
                            <tbody>
                                @forelse($expenseByCategory as $row)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $row->title }}</td>
                                    <td class="text-end fw-bold text-danger">${{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="2" class="text-center py-3 text-muted">No expenses categorized.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Top 10 Doctor Attribution -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0">Top 10 Doctors Revenue Attribution</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th class="ps-3">#</th><th>Doctor / Staff Name</th><th class="text-end pe-3">Total Billed ($)</th></tr>
                            </thead>
                            <tbody>
                                @forelse($revenueByDoctor as $i => $row)
                                <tr>
                                    <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                                    <td class="fw-semibold text-dark">{{ $row->doctor }}</td>
                                    <td class="text-end fw-bold text-success pe-3">${{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center py-3 text-muted">No appointments revenue tracked.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Supplier & Vendor Spending -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0">Top 10 Vendor Procurement Expenditures</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th class="ps-3">#</th><th>Supplier / Vendor</th><th class="text-end pe-3">Procured Total ($)</th></tr>
                            </thead>
                            <tbody>
                                @forelse($vendorSpending as $i => $row)
                                <tr>
                                    <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                                    <td class="fw-semibold text-dark">{{ $row->vendor }}</td>
                                    <td class="text-end fw-bold text-danger pe-3">${{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center py-3 text-muted">No purchase invoice logs found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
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
    // Module revenue horizontal bar chart
    var moduleCtx = document.getElementById('moduleRevenueChart').getContext('2d');
    var moduleData = @json($revenueByModule);
    var moduleLabels = moduleData.map(item => item.module.toUpperCase());
    var moduleValues = moduleData.map(item => item.total);

    new Chart(moduleCtx, {
        type: 'bar',
        data: {
            labels: moduleLabels,
            datasets: [{
                label: 'Revenue ($)',
                data: moduleValues,
                backgroundColor: 'rgba(124, 58, 237, 0.75)',
                borderColor: '#7c3aed',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { beginAtZero: true }
            }
        }
    });

    // Expenses category doughnut chart
    var expenseCtx = document.getElementById('expenseCategoryChart').getContext('2d');
    var expenseData = @json($expenseByCategory);
    var expenseLabels = expenseData.map(item => item.title);
    var expenseValues = expenseData.map(item => item.total);

    new Chart(expenseCtx, {
        type: 'doughnut',
        data: {
            labels: expenseLabels,
            datasets: [{
                data: expenseValues,
                backgroundColor: [
                    '#ef4444', '#3b82f6', '#10b981', '#f59e0b', '#7c3aed', '#06b6d4', '#ec4899'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>
@endpush
