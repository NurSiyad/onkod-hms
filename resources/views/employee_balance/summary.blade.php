@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    {{-- Print Letterhead Header (Print Only) --}}
    <div class="d-none d-print-block mb-4">
        @php
            $subParts = ['Accounts Payable – Outstanding Employee / Payroll Balances'];
            if (!empty($dateFrom) || !empty($dateTo)) {
                $subParts[] = 'Period: ' . ($dateFrom ?: 'All') . ' to ' . ($dateTo ?: 'All');
            }
            if (!empty($search)) {
                $subParts[] = 'Search: "' . $search . '"';
            }
        @endphp
        @include('partials.print_header', [
            'title'      => 'EMPLOYEE BALANCE SUMMARY',
            'subtitle'   => implode(' | ', $subParts),
            'reportDate' => now()->format('F d, Y  H:i')
        ])
    </div>

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <h2 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-user-tie text-danger me-2"></i>Employee Balance Summary
            </h2>
            <p class="text-muted mb-0 small">Accounts Payable &mdash; Outstanding Employee / Payroll Balances</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-danger btn-sm" onclick="printReport()">
                <i class="fa-solid fa-print me-1"></i>Print
            </button>
            <button class="btn btn-outline-success btn-sm" onclick="exportExcel()">
                <i class="fa-solid fa-file-excel me-1"></i>Excel
            </button>
            <button class="btn btn-danger btn-sm" onclick="exportPdf()">
                <i class="fa-solid fa-file-pdf me-1"></i>PDF
            </button>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('employee.balance.summary') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Search Employee</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search ID, name, designation or phone…" value="{{ $search ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string)$departmentId === (string)$dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Period From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm"
                           value="{{ $dateFrom ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Period To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm"
                           value="{{ $dateTo ?? '' }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-danger btn-sm px-3">
                        <i class="fa-solid fa-filter me-1"></i>Filter
                    </button>
                    <a href="{{ route('employee.balance.summary') }}" class="btn btn-outline-secondary btn-sm px-3">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="row g-3 mb-4 balance-summary-kpi-row">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body text-center py-3">
                    <div class="mb-1">
                        <i class="fa-solid fa-users fa-lg text-primary"></i>
                    </div>
                    <h4 class="fw-bold text-primary mb-0">{{ number_format($totals['employee_count']) }}</h4>
                    <p class="text-muted small mb-0">Total Staff</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body text-center py-3">
                    <div class="mb-1">
                        <i class="fa-solid fa-file-invoice-dollar fa-lg text-warning"></i>
                    </div>
                    <h4 class="fw-bold text-warning mb-0">${{ number_format($totals['total_net_salary'], 2) }}</h4>
                    <p class="text-muted small mb-0">Total Net Salary</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body text-center py-3">
                    <div class="mb-1">
                        <i class="fa-solid fa-circle-check fa-lg text-success"></i>
                    </div>
                    <h4 class="fw-bold text-success mb-0">${{ number_format($totals['total_paid'], 2) }}</h4>
                    <p class="text-muted small mb-0">Total Salary Paid</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-bottom border-danger border-3">
                <div class="card-body text-center py-3">
                    <div class="mb-1">
                        <i class="fa-solid fa-hand-holding-dollar fa-lg text-danger"></i>
                    </div>
                    <h4 class="fw-bold text-danger mb-0">${{ number_format($totals['total_outstanding'], 2) }}</h4>
                    <p class="text-muted small mb-0">Total Outstanding Payable</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Info tip --}}
    <div class="alert alert-info alert-sm d-flex align-items-center py-2 mb-3 border-0 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i>
        <span class="small">Double-click any row to view the complete payroll &amp; staff payment ledger for that employee.</span>
    </div>

    {{-- Report Table --}}
    <div class="card shadow-sm border-0 rounded-3" id="printable-area">
        <div class="card-header bg-white border-bottom pt-3 pb-2 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-table text-danger me-2"></i>Employee Payroll Balances
            </h5>
            <span class="badge bg-danger rounded-pill">{{ $employees->count() }} employees</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="employeeBalanceTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-muted small">#</th>
                            <th class="text-muted small">Staff ID</th>
                            <th class="text-muted small">Employee Name</th>
                            <th class="text-muted small">Department</th>
                            <th class="text-muted small">Designation</th>
                            <th class="text-muted small text-end">Basic Salary</th>
                            <th class="text-muted small text-end">Total Net Salary</th>
                            <th class="text-muted small text-end">Total Paid</th>
                            <th class="text-muted small text-end pe-4">Current Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $index => $emp)
                        <tr class="employee-row" style="cursor:pointer;"
                            data-staff-id="{{ $emp->id }}"
                            data-detail-url="{{ route('employee.balance.detail', array_filter(['staffId' => $emp->id, 'date_from' => $dateFrom, 'date_to' => $dateTo], fn($v) => !is_null($v) && $v !== '')) }}"
                            title="Double-click to view full employee ledger">
                            <td class="ps-4 text-muted small">{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border">
                                    EMP-{{ str_pad($emp->id, 4, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">
                                    {{ $emp->first_name }} {{ $emp->last_name }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $emp->department_name ?? '—' }}</td>
                            <td class="text-muted small">{{ $emp->designation ?? '—' }}</td>
                            <td class="text-end text-muted">${{ number_format($emp->basic_salary, 2) }}</td>
                            <td class="text-end text-muted">${{ number_format($emp->total_net_salary, 2) }}</td>
                            <td class="text-end text-success">${{ number_format($emp->total_paid, 2) }}</td>
                            <td class="text-end pe-4">
                                @if($emp->outstanding > 0)
                                    <span class="fw-bold text-danger">${{ number_format($emp->outstanding, 2) }}</span>
                                @elseif($emp->outstanding < 0)
                                    <span class="fw-bold text-info">${{ number_format(abs($emp->outstanding), 2) }} (CR)</span>
                                @else
                                    <span class="fw-bold text-success">$0.00</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block text-muted opacity-50"></i>
                                No employee balance records found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($employees->count() > 0)
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="5" class="ps-4 text-muted">
                                Total – {{ $totals['employee_count'] }} Employee(s)
                            </td>
                            <td class="text-end text-muted">—</td>
                            <td class="text-end text-muted">${{ number_format($totals['total_net_salary'], 2) }}</td>
                            <td class="text-end text-success">${{ number_format($totals['total_paid'], 2) }}</td>
                            <td class="text-end pe-4 text-danger">${{ number_format($totals['total_outstanding'], 2) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- Print Footer (Print Only) --}}
    <div class="d-none d-print-block">
        @include('partials.print_footer')
    </div>

</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {

    var table = $('#employeeBalanceTable').DataTable({
        responsive: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[8, 'desc']],
        columnDefs: [
            { orderable: false, targets: [0] },
            { targets: [5, 6, 7, 8], className: 'dt-right' },
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search…',
            lengthMenu: 'Show _MENU_ employees',
        },
        dom: 'lrtip',
    });

    // ── Double-click drill-down ──────────────────────────────────────────
    $('#employeeBalanceTable tbody').on('dblclick', 'tr', function () {
        var url = $(this).data('detail-url');
        if (url) {
            window.location.href = url;
        }
    });

    // Highlight on single-click
    $('#employeeBalanceTable tbody').on('click', 'tr', function () {
        $('#employeeBalanceTable tbody tr').removeClass('table-active');
        $(this).addClass('table-active');
    });
});

// ── Print ────────────────────────────────────────────────────────────────
function printReport() {
    window.print();
}

// ── Excel export ────────────────────────────────────────────────────────
function exportExcel() {
    var rows = [['#','Staff ID','Employee Name','Department','Designation','Basic Salary','Total Net Salary','Total Paid','Current Balance']];
    $('#employeeBalanceTable tbody tr').each(function(i) {
        var cells = [];
        $(this).find('td').each(function() {
            cells.push($(this).text().trim().replace(/\s+/g, ' '));
        });
        if (cells.length >= 9) rows.push(cells);
    });

    var csv = rows.map(r => r.map(c => '"' + c.replace(/"/g,'""') + '"').join(',')).join('\n');
    var blob = new Blob([csv], {type:'text/csv'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'employee_balance_summary_{{ now()->format("Ymd") }}.csv';
    a.click();
}

// ── PDF export (print dialog) ───────────────────────────────────────────
function exportPdf() {
    window.print();
}
</script>

<style>
@media print {
    .btn, form, .alert, nav, aside, header, footer,
    .sidebar, #sidebar, [class*="sidebar"] { display: none !important; }
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    body { font-size: 12px; }
    .container-fluid { padding: 0 !important; }

    /* Force 4 summary KPI cards side-by-side in A4 Portrait */
    .balance-summary-kpi-row {
        display: flex !important;
        flex-wrap: nowrap !important;
        margin-left: -0.5rem !important;
        margin-right: -0.5rem !important;
    }
    .balance-summary-kpi-row > .col-md-3 {
        flex: 0 0 25% !important;
        max-width: 25% !important;
        width: 25% !important;
        padding-left: 0.5rem !important;
        padding-right: 0.5rem !important;
    }
    .balance-summary-kpi-row .card-body {
        padding: 0.5rem !important;
    }
    .balance-summary-kpi-row h4 {
        font-size: 1rem !important;
    }
    .balance-summary-kpi-row p {
        font-size: 0.7rem !important;
    }
}

#employeeBalanceTable tbody tr.employee-row:hover {
    background-color: #fff5f5;
    transition: background 0.15s;
}
#employeeBalanceTable tbody tr.employee-row:hover td {
    color: #dc3545;
}
</style>
@endpush
