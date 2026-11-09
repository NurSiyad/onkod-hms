@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('hrm.reports.payroll', ['month' => $month, 'year' => $year]) }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Summary Report
            </a>
            <h2 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-file-lines text-danger me-2"></i>
                Detailed Payroll Report &mdash; {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}
            </h2>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="fa-solid fa-print me-1"></i> Print Report
        </button>
    </div>

    {{-- Filters --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <form action="{{ route('hrm.reports.payroll.detailed') }}" method="GET" class="row g-3 align-items-end">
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
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrows-spin me-1"></i> Generate</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary Totals --}}
    <div class="row g-3 mb-4">
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3">
                <h6 class="text-primary fw-bold mb-1">${{ number_format($summary['total_gross'], 2) }}</h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Total Gross</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3">
                <h6 class="text-success fw-bold mb-1">${{ number_format($summary['total_net'], 2) }}</h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Total Net</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3">
                <h6 class="text-info fw-bold mb-1">${{ number_format($summary['total_allowances'] + $summary['total_overtime'], 2) }}</h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Total Allowances + OT</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3">
                <h6 class="text-danger fw-bold mb-1">
                    ${{ number_format($summary['total_tax'] + $summary['total_nssf'] + $summary['total_nhif'] + $summary['total_advance'] + $summary['total_other_ded'], 2) }}
                </h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Total Deductions</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3 border-bottom border-success border-3">
                <h6 class="text-success fw-bold mb-1">{{ $summary['paid_count'] }} slips</h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Paid</p>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm rounded-3 bg-white text-center py-3 border-bottom border-warning border-3">
                <h6 class="text-warning fw-bold mb-1">{{ $summary['unpaid_count'] }} slips</h6>
                <p class="text-muted mb-0 x-small fw-semibold" style="font-size:11px">Pending</p>
            </div>
        </div>
    </div>

    {{-- Detailed Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-table me-2 text-danger"></i>Itemized Earnings & Deductions</h6>
            <span class="badge bg-secondary">{{ $payrolls->count() }} records</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-sm datatable" style="font-size:13px">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" rowspan="2" style="vertical-align:middle">Staff</th>
                            <th class="text-center border-start border-primary border-2 text-primary" colspan="4">Earnings</th>
                            <th class="text-center border-start border-danger border-2 text-danger" colspan="5">Deductions</th>
                            <th class="text-center border-start border-success border-2 text-success" rowspan="2" style="vertical-align:middle">Net Pay</th>
                            <th class="text-center pe-3" rowspan="2" style="vertical-align:middle">Status</th>
                        </tr>
                        <tr>
                            {{-- Earnings sub-headers --}}
                            <th class="border-start border-primary border-2 text-muted small fw-semibold" style="font-size:11px">Basic</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">Allowances</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">Overtime</th>
                            <th class="text-muted small fw-semibold fw-bold">Gross</th>
                            {{-- Deductions sub-headers --}}
                            <th class="border-start border-danger border-2 text-muted small fw-semibold" style="font-size:11px">Tax</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">NSSF</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">NHIF</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">Advance</th>
                            <th class="text-muted small fw-semibold" style="font-size:11px">Other</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payrolls as $pay)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-dark small">{{ $pay->staff?->first_name }} {{ $pay->staff?->last_name }}</div>
                                <div class="text-muted" style="font-size:11px">{{ $pay->staff?->department?->name ?? 'N/A' }}</div>
                            </td>
                            {{-- Earnings --}}
                            <td class="border-start border-primary border-2">${{ number_format($pay->basic_salary, 2) }}</td>
                            <td>${{ number_format($pay->allowances, 2) }}</td>
                            <td>
                                @if($pay->overtime_pay > 0)
                                    <span class="text-info">${{ number_format($pay->overtime_pay, 2) }}</span>
                                    <br><small class="text-muted">{{ $pay->overtime_hours }}h @ ${{ number_format($pay->overtime_rate, 2) }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="fw-bold text-primary">${{ number_format($pay->gross_salary, 2) }}</td>
                            {{-- Deductions --}}
                            <td class="border-start border-danger border-2 text-danger">
                                {{ $pay->tax_deduction > 0 ? '-$'.number_format($pay->tax_deduction, 2) : '—' }}
                            </td>
                            <td class="text-danger">
                                {{ $pay->nssf_deduction > 0 ? '-$'.number_format($pay->nssf_deduction, 2) : '—' }}
                            </td>
                            <td class="text-danger">
                                {{ $pay->nhif_deduction > 0 ? '-$'.number_format($pay->nhif_deduction, 2) : '—' }}
                            </td>
                            <td class="text-danger">
                                {{ $pay->advance_deduction > 0 ? '-$'.number_format($pay->advance_deduction, 2) : '—' }}
                            </td>
                            <td class="text-danger">
                                {{ $pay->other_deductions > 0 ? '-$'.number_format($pay->other_deductions, 2) : '—' }}
                            </td>
                            {{-- Net --}}
                            <td class="border-start border-success border-2 fw-bold text-success">${{ number_format($pay->net_salary, 2) }}</td>
                            <td class="pe-3">
                                @if($pay->status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                    @if($pay->paid_at)
                                        <br><small class="text-muted" style="font-size:10px">{{ \Carbon\Carbon::parse($pay->paid_at)->format('d M Y') }}</small>
                                    @endif
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">No payroll data found for this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($payrolls->count() > 0)
                    <tfoot class="table-dark">
                        <tr>
                            <td class="ps-3 fw-bold">TOTALS</td>
                            <td class="border-start border-primary border-2 fw-bold">${{ number_format($summary['total_basic'], 2) }}</td>
                            <td class="fw-bold">${{ number_format($summary['total_allowances'], 2) }}</td>
                            <td class="fw-bold">${{ number_format($summary['total_overtime'], 2) }}</td>
                            <td class="fw-bold text-info">${{ number_format($summary['total_gross'], 2) }}</td>
                            <td class="border-start border-danger border-2 fw-bold text-danger">${{ number_format($summary['total_tax'], 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($summary['total_nssf'], 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($summary['total_nhif'], 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($summary['total_advance'], 2) }}</td>
                            <td class="fw-bold text-danger">${{ number_format($summary['total_other_ded'], 2) }}</td>
                            <td class="border-start border-success border-2 fw-bold text-success">${{ number_format($summary['total_net'], 2) }}</td>
                            <td class="pe-3"></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<style>
    @media print {
        .btn, form, .card-header .badge { display: none !important; }
        .card { border: 1px solid #dee2e6 !important; }
    }
</style>
@endpush
@endsection
