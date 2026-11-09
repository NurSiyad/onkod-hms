@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Executive Financial Summary
                </h2>
                <p class="text-muted mb-0">High-level financial performance scorecard for executives and hospital board members.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.summary') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ $from }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ $to }}">
                </div>
                <div class="col-md-4 d-flex">
                    <button type="submit" class="btn btn-danger w-100 me-2">Generate Summary</button>
                    <a href="{{ route('finance.reports.summary') }}" class="btn btn-light border w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Print Header -->
    <div class="d-none d-print-block mb-4">
        <div class="text-center">
            <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
            <h5 class="text-muted mb-2">Executive Analytics Dashboard</h5>
            <h4 class="fw-bold text-dark mt-3 mb-1">FINANCIAL EXECUTIVE SUMMARY</h4>
            <p class="text-muted small">Period: <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
            <hr style="border-top: 2px solid #333;">
        </div>
    </div>

    <!-- Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">Total Revenues</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary" style="width:36px;height:36px">
                            <i class="fa-solid fa-coins"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-primary">${{ number_format($data['revenue'], 2) }}</h3>
                    <p class="text-muted small mb-0">Total credit items posted</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">Total Expenses</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger bg-opacity-10 text-danger" style="width:36px;height:36px">
                            <i class="fa-solid fa-arrow-down-long"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger">${{ number_format($data['expense'], 2) }}</h3>
                    <p class="text-muted small mb-0">Total debit items posted</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">Net Income</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }} bg-opacity-10 text-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }}" style="width:36px;height:36px">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }}">${{ number_format($data['net_income'], 2) }}</h3>
                    <p class="text-muted small mb-0">Surplus / (Deficit) Margin</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">Cash Flow</span>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info" style="width:36px;height:36px">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-info">${{ number_format($data['operating_cash_flow'], 2) }}</h3>
                    <p class="text-muted small mb-0">Operating flow activity</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Analysis Sections -->
    <div class="row g-4">
        <!-- Key Performance Indicators -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-gauge-high text-danger me-2"></i>Key Financial Indicators (KPIs)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">KPI Name</th>
                                    <th>Indicator Purpose</th>
                                    <th class="text-end pe-3">Current Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($data['kpis'] as $kpi)
                                <tr>
                                    <td class="ps-3 fw-bold text-dark">{{ $kpi['name'] }}</td>
                                    <td class="small text-muted">{{ $kpi['description'] }}</td>
                                    <td class="text-end fw-bold pe-3">
                                        @if(strpos($kpi['name'], 'Margin') !== false || strpos($kpi['name'], 'Ratio') !== false)
                                            @if(is_numeric($kpi['value']))
                                                {{ number_format($kpi['value'], 2) }}%
                                            @else
                                                {{ $kpi['value'] }}
                                            @endif
                                        @else
                                            @if(is_numeric($kpi['value']))
                                                ${{ number_format($kpi['value'], 2) }}
                                            @else
                                                {{ $kpi['value'] }}
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Summary Stats -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Module Coverage</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <span class="fw-semibold text-dark d-block">Active Cost Centers</span>
                                <span class="text-muted small">Departmental expense segments</span>
                            </div>
                            <span class="badge bg-primary rounded-pill">{{ $data['cost_centers_count'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <span class="fw-semibold text-dark d-block">Configured Budgets</span>
                                <span class="text-muted small">Active fiscal budget plans</span>
                            </div>
                            <span class="badge bg-success rounded-pill">{{ $data['active_budgets_count'] }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <span class="fw-semibold text-dark d-block">Accounting System</span>
                                <span class="text-muted small">Base ledger interface</span>
                            </div>
                            <span class="badge bg-dark rounded-pill">Double-Entry</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Print Footer -->
    <div class="d-none d-print-block mt-5 pt-4">
        <div class="row text-center small text-muted">
            <div class="col-4">
                <hr class="mx-4">
                <p class="mb-0">Prepared By</p>
                <p class="fw-bold">{{ auth()->user()->name }}</p>
            </div>
            <div class="col-4">
                <p class="mt-3">Report Run Date: {{ date('d M Y H:i:s') }}</p>
            </div>
            <div class="col-4">
                <hr class="mx-4">
                <p class="mb-0">Authorized Signature</p>
                <p class="fw-bold">Chief Financial Officer</p>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .no-print {
        display: none !important;
    }
    .card {
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
@endsection
