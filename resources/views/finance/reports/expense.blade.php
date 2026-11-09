@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt text-danger me-2"></i> Expense Report</h2>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('finance.expense') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="from" class="form-label fw-semibold text-muted small">From Date</label>
                    <input type="date" name="from" id="from" class="form-control" value="{{ (!empty($is_all) || $from === '1970-01-01') ? '' : $from }}">
                </div>
                <div class="col-md-4">
                    <label for="to" class="form-label fw-semibold text-muted small">To Date</label>
                    <input type="date" name="to" id="to" class="form-control" value="{{ (!empty($is_all) || $to === '2099-12-31') ? '' : $to }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                    <a href="{{ route('finance.expense', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.expense') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-danger border-3">
                <h5 class="text-danger fw-bold mb-1">${{ number_format($totalExpenses, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Total Expenditures</p>
            </div>
        </div>
    </div>

    <!-- Expense Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Expense Date</th>
                            <th>Expense Title</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Payment Account</th>
                            <th>Amount</th>
                            <th class="pe-4 text-end">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $exp)
                        @php
                            $expLedgerUrl = !empty($exp->account_id) ? route('finance.reports.account_ledger', ['account_id' => $exp->account_id, 'from' => $from, 'to' => $to]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($exp->account_id))
                            ondblclick="window.location.href='{{ $expLedgerUrl }}';"
                            title="Double-click to view ledger for {{ $exp->account->name ?? 'account' }}"
                            style="cursor: pointer;"
                            @endif>
                            <td class="ps-4 fw-semibold text-primary">{{ \Carbon\Carbon::parse($exp->expense_date)->format('d M Y') }}</td>
                            <td class="fw-semibold">{{ $exp->title ?? '—' }}</td>
                            <td>{{ $exp->description }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $exp->category ?? 'General' }}</span></td>
                            <td>
                                @if(!empty($exp->account_id))
                                    <a href="{{ $expLedgerUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $exp->account->name }}</a>
                                @else
                                    {{ $exp->account->name ?? 'N/A' }}
                                @endif
                            </td>
                            <td class="fw-bold text-danger">${{ number_format($exp->amount, 2) }}</td>
                            <td class="pe-4 text-end text-muted small">{{ $exp->user->name ?? 'N/A' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No expenses recorded for the selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
