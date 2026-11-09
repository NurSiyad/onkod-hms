@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-file-invoice text-danger me-2"></i> HR Payroll Summary Report</h2>
        <a href="{{ route('hrm.reports.payroll.detailed', ['month' => $month, 'year' => $year]) }}" class="btn btn-outline-primary">
            <i class="fa-solid fa-table-list me-1"></i> View Detailed Report
        </a>
    </div>

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('hrm.reports.payroll') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="month" class="form-label fw-semibold text-muted small">Month</label>
                    <select name="month" id="month" class="form-select">
                        @foreach($months as $m)
                            <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                                {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="year" class="form-label fw-semibold text-muted small">Year</label>
                    <select name="year" id="year" class="form-select">
                        @for($y = date('Y') + 2; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-spin me-1"></i> Generate Report</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-primary border-3">
                <h5 class="text-primary fw-bold mb-1">${{ number_format($totalGross, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Gross Payroll Total</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white py-3 border-bottom border-success border-3">
                <h5 class="text-success fw-bold mb-1">${{ number_format($totalNet, 2) }}</h5>
                <p class="text-muted mb-0 small fw-semibold">Net Disbursed Total</p>
            </div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Basic Salary</th>
                            <th>Allowances</th>
                            <th>Overtime</th>
                            <th>Deductions</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            <th class="pe-4">Paid At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payrolls as $pay)
                        @php
                            $deductions = $pay->tax_deduction + $pay->nssf_deduction + $pay->nhif_deduction + $pay->advance_deduction + $pay->other_deductions;
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $pay->staff->first_name }} {{ $pay->staff->last_name }}</div>
                                <div class="text-muted small">{{ $pay->staff->designation }}</div>
                            </td>
                            <td>${{ number_format($pay->basic_salary, 2) }}</td>
                            <td>${{ number_format($pay->allowances, 2) }}</td>
                            <td>${{ number_format($pay->overtime_pay, 2) }}</td>
                            <td class="text-danger">-${{ number_format($deductions, 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($pay->net_salary, 2) }}</td>
                            <td>
                                @if($pay->status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                @else
                                    <span class="badge bg-warning text-dark">Unpaid</span>
                                @endif
                            </td>
                            <td class="pe-4 text-muted small">
                                {{ $pay->paid_at ? \Carbon\Carbon::parse($pay->paid_at)->format('d M Y') : 'Pending' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No payroll data found for this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
