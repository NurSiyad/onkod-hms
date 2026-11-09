@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark"><i class="fa-solid fa-money-check-dollar text-danger me-2"></i> Payroll Management</h2>
        <a href="{{ route('payroll.generate') }}" class="btn btn-danger-custom shadow-sm">
            <i class="fa-solid fa-plus me-1"></i> Generate Payroll
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('payroll.index') }}" method="GET" class="row g-3 align-items-end">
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
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-3 mb-4">
        <div class="col-lg col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100 p-3 text-center border-bottom border-primary border-3">
                <p class="text-muted mb-1 small fw-semibold text-uppercase" style="font-size:0.75rem;">Total Gross Payroll</p>
                <h4 class="fw-bold mb-0 text-primary">${{ number_format($stats['total_gross'], 2) }}</h4>
            </div>
        </div>
        <div class="col-lg col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100 p-3 text-center border-bottom border-success border-3">
                <p class="text-muted mb-1 small fw-semibold text-uppercase" style="font-size:0.75rem;">Total Net Payroll</p>
                <h4 class="fw-bold mb-0 text-success">${{ number_format($stats['total_net'], 2) }}</h4>
            </div>
        </div>
        <div class="col-lg col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100 p-3 border-bottom border-info border-3">
                <p class="text-muted mb-1 small fw-semibold text-uppercase" style="font-size:0.75rem;">Paid Pay Slips</p>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="badge bg-info bg-opacity-10 text-info fw-bold px-2 py-1" style="font-size:0.82rem;">{{ $stats['total_paid'] }} Slips</span>
                    <h4 class="fw-bold mb-0 text-success">${{ number_format($stats['paid_amount'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-lg col-md-6 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100 p-3 border-bottom border-purple border-3" style="border-bottom-color: #6f42c1 !important;">
                <p class="text-muted mb-1 small fw-semibold text-uppercase" style="font-size:0.75rem;">Partial Pay Slips</p>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="badge bg-purple bg-opacity-10 text-purple fw-bold px-2 py-1" style="background-color: #f3ebf9; color: #6f42c1; font-size:0.82rem;">{{ $stats['total_partial'] }} Slips</span>
                    <h4 class="fw-bold mb-0" style="color: #6f42c1;">${{ number_format($stats['partial_amount'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-lg col-md-6 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100 p-3 border-bottom border-warning border-3">
                <p class="text-muted mb-1 small fw-semibold text-uppercase" style="font-size:0.75rem;">Unprocessed Slips</p>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="badge bg-warning bg-opacity-15 text-dark fw-bold px-2 py-1" style="font-size:0.82rem;">{{ $stats['total_unprocessed'] }} Slips</span>
                    <h4 class="fw-bold mb-0 text-danger">${{ number_format($stats['pending_amount'], 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <!-- Payroll Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 datatable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Staff Member</th>
                            <th>Department</th>
                            <th>Basic Salary</th>
                            <th>Gross Salary</th>
                            <th>Net Salary</th>
                            <th>Status</th>
                            @if(auth()->user()->canShowAnyAction('payroll.edit', 'payroll.delete', 'payroll.pay'))
                            <th class="text-end pe-4">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payrolls as $payroll)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark">{{ $payroll->staff->first_name }} {{ $payroll->staff->last_name }}</div>
                                <div class="text-muted small">{{ $payroll->staff->designation }}</div>
                            </td>
                            <td>{{ $payroll->staff->department->name ?? 'N/A' }}</td>
                            <td>${{ number_format($payroll->basic_salary, 2) }}</td>
                            <td class="fw-semibold">${{ number_format($payroll->gross_salary, 2) }}</td>
                            <td class="fw-bold text-success">${{ number_format($payroll->net_salary, 2) }}</td>
                            <td>
                                @if($payroll->status === 'paid')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Paid</span>
                                @elseif((float)$payroll->paid_amount > 0)
                                    <span class="badge text-white" style="background-color: #6f42c1;"><i class="fa-solid fa-hourglass-half me-1"></i>Partial</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Unpaid</span>
                                @endif
                            </td>
                            @if(auth()->user()->canShowAnyAction('payroll.edit', 'payroll.delete', 'payroll.pay'))
                            <td class="text-end pe-4">
                                @if(auth()->user()->canShowAction('payroll.edit'))
                                <a href="{{ route('payroll.show', $payroll) }}" class="btn btn-sm btn-light border text-primary" title="View Payslip"><i class="fa-solid fa-eye"></i> View</a>
                                <a href="{{ route('payroll.edit', $payroll) }}" class="btn btn-sm btn-light border text-warning ms-1" title="Edit Payroll"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canShowAnyAction('payroll.edit', 'payroll.delete', 'payroll.pay') ? 7 : 6 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-money-check fs-1 text-light mb-3 d-block"></i>
                                No payroll logs found for this period. Click "Generate Payroll" to calculate.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
