@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="fw-bold text-dark"><i class="fa-solid fa-chart-pie text-danger me-2"></i> Financial Performance Dashboard</h2>
            <p class="text-muted mb-0">Real-time overview of hospital revenues, cash flow, collections, and expense allocations — <span class="text-danger fw-semibold">{{ now()->format('l, F j, Y') }}</span>.</p>
        </div>
    </div>

    <!-- Stat Cards Row 1 -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-success border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Cumulative Income</p>
                            <h3 class="fw-bold mb-0 text-success">${{ number_format($totalIncome, 2) }}</h3>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-circle-arrow-down fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small">Total paid/partial receipts</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-danger border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Cumulative Expenses</p>
                            <h3 class="fw-bold mb-0 text-danger">${{ number_format($totalExpenses, 2) }}</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-circle-arrow-up fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3 text-muted small">
                        <span>This Month: <strong>${{ number_format($monthlyExpenses, 2) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-primary border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Cumulative Net Profit</p>
                            <h3 class="fw-bold mb-0 text-primary">${{ number_format($netProfit, 2) }}</h3>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-scale-balanced fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="small fw-semibold text-{{ $netProfit >= 0 ? 'success' : 'danger' }}">
                            <i class="fa-solid fa-circle-info me-1"></i> Net Operating Margin
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card shadow-sm border-0 h-100 rounded-3 border-start border-warning border-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted mb-1 text-uppercase fw-semibold" style="font-size:0.78rem;">Today's Collections</p>
                            <h3 class="fw-bold mb-0 text-warning">${{ number_format($todayRevenue, 2) }}</h3>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;">
                            <i class="fa-solid fa-calendar-day fs-4"></i>
                        </div>
                    </div>
                    <div class="mt-3 text-muted small">
                        <span>This Month: <strong>${{ number_format($monthlyRevenue, 2) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Cards Row 2 -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-wallet fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Cash Liquidity</p>
                        <h5 class="fw-bold mb-0 text-dark">${{ number_format($cashBalance, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-building-columns fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Bank Liquidity</p>
                        <h5 class="fw-bold mb-0 text-dark">${{ number_format($bankBalance, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="fa-solid fa-triangle-exclamation fs-5"></i></div>
                    <div>
                        <p class="mb-0 text-muted small">Total Outstanding Bills</p>
                        <h5 class="fw-bold mb-0 text-dark">${{ number_format($outstanding, 2) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Bills Table -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt text-danger me-2"></i> Recent Inflow Transactions (Invoices)</h5>
            <a href="{{ route('finance.income') }}" class="btn btn-sm btn-outline-secondary">View Income Report</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Invoice No.</th>
                            <th>Patient</th>
                            <th>Amount</th>
                            <th>Discount</th>
                            <th>Total</th>
                            <th>Paid Amount</th>
                            <th>Payment Status</th>
                            <th class="pe-4 text-end">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBills as $bill)
                        <tr>
                            <td class="ps-4 fw-semibold text-primary">{{ $bill->bill_number }}</td>
                            <td>
                                @if($bill->patient)
                                    <span class="fw-semibold">{{ $bill->patient->full_name }}</span><br>
                                    <small class="text-muted">PT-{{ str_pad($bill->patient->id, 6, '0', STR_PAD_LEFT) }}</small>
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                            <td>${{ number_format($bill->amount, 2) }}</td>
                            <td class="text-success">-${{ number_format($bill->discount, 2) }}</td>
                            <td class="fw-bold">${{ number_format($bill->total, 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($bill->paid_amount, 2) }}</td>
                            <td>
                                @if($bill->payment_status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                @elseif($bill->payment_status === 'partial')
                                    <span class="badge bg-info text-dark">Partial</span>
                                @else
                                    <span class="badge bg-danger">Unpaid</span>
                                @endif
                            </td>
                            <td class="pe-4 text-end text-muted small">{{ $bill->updated_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No recent bills found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Expense Transactions Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-arrow-trend-down text-warning me-2"></i> Recent Expense Transactions</h5>
            <a href="{{ route('finance.expense') }}" class="btn btn-sm btn-outline-secondary">View Expense Report</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Title</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Account</th>
                            <th>Recorded By</th>
                            <th class="pe-4 text-end">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentExpenses as $expense)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $expense->title }}</td>
                            <td class="text-muted small">{{ $expense->description ? Str::limit($expense->description, 40) : '—' }}</td>
                            <td class="fw-bold text-danger">${{ number_format($expense->amount, 2) }}</td>
                            <td class="text-muted small">{{ $expense->account ? $expense->account->name : '—' }}</td>
                            <td class="text-muted small">{{ $expense->user ? $expense->user->name : '—' }}</td>
                            <td class="pe-4 text-end text-muted small">{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No recent expenses found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
