@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" id="printable-area">

    {{-- Print Letterhead Header (Print Only) --}}
    <div class="d-none d-print-block mb-4 text-center">
        <h3 class="fw-bold mb-1 text-danger">{{ config('app.name', 'Hospital Management System') }}</h3>
        <h5 class="text-muted mb-2">Finance &amp; Payroll Accounts Payable Division</h5>
        <h4 class="fw-bold text-dark mt-2 mb-1">EMPLOYEE ACCOUNT STATEMENT / LEDGER</h4>
        <p class="text-muted small mb-0">
            Employee: <strong>{{ $staff->first_name }} {{ $staff->last_name }}</strong> ({{ $staff->designation ?? 'Staff' }} &mdash; EMP-{{ str_pad($staff->id, 4, '0', STR_PAD_LEFT) }})
            | Generated: <strong>{{ date('d M Y H:i') }}</strong>
            @if(!empty($dateFrom) || !empty($dateTo))
                | Period: <strong>{{ $dateFrom ?: 'Beginning' }}</strong> to <strong>{{ $dateTo ?: 'Current' }}</strong>
            @endif
        </p>
        <hr style="border-top: 2px solid #333;" class="mt-2 mb-3">
    </div>

    {{-- Back Navigation --}}
    <div class="mb-3 d-print-none">
        <a href="{{ route('employee.balance.summary') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i>Back to Employee Balance Summary
        </a>
    </div>

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2 d-print-none">
        <div>
            <h2 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i>Employee Balance Detail
            </h2>
            <p class="text-muted mb-0 small">
                Payroll &amp; Staff Payment Ledger &mdash; Full Transaction History (Latest First)
            </p>
        </div>
        <div class="d-flex gap-2 d-print-none">
            <button class="btn btn-outline-danger btn-sm" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i>Print
            </button>
            <button class="btn btn-outline-success btn-sm" id="btnExcelDetail">
                <i class="fa-solid fa-file-excel me-1"></i>Excel
            </button>
            <button class="btn btn-danger btn-sm" onclick="window.print()">
                <i class="fa-solid fa-file-pdf me-1"></i>PDF
            </button>
        </div>
    </div>

    {{-- Date Filter Form --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4 d-print-none">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('employee.balance.detail', $staff->id) }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Transaction Date From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm"
                           value="{{ $dateFrom ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Transaction Date To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm"
                           value="{{ $dateTo ?? '' }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger btn-sm px-3">
                        <i class="fa-solid fa-filter me-1"></i>Filter Ledger
                    </button>
                    <a href="{{ route('employee.balance.detail', $staff->id) }}" class="btn btn-outline-secondary btn-sm px-3">
                        <i class="fa-solid fa-rotate-left me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Employee Header Card --}}
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center"
                             style="width:52px;height:52px;flex-shrink:0;">
                            <i class="fa-solid fa-user-tie text-danger fa-lg"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">
                                {{ $staff->first_name }} {{ $staff->last_name }}
                            </h5>
                            @if($staff->department)
                                <small class="text-muted d-block">{{ $staff->department->name }} &bull; {{ $staff->designation ?? 'Staff' }}</small>
                            @endif
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border small mt-1">
                                EMP-{{ str_pad($staff->id, 4, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 text-md-center">
                    <p class="text-muted small mb-0">Basic Salary</p>
                    <p class="fw-semibold mb-0">${{ number_format($staff->basic_salary, 2) }}</p>
                </div>
                <div class="col-md-2 text-md-center">
                    <p class="text-muted small mb-0">Total Net Salary</p>
                    <p class="fw-bold text-warning mb-0">${{ number_format($staffSummary['total_net_salary'], 2) }}</p>
                </div>
                <div class="col-md-2 text-md-center">
                    <p class="text-muted small mb-0">Total Paid</p>
                    <p class="fw-bold text-success mb-0">${{ number_format($staffSummary['total_paid'], 2) }}</p>
                </div>
                <div class="col-md-2 text-md-center">
                    <p class="text-muted small mb-0">Current Balance</p>
                    <p class="fw-bold {{ $staffSummary['outstanding'] > 0 ? 'text-danger' : 'text-success' }} mb-0">
                        ${{ number_format(abs($staffSummary['outstanding']), 2) }}
                        @if($staffSummary['outstanding'] < 0) <small class="text-info">(CR)</small> @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Info tip --}}
    <div class="alert alert-info alert-sm d-flex align-items-center py-2 mb-3 border-0 shadow-sm d-print-none" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i>
        <span class="small">Double-click any Payroll, Staff Payment, or Salary Advance row to open the original source record.</span>
    </div>

    {{-- Ledger Table --}}
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-3 pb-2">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-book-open text-danger me-2"></i>Payroll &amp; Payment Ledger
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="employeeLedgerTable" class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 text-muted small">#</th>
                            <th class="text-muted small">Date</th>
                            <th class="text-muted small">Type</th>
                            <th class="text-muted small">Reference No.</th>
                            <th class="text-muted small">Description</th>
                            <th class="text-muted small text-end">Debit (Net Owed)</th>
                            <th class="text-muted small text-end">Credit (Paid)</th>
                            <th class="text-muted small text-end pe-4">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ledgerWithBalance as $index => $row)
                        @php $drillUrl = $row['drill_url'] ?? null; @endphp
                        <tr class="{{ $drillUrl ? 'ledger-drillable' : '' }}"
                            @if($drillUrl) data-url="{{ $drillUrl }}"
                            title="Double-click to open original {{ $row['type'] }}: {{ $row['reference'] }}"
                            @endif>
                            <td class="ps-4 text-muted small">{{ $index + 1 }}</td>
                            <td class="small text-muted">
                                {{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}
                                <br>
                                <span class="text-muted" style="font-size:10px;">
                                    {{ \Carbon\Carbon::parse($row['date'])->format('H:i') }}
                                </span>
                            </td>
                            <td>
                                @if($row['type'] === 'Generated Payroll')
                                    <span class="badge bg-warning text-dark">
                                        <i class="fa-solid fa-file-invoice me-1"></i>Generated Payroll
                                    </span>
                                @elseif($row['type'] === 'Partial Staff Payment')
                                    <span class="badge bg-info text-dark">
                                        <i class="fa-solid fa-circle-half-stroke me-1"></i>Partial Payment
                                    </span>
                                @elseif($row['type'] === 'Staff Payment')
                                    <span class="badge bg-success">
                                        <i class="fa-solid fa-circle-check me-1"></i>Staff Payment
                                    </span>
                                @elseif($row['type'] === 'Salary Advance')
                                    <span class="badge bg-primary">
                                        <i class="fa-solid fa-hand-holding-dollar me-1"></i>Salary Advance
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        <i class="fa-solid fa-scale-balanced me-1"></i>{{ $row['type'] }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold small text-primary">{{ $row['reference'] }}</span>
                            </td>
                            <td class="small text-muted" style="max-width:240px;">
                                {{ $row['description'] }}
                            </td>
                            <td class="text-end">
                                @if($row['debit'] > 0)
                                    <span class="fw-semibold text-danger">${{ number_format($row['debit'], 2) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($row['credit'] > 0)
                                    <span class="fw-semibold text-success">${{ number_format($row['credit'], 2) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                @php $bal = $row['running_balance']; @endphp
                                <span class="fw-bold {{ $bal > 0 ? 'text-danger' : ($bal < 0 ? 'text-info' : 'text-success') }}">
                                    ${{ number_format(abs($bal), 2) }}
                                    @if($bal < 0) <small class="text-info">(CR)</small> @endif
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block text-muted opacity-50"></i>
                                No payroll or payment transactions found for this employee.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($ledgerWithBalance->count() > 0)
                    <tfoot class="table-light fw-bold border-top">
                        <tr>
                            <td colspan="5" class="ps-4 text-muted">Totals</td>
                            <td class="text-end text-danger">${{ number_format($totalDebit, 2) }}</td>
                            <td class="text-end text-success">${{ number_format($totalCredit, 2) }}</td>
                            <td class="text-end pe-4 {{ $finalBalance > 0 ? 'text-danger' : 'text-success' }}">
                                ${{ number_format(abs($finalBalance), 2) }}
                                @if($finalBalance > 0)
                                    <small class="d-block text-muted fw-normal" style="font-size:10px;">Outstanding Payable</small>
                                @else
                                    <small class="d-block text-success fw-normal" style="font-size:10px;">Fully Settled</small>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- Print footer --}}
    <div class="d-none d-print-block mt-4 pt-2 border-top text-muted small text-center">
        Employee Ledger &mdash; {{ $staff->first_name }} {{ $staff->last_name }}
        (EMP-{{ str_pad($staff->id, 4, '0', STR_PAD_LEFT) }})
        &mdash; Printed: {{ now()->format('d M Y H:i') }}
    </div>

</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('#employeeLedgerTable').DataTable({
        responsive: true,
        pageLength: 50,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [], // Preserve controller's LATEST FIRST (DESC) order
        columnDefs: [
            { orderable: false, targets: [0] },
            { targets: [5, 6, 7], className: 'dt-right' },
        ],
        language: {
            search: '',
            searchPlaceholder: 'Search transactions…',
            lengthMenu: 'Show _MENU_ transactions',
        },
        dom: 'lftip',
    });

    // ── Excel export ──────────────────────────────────────────────────────
    $('#btnExcelDetail').on('click', function () {
        var rows = [['#','Date','Type','Reference','Description','Debit','Credit','Running Balance']];
        $('#employeeLedgerTable tbody tr').each(function(i) {
            var cells = [];
            $(this).find('td').each(function() {
                cells.push($(this).text().trim().replace(/\s+/g,' '));
            });
            if (cells.length >= 8) rows.push(cells);
        });
        var csv = rows.map(r => r.map(c => '"' + c.replace(/"/g,'""') + '"').join(',')).join('\n');
        var blob = new Blob([csv], {type:'text/csv'});
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'employee_{{ $staff->id }}_ledger_{{ now()->format("Ymd") }}.csv';
        a.click();
    });

    // ── Transaction drill-down: double-click opens original source record ──
    $('#employeeLedgerTable tbody').on('dblclick', 'tr.ledger-drillable', function () {
        var url = $(this).data('url');
        if (url) {
            window.location.href = url;
        }
    });
});
</script>

<style>
@media print {
    .btn, .d-print-none, nav, aside, header, footer,
    .sidebar, #sidebar, [class*="sidebar"],
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate { display: none !important; }
    .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
    body { font-size: 11px; }
    .container-fluid { padding: 0 !important; }
    table thead { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; }
}

/* Drillable row styles */
#employeeLedgerTable tbody tr.ledger-drillable {
    cursor: pointer;
}
#employeeLedgerTable tbody tr.ledger-drillable:hover {
    background-color: #fffbf0;
}
#employeeLedgerTable tbody tr.ledger-drillable:hover td {
    color: #856404;
}
</style>
@endpush
