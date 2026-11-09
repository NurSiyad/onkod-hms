@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Profit & Loss Statement
                </h2>
                <p class="text-muted mb-0">Income Statement showing revenue earned, expenses incurred, and net profit or loss.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('profit_and_loss_{{ $from }}_to_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.profit_loss') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ (!empty($is_all) || $from === '1970-01-01') ? '' : $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ (!empty($is_all) || $to === '2099-12-31') ? '' : $to }}">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('finance.reports.profit_loss', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.profit_loss') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Frame for Printing -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            @include('partials.print_header', [
                'title'      => 'Profit & Loss Statement',
                'subtitle'   => !empty($is_all)
                    ? 'All Recorded Transactions'
                    : 'Period: ' . date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)),
                'reportDate' => date('d M Y, h:i A')
            ])
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Statement of Revenue & Expenses</h5>
            <span class="badge bg-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }} px-3 py-2 fs-6">
                Net {{ $data['net_income'] >= 0 ? 'Profit' : 'Loss' }}: ${{ number_format(abs($data['net_income']), 2) }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="reportTable">
                <tbody>
                    <!-- REVENUE SECTION -->
                    <tr class="table-light fw-bold text-primary">
                        <td colspan="3" class="ps-3 fs-5">1. OPERATING REVENUE</td>
                    </tr>
                    <tr class="fw-bold text-muted small">
                        <td class="ps-4">Account Code</td>
                        <td>Account Name / Group</td>
                        <td class="text-end pe-3">Amount ($)</td>
                    </tr>
                    @forelse($data['revenue'] as $row)
                    @php
                        if (!empty($row['id'])) {
                            $revUrl = route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => $from, 'to' => $to]);
                        } elseif (($row['code'] ?? '') === 'REV-BILL') {
                            $revUrl = route('finance.income', ['from' => $from, 'to' => $to]);
                        } elseif (($row['code'] ?? '') === 'REV-PHR') {
                            $revUrl = route('finance.pharmacyRevenue', ['from' => $from, 'to' => $to]);
                        } else {
                            $revUrl = route('finance.income', ['from' => $from, 'to' => $to]);
                        }
                    @endphp
                    <tr class="clickable-row"
                        ondblclick="window.location.href='{{ $revUrl }}';"
                        title="Double-click to view details for {{ $row['name'] }}"
                        style="cursor: pointer;">
                        <td class="ps-4 font-monospace text-muted">
                            <a href="{{ $revUrl }}" class="text-decoration-none text-dark">{{ $row['code'] }}</a>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                <a href="{{ $revUrl }}" class="text-decoration-none text-dark">{{ $row['name'] }}</a>
                            </div>
                            <span class="text-muted small">{{ $row['group'] }}</span>
                        </td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($row['balance'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">No Revenue generated during this period.</td>
                    </tr>
                    @endforelse
                    <tr class="fw-bold border-top" style="background-color: rgba(59,130,246,0.05)">
                        <td colspan="2" class="ps-3 text-primary">TOTAL REVENUE (A):</td>
                        <td class="text-end text-primary pe-3 fs-5">${{ number_format($data['total_revenue'], 2) }}</td>
                    </tr>

                    <!-- SPACING -->
                    <tr><td colspan="3" class="border-0 py-3"></td></tr>

                    <!-- EXPENSES SECTION -->
                    <tr class="table-light fw-bold text-danger">
                        <td colspan="3" class="ps-3 fs-5">2. OPERATING EXPENSES</td>
                    </tr>
                    <tr class="fw-bold text-muted small">
                        <td class="ps-4">Account Code</td>
                        <td>Account Name / Group</td>
                        <td class="text-end pe-3">Amount ($)</td>
                    </tr>
                    @forelse($data['expense'] as $row)
                    @php
                        if (!empty($row['id'])) {
                            $expUrl = route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => $from, 'to' => $to]);
                        } else {
                            $expUrl = route('finance.expense', ['from' => $from, 'to' => $to]);
                        }
                    @endphp
                    <tr class="clickable-row"
                        ondblclick="window.location.href='{{ $expUrl }}';"
                        title="Double-click to view details for {{ $row['name'] }}"
                        style="cursor: pointer;">
                        <td class="ps-4 font-monospace text-muted">
                            <a href="{{ $expUrl }}" class="text-decoration-none text-dark">{{ $row['code'] }}</a>
                        </td>
                        <td>
                            <div class="fw-semibold">
                                <a href="{{ $expUrl }}" class="text-decoration-none text-dark">{{ $row['name'] }}</a>
                            </div>
                            <span class="text-muted small">{{ $row['group'] }}</span>
                        </td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($row['balance'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">No Expenses posted during this period.</td>
                    </tr>
                    @endforelse
                    <tr class="fw-bold border-top" style="background-color: rgba(239,68,68,0.05)">
                        <td colspan="2" class="ps-3 text-danger">TOTAL EXPENSES (B):</td>
                        <td class="text-end text-danger pe-3 fs-5">${{ number_format($data['total_expense'], 2) }}</td>
                    </tr>

                    <!-- SPACING -->
                    <tr><td colspan="3" class="border-0 py-3"></td></tr>

                    <!-- SUMMARY SECTION -->
                    <tr class="fw-bold border-top border-bottom border-2 text-white bg-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }}">
                        <td colspan="2" class="ps-3 fs-5 py-3">NET INCOME / (LOSS) (A - B):</td>
                        <td class="text-end pe-3 fs-4 py-3">${{ number_format($data['net_income'], 2) }}</td>
                    </tr>
                </tbody>
            </table>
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
</div>

<style>
@media print {
    body { background: #fff !important; color: #000 !important; }
    .no-print { display: none !important; }

    /* Enable true multi-page print flow
       Neutralize layout-level height, overflow, and flexbox constraints across ancestor hierarchy.
       Converts flex layout to natural block flow so content expands and paginates across pages. */
    #app,
    #app > main,
    #app > main > .container-fluid,
    #app > main > .container-fluid > .row,
    main.col-md-9,
    main.col-lg-10 {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        overflow: visible !important;
        display: block !important;
        flex: none !important;
    }

    /* Release report card wrapper from global break-inside:avoid to allow natural multi-page flow */
    .card {
        box-shadow: none !important;
        border: none !important;
        height: auto !important;
        overflow: visible !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }
}
</style>

<script>
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll("#reportTable tr");
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
        if (cols.length === 0) continue;
        for (var j = 0; j < cols.length; j++) {
            var text = cols[j].innerText.replace(/[\n\r]+/g, ' ').replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        csv.push(row.join(","));
    }
    downloadCSV(csv.join("\n"), filename);
}

function downloadCSV(csv, filename) {
    var csvFile = new Blob([csv], {type: "text/csv"});
    var downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
}
</script>
@endsection
