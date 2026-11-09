@extends('layouts.app')

@section('title', 'Executive BI Dashboard')

@push('styles')
<style>
    :root {
        --blue:   #3b82f6;
        --red:    #ef4444;
        --green:  #10b981;
        --purple: #7c3aed;
        --cyan:   #06b6d4;
        --orange: #f59e0b;
        --pink:   #ec4899;
    }

    body { background: #f1f5f9; }

    /* ── KPI Cards ── */
    .kpi-card {
        border: none;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,.08);
        transition: transform .2s, box-shadow .2s;
    }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 8px 28px rgba(0,0,0,.13); }
    .kpi-card .kpi-icon {
        width: 56px; height: 56px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 14px; font-size: 1.4rem;
    }
    .kpi-card .kpi-value { font-size: 1.75rem; font-weight: 800; letter-spacing: -.5px; }
    .kpi-card .kpi-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .08em; font-weight: 600; opacity: .7; }
    .kpi-card .kpi-sub   { font-size: .78rem; opacity: .8; margin-top: 4px; }

    /* ── Section Headers ── */
    .section-header {
        display: flex; align-items: center; gap: 10px;
        padding: 0 0 12px; margin-bottom: 20px;
        border-bottom: 2px solid #e2e8f0;
    }
    .section-header .icon-badge {
        width: 36px; height: 36px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: .95rem; color: #fff;
    }
    .section-header h5 { margin: 0; font-weight: 700; font-size: 1rem; color: #1e293b; }

    /* ── Period Filter ── */
    .period-pill a {
        padding: 6px 16px; border-radius: 20px; font-size: .78rem;
        font-weight: 600; text-decoration: none; border: 1.5px solid #cbd5e1;
        color: #475569; transition: all .15s;
    }
    .period-pill a:hover, .period-pill a.active {
        background: var(--blue); border-color: var(--blue); color: #fff;
    }

    /* ── Chart Canvas ── */
    .chart-wrap { position: relative; height: 400px; }

    /* ── Table Styles ── */
    .data-table { font-size: .82rem; }
    .data-table thead th { background: #f8fafc; font-weight: 700; font-size: .73rem;
        text-transform: uppercase; letter-spacing: .06em; color: #64748b; border-bottom: 2px solid #e2e8f0; }
    .data-table tbody tr:hover { background: #f0f9ff; }
    .badge-pct { font-size: .72rem; padding: 3px 8px; border-radius: 20px; font-weight: 600; }

    /* ── Gradient card backgrounds ── */
    .bg-gradient-blue   { background: linear-gradient(135deg,#3b82f6,#1d4ed8); color:#fff; }
    .bg-gradient-red    { background: linear-gradient(135deg,#ef4444,#b91c1c); color:#fff; }
    .bg-gradient-green  { background: linear-gradient(135deg,#10b981,#047857); color:#fff; }
    .bg-gradient-purple { background: linear-gradient(135deg,#7c3aed,#4c1d95); color:#fff; }
    .bg-gradient-cyan   { background: linear-gradient(135deg,#06b6d4,#0e7490); color:#fff; }
    .bg-gradient-orange { background: linear-gradient(135deg,#f59e0b,#b45309); color:#fff; }
    .bg-gradient-pink   { background: linear-gradient(135deg,#ec4899,#9d174d); color:#fff; }
    .bg-gradient-teal   { background: linear-gradient(135deg,#14b8a6,#0f766e); color:#fff; }

    /* ── Print ── */
    @media print {
        .no-print { display: none !important; }
        body { background: #fff !important; }
        .kpi-card { box-shadow: none; border: 1px solid #ddd !important; page-break-inside: avoid; }
        .card { box-shadow: none !important; border: 1px solid #ddd !important; }
        .chart-wrap { display: none !important; }
        #printHeader { display: block !important; }
        #printFooter { display: block !important; }
    }
    #printHeader, #printFooter { display: none; }
</style>
@endpush

@section('content')
@php $currencySymbol = \App\Models\Setting::get('currency_symbol', '$'); @endphp
{{-- ══════════════════════════ PRINT HEADER ══════════════════════════ --}}
<div id="printHeader" class="text-center mb-4">
    <h2 class="fw-bold mb-1">🏥 Hospital Management System</h2>
    <h4 class="text-muted">Executive BI Dashboard — Financial Report</h4>
    <p class="text-muted small">Period: {{ $from }} to {{ $to }} &nbsp;|&nbsp; Printed: {{ now()->format('d M Y, H:i') }}</p>
    <hr>
</div>

<div class="container-fluid py-4">

    {{-- ── Flash Messages ── --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ── Page Title ── --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h3 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-line text-primary me-2"></i>Executive BI Dashboard</h3>
            <p class="text-muted small mb-0">Period: <strong>{{ $from }}</strong> → <strong>{{ $to }}</strong></p>
        </div>

    </div>

    {{-- ══════════════ PERIOD FILTER BAR ══════════════ --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4 no-print">
        <div class="card-body py-3">
            <form method="GET" action="" id="filterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-auto">
                        <label class="form-label small fw-semibold text-muted mb-1">Quick Period</label>
                        <div class="d-flex gap-2 period-pill flex-wrap">
                            @foreach(['today'=>'Today','week'=>'This Week','month'=>'This Month','quarter'=>'This Quarter','year'=>'This Year'] as $val => $label)
                                <a href="{{ request()->fullUrlWithQuery(['period'=>$val,'from'=>'','to'=>'']) }}"
                                   class="{{ ($period??'month')===$val ? 'active' : '' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-auto ms-auto">
                        <label class="form-label small fw-semibold text-muted mb-1">Custom Range</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="date" name="from" class="form-control form-control-sm bg-light" value="{{ $from }}" style="width:145px">
                            <span class="text-muted small">to</span>
                            <input type="date" name="to"   class="form-control form-control-sm bg-light" value="{{ $to }}"   style="width:145px">
                            <input type="hidden" name="period" value="custom">
                            <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">
                                <i class="fas fa-filter me-1"></i>Apply
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════════ ROW 1: FINANCIAL KPI CARDS ══════════════ --}}
    <div class="row g-4 mb-4">

        {{-- Total Revenue --}}
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-blue h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Total Revenue</div>
                            <div class="kpi-value">{{ $currencySymbol }} {{ number_format($summary['revenue'],2) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-coins text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-arrow-trend-up me-1"></i>All revenue streams combined</div>
                </div>
            </div>
        </div>

        {{-- Total Expenses --}}
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-red h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Total Expenses</div>
                            <div class="kpi-value">{{ $currencySymbol }} {{ number_format($summary['expense'],2) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-file-invoice-dollar text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-receipt me-1"></i>Total operational expenditure</div>
                </div>
            </div>
        </div>

        {{-- Net Income --}}
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card h-100 {{ ($summary['net_income'] ?? 0) >= 0 ? 'bg-gradient-green' : 'bg-gradient-red' }}">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Net Income</div>
                            <div class="kpi-value">{{ $currencySymbol }} {{ number_format($summary['net_income'],2) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-{{ ($summary['net_income'] ?? 0) >= 0 ? 'chart-line' : 'chart-line-down' }} text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub">
                        <i class="fas fa-percent me-1"></i>
                        Margin: <strong>{{ number_format($summary['profit_margin'] ?? 0, 1) }}%</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Operating Cash Flow --}}
        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-purple h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Net Cash Flow</div>
                            <div class="kpi-value">{{ $currencySymbol }} {{ number_format($summary['net_cash_flow'] ?? 0,2) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-water text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub">
                        <i class="fas fa-arrow-down me-1"></i>In: {{ number_format($summary['operating_cash_inflow'] ?? 0,0) }}
                        &nbsp;
                        <i class="fas fa-arrow-up me-1 ms-1"></i>Out: {{ number_format($summary['operating_cash_outflow'] ?? 0,0) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════ ROW 2: CLINICAL KPI CARDS ══════════════ --}}
    <div class="row g-4 mb-4">

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-cyan h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">New Patients</div>
                            <div class="kpi-value">{{ number_format($newPatients) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-user-plus text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-users me-1"></i>Total Patients: {{ number_format($totalPatients) }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-orange h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Total Bills</div>
                            <div class="kpi-value">{{ number_format($totalBills) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-file-invoice text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-clock me-1"></i>Pending: {{ number_format($pendingBills) }}</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-pink h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Pending Bills</div>
                            <div class="kpi-value">{{ number_format($pendingBills) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-hourglass-half text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-exclamation-triangle me-1"></i>Awaiting payment</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card kpi-card bg-gradient-teal h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="kpi-label text-white-50">Pharmacy Sales</div>
                            <div class="kpi-value">{{ $currencySymbol }} {{ number_format($pharmacySales,0) }}</div>
                        </div>
                        <div class="kpi-icon" style="background:rgba(255,255,255,.18)">
                            <i class="fas fa-pills text-white"></i>
                        </div>
                    </div>
                    <div class="kpi-sub"><i class="fas fa-shopping-cart me-1"></i>{{ number_format($pharmacyCount) }} transactions</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════ ROW 3: ASSETS + COST CENTERS ══════════════ --}}
    <div class="row g-4 mb-4">

        {{-- Asset Portfolio --}}
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="background: linear-gradient(135deg,#1e293b,#334155); color:#fff;">
                <div class="card-body p-4 text-center">
                    <div class="mb-2" style="font-size:2rem; opacity:.7"><i class="fas fa-building"></i></div>
                    <div class="text-white-50 small fw-semibold text-uppercase" style="letter-spacing:.08em">Asset Portfolio</div>
                    <div class="fw-bold" style="font-size:1.3rem; margin-top:6px">{{ $currencySymbol }} {{ number_format($fixedAssetValue,0) }}</div>
                    <div class="text-white-50 small mt-2">Fixed Assets</div>
                </div>
            </div>
        </div>

        {{-- Inventory Value --}}
        <div class="col-xl-2 col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100" style="background: linear-gradient(135deg,#065f46,#10b981); color:#fff;">
                <div class="card-body p-4 text-center">
                    <div class="mb-2" style="font-size:2rem; opacity:.7"><i class="fas fa-boxes-stacked"></i></div>
                    <div class="text-white-50 small fw-semibold text-uppercase" style="letter-spacing:.08em">Inventory Value</div>
                    <div class="fw-bold" style="font-size:1.3rem; margin-top:6px">{{ $currencySymbol }} {{ number_format($inventoryValue,0) }}</div>
                    <div class="text-white-50 small mt-2">Stock on Hand</div>
                </div>
            </div>
        </div>

        {{-- Cost Centers --}}
        <div class="col-xl-8 col-md-12">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#7c3aed"><i class="fas fa-sitemap fa-xs"></i></div>
                        <h5>Cost Center Analysis</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small data-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Cost Center</th>
                                    <th class="text-end">Revenue ({{ $currencySymbol }})</th>
                                    <th class="text-end">Expense ({{ $currencySymbol }})</th>
                                    <th class="text-end">Net</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($costCenterData as $i => $cc)
                                <tr>
                                    <td class="text-muted">{{ $i + 1 }}</td>
                                    <td class="fw-semibold">{{ $cc['name'] ?? $cc['center'] ?? 'N/A' }}</td>
                                    <td class="text-end text-success fw-semibold">{{ number_format($cc['revenue'] ?? 0,2) }}</td>
                                    <td class="text-end text-danger">{{ number_format($cc['expense'] ?? 0,2) }}</td>
                                    <td class="text-end fw-bold {{ ($cc['net'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($cc['net'] ?? 0,2) }}
                                    </td>
                                    <td class="text-end">
                                        @if(($cc['net'] ?? 0) >= 0)
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2">Profit</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-2">Loss</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No cost center data available</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════ ROW 4: CHARTS ══════════════ --}}
    <div class="row g-4 mb-4 no-print">

        {{-- Monthly Trend Chart (Bar+Line combo) --}}
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#3b82f6"><i class="fas fa-chart-bar fa-xs"></i></div>
                        <h5>Monthly Revenue vs Expense Trend</h5>
                        <span class="badge bg-primary-subtle text-primary ms-auto rounded-pill px-3 small">12-Month</span>
                    </div>
                    <div class="chart-wrap">
                        <canvas id="monthlyTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Revenue by Module Doughnut --}}
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#ec4899"><i class="fas fa-chart-pie fa-xs"></i></div>
                        <h5>Revenue by Module</h5>
                    </div>
                    <div class="chart-wrap" style="height:300px;">
                        <canvas id="revenueModuleChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════ ROW 5: DATA TABLES ══════════════ --}}
    <div class="row g-4 mb-4">

        {{-- Revenue by Module Table --}}
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#ec4899"><i class="fas fa-layer-group fa-xs"></i></div>
                        <h5>Revenue Breakdown by Module</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small data-table mb-0" id="revenueModuleTable">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Module</th>
                                    <th class="text-end">Amount ({{ $currencySymbol }})</th>
                                    <th class="text-end">% of Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $totalRev = $revenueByModule->sum('total') ?: 1; @endphp
                                @forelse($revenueByModule as $i => $mod)
                                <tr>
                                    <td class="text-muted">{{ $i + 1 }}</td>
                                    <td>
                                        <i class="fas fa-circle me-1" style="font-size:.5rem; color:hsl({{ ($i * 47) % 360 }},70%,55%)"></i>
                                        <span class="fw-semibold">{{ ucfirst($mod->module ?? $mod['module'] ?? 'N/A') }}</span>
                                    </td>
                                    <td class="text-end fw-bold text-success">{{ number_format($mod->total ?? $mod['total'] ?? 0,2) }}</td>
                                    <td class="text-end">
                                        @php $pct = round((($mod->total ?? $mod['total'] ?? 0) / $totalRev) * 100,1); @endphp
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <div class="progress flex-grow-1" style="height:6px; max-width:80px;">
                                                <div class="progress-bar" style="width:{{ $pct }}%; background:hsl({{ ($i * 47) % 360 }},70%,55%)"></div>
                                            </div>
                                            <span class="badge-pct" style="background:hsl({{ ($i * 47) % 360 }},70%,92%); color:hsl({{ ($i * 47) % 360 }},70%,35%)">{{ $pct }}%</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No data</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="2" class="fw-bold">TOTAL</th>
                                    <th class="text-end fw-bold text-success">{{ $currencySymbol }} {{ number_format($revenueByModule->sum('total'),2) }}</th>
                                    <th class="text-end fw-bold">100%</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Monthly Trend Table --}}
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#3b82f6"><i class="fas fa-calendar-alt fa-xs"></i></div>
                        <h5>Monthly Financial Trend</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small data-table mb-0" id="monthlyTrendTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Month</th>
                                    <th class="text-end">Revenue</th>
                                    <th class="text-end">Expense</th>
                                    <th class="text-end">Net Income</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($monthlyTrend as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['month'] ?? '' }}</td>
                                    <td class="text-end text-success">{{ number_format($row['revenue'] ?? 0,2) }}</td>
                                    <td class="text-end text-danger">{{ number_format($row['expense'] ?? 0,2) }}</td>
                                    <td class="text-end fw-bold {{ ($row['net'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ ($row['net'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($row['net'] ?? 0,2) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th>Total</th>
                                    <th class="text-end text-success">{{ number_format(collect($monthlyTrend)->sum('revenue'),2) }}</th>
                                    <th class="text-end text-danger">{{ number_format(collect($monthlyTrend)->sum('expense'),2) }}</th>
                                    <th class="text-end fw-bold {{ collect($monthlyTrend)->sum('net') >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format(collect($monthlyTrend)->sum('net'),2) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════════ ROW 6: DAILY TREND (Last 7 days) ══════════════ --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="section-header">
                        <div class="icon-badge" style="background:#06b6d4"><i class="fas fa-calendar-week fa-xs"></i></div>
                        <h5>Recent Daily Revenue Trend</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small data-table mb-0" id="dailyTrendTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th class="text-end">Daily Revenue ({{ $currencySymbol }})</th>
                                    <th class="text-end">Trend</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $dailyArr = $dailyTrend->take(7)->values(); $maxDaily = $dailyArr->max('revenue') ?: 1; @endphp
                                @forelse($dailyArr as $i => $d)
                                <tr>
                                    <td class="fw-semibold">
                                        <i class="fas fa-calendar-day text-muted me-1"></i>
                                        {{ \Carbon\Carbon::parse($d->date ?? $d['date'])->format('D, d M Y') }}
                                    </td>
                                    <td class="text-end fw-bold text-success">{{ number_format($d->revenue ?? $d['revenue'] ?? 0,2) }}</td>
                                    <td class="text-end" style="min-width:150px">
                                        @php $pct = round((($d->revenue ?? $d['revenue'] ?? 0) / $maxDaily)*100); @endphp
                                        <div class="progress" style="height:8px; border-radius:4px;">
                                            <div class="progress-bar bg-info" style="width:{{ $pct }}%"></div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No daily data available</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>{{-- end container-fluid --}}

{{-- ══════════════ PRINT FOOTER ══════════════ --}}
<div id="printFooter" class="container py-4 mt-5">
    <hr>
    <div class="row text-center">
        <div class="col-4">
            <div style="border-top:1px solid #000; padding-top:6px; margin-top:60px; font-size:.8rem">Prepared By</div>
        </div>
        <div class="col-4">
            <div style="border-top:1px solid #000; padding-top:6px; margin-top:60px; font-size:.8rem">Finance Manager</div>
        </div>
        <div class="col-4">
            <div style="border-top:1px solid #000; padding-top:6px; margin-top:60px; font-size:.8rem">Chief Executive Officer</div>
        </div>
    </div>
    <p class="text-center text-muted small mt-3">Generated by Hospital Management System &copy; {{ date('Y') }}</p>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── Chart.js Global Defaults ──────────────────────────────────────────────────
Chart.defaults.font.family = "'Inter','Segoe UI',sans-serif";
Chart.defaults.plugins.legend.labels.boxWidth = 12;
Chart.defaults.plugins.legend.labels.padding = 16;

// ── Monthly Trend Data ────────────────────────────────────────────────────────
const monthlyLabels  = @json(collect($monthlyTrend)->pluck('month'));
const monthlyRevenue = @json(collect($monthlyTrend)->pluck('revenue'));
const monthlyExpense = @json(collect($monthlyTrend)->pluck('expense'));
const monthlyNet     = @json(collect($monthlyTrend)->pluck('net'));

// ── Revenue by Module ─────────────────────────────────────────────────────────
const moduleLabels = @json($revenueByModule->pluck('module'));
const moduleTotals = @json($revenueByModule->pluck('total'));

// ── Colour Palette ────────────────────────────────────────────────────────────
const PALETTE = [
    '#3b82f6','#ef4444','#10b981','#7c3aed','#f59e0b',
    '#06b6d4','#ec4899','#14b8a6','#f97316','#8b5cf6',
    '#84cc16','#0ea5e9'
];

// ── Currency Symbol ───────────────────────────────────────────────────────────
const CURRENCY_SYMBOL = @json($currencySymbol);

// ── Chart 1: Monthly Bar+Line Combo ───────────────────────────────────────────
(function(){
    const ctx = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(ctx, {
        data: {
            labels: monthlyLabels,
            datasets: [
                {
                    type: 'bar',
                    label: 'Revenue',
                    data: monthlyRevenue,
                    backgroundColor: 'rgba(59,130,246,.75)',
                    borderRadius: 6,
                    borderSkipped: false,
                    order: 2
                },
                {
                    type: 'bar',
                    label: 'Expense',
                    data: monthlyExpense,
                    backgroundColor: 'rgba(239,68,68,.7)',
                    borderRadius: 6,
                    borderSkipped: false,
                    order: 2
                },
                {
                    type: 'line',
                    label: 'Net Income',
                    data: monthlyNet,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16,185,129,.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#10b981',
                    fill: true,
                    tension: .4,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.dataset.label}: ${CURRENCY_SYMBOL} ${ctx.parsed.y.toLocaleString()}`
                    }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => CURRENCY_SYMBOL + ' ' + (v/1000).toFixed(0) + 'k' }
                }
            }
        }
    });
})();

// ── Chart 2: Revenue by Module Doughnut ──────────────────────────────────────
(function(){
    const ctx = document.getElementById('revenueModuleChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: moduleLabels,
            datasets: [{
                data: moduleTotals,
                backgroundColor: PALETTE,
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { padding: 12 } },
                tooltip: {
                    callbacks: {
                        label: ctx => ` ${ctx.label}: ${CURRENCY_SYMBOL} ${ctx.parsed.toLocaleString()}`
                    }
                }
            }
        }
    });
})();

// ── CSV Export ────────────────────────────────────────────────────────────────
function exportTableToCSV(filename) {
    const tables = document.querySelectorAll('table[id]');
    let csv = [];
    tables.forEach(table => {
        csv.push('## ' + (table.id || 'Table'));
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            const cols = [...row.querySelectorAll('th,td')];
            csv.push(cols.map(c => '"' + c.innerText.trim().replace(/"/g,'""') + '"').join(','));
        });
        csv.push('');
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = filename; a.click();
    URL.revokeObjectURL(url);
}
</script>
@endpush
