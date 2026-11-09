@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    General Ledger
                </h2>
                <p class="text-muted mb-0">Detailed transaction history for all chart accounts over a selected period.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('general_ledger_{{ $from }}_to_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.general_ledger') }}" method="GET" class="row g-3 align-items-end">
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
                    <a href="{{ route('finance.reports.general_ledger', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.general_ledger') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Frame for Printing -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4" id="reportTable">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            <div class="text-center">
                <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
                <h5 class="text-muted mb-2">Financial Reporting Division</h5>
                <h4 class="fw-bold text-dark mt-3 mb-1">GENERAL LEDGER REPORT</h4>
                <p class="text-muted small">From <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
                <hr style="border-top: 2px solid #333;">
            </div>
        </div>

        <div class="mb-4">
            <h5 class="fw-bold text-dark mb-0">Ledger Accounts Details</h5>
        </div>

        @forelse($data as $ledger)
        <div class="account-block mb-5 border rounded p-3">
            <div class="d-flex justify-content-between align-items-center bg-light p-2 mb-3 rounded border">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        Account:
                        <a href="{{ route('finance.reports.account_ledger', ['account_id' => $ledger['account']->id, 'from' => $from, 'to' => $to]) }}" class="text-decoration-none">
                            <span class="text-primary font-monospace">{{ $ledger['account']->code }}</span> — {{ $ledger['account']->name }}
                        </a>
                    </h6>
                    <span class="text-muted small">Type: {{ $ledger['account']->account_type }} | Group: {{ optional($ledger['account']->group)->name ?? 'None' }}</span>
                </div>
                <div class="text-end">
                    <span class="small text-muted d-block">Opening Bal: <strong>${{ number_format($ledger['opening_balance'], 2) }}</strong></span>
                    <span class="small text-muted d-block">Closing Bal: <strong>${{ number_format($ledger['closing_balance'], 2) }}</strong></span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Voucher / Ref</th>
                            <th>Description</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end pe-3">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="3" class="text-muted italic ps-3">Opening balance forward...</td>
                            <td class="text-end">—</td>
                            <td class="text-end">—</td>
                            <td class="text-end fw-semibold pe-3">${{ number_format($ledger['opening_balance'], 2) }}</td>
                        </tr>
                        @forelse($ledger['lines'] as $line)
                        <tr>
                            <td>{{ date('Y-m-d', strtotime($line['date'])) }}</td>
                            <td class="font-monospace fw-bold text-danger">{{ $line['voucher_no'] }}</td>
                            <td>{{ $line['description'] }}</td>
                            <td class="text-end text-success">${{ number_format($line['debit'], 2) }}</td>
                            <td class="text-end text-primary">${{ number_format($line['credit'], 2) }}</td>
                            <td class="text-end fw-semibold pe-3">${{ number_format($line['running_balance'], 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-2">No transactions recorded for this account in the selected period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="fw-bold">
                            <td colspan="3" class="text-end">Period Totals & Final Balance:</td>
                            <td class="text-end text-success">${{ number_format(collect($ledger['lines'])->sum('debit'), 2) }}</td>
                            <td class="text-end text-primary">${{ number_format(collect($ledger['lines'])->sum('credit'), 2) }}</td>
                            <td class="text-end pe-3 text-dark">${{ number_format($ledger['closing_balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        @empty
        <div class="alert alert-info text-center py-4">
            <i class="fa-solid fa-circle-info me-2 fs-5"></i> No active ledger accounts with transactions detected.
        </div>
        @endforelse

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
    .account-block {
        page-break-inside: avoid !important;
    }
}
</style>

<script>
function exportTableToCSV(filename) {
    var csv = [];
    // Read all account blocks and tables
    var blocks = document.querySelectorAll(".account-block");
    
    csv.push('"GENERAL LEDGER REPORT"');
    csv.push('"Period: ' + '{{ $from }}' + ' to ' + '{{ $to }}' + '"');
    csv.push('');
    
    blocks.forEach(function(block) {
        var headerText = block.querySelector("h6").innerText.replace(/[\n\r]+/g, ' ');
        csv.push('"' + headerText + '"');
        
        var rows = block.querySelectorAll("table tr");
        for (var i = 0; i < rows.length; i++) {
            var row = [], cols = rows[i].querySelectorAll("td, th");
            for (var j = 0; j < cols.length; j++) {
                var text = cols[j].innerText.replace(/[\n\r]+/g, ' ').replace(/"/g, '""');
                row.push('"' + text + '"');
            }
            csv.push(row.join(","));
        }
        csv.push('');
        csv.push('');
    });
    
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
