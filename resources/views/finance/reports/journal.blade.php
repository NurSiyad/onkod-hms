@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Journal Entries Log
                </h2>
                <p class="text-muted mb-0">Detailed list of all debit/credit lines posted to the general ledger system.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('journal_log_{{ $from }}_to_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.journal') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ (!empty($is_all) || $from === '1970-01-01') ? '' : $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ (!empty($is_all) || $to === '2099-12-31') ? '' : $to }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted">Filter Cost Center</label>
                    <select name="cost_center_id" class="form-select bg-light">
                        <option value="">All Cost Centers</option>
                        @foreach($cost_centers as $cc)
                        <option value="{{ $cc->id }}" {{ $cost_center_id == $cc->id ? 'selected' : '' }}>{{ $cc->code }} - {{ $cc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-danger flex-grow-1"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('finance.reports.journal', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.journal') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Frame for Printing -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            <div class="text-center">
                <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
                <h5 class="text-muted mb-2">Financial Reporting Division</h5>
                <h4 class="fw-bold text-dark mt-3 mb-1">JOURNAL ENTRIES TRANSACTION LOG</h4>
                <p class="text-muted small">From <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
                @if($cost_center_id)
                <p class="text-muted small mb-0">Cost Center: <strong>{{ optional($cost_centers->find($cost_center_id))->name }}</strong></p>
                @endif
                <hr style="border-top: 2px solid #333;">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="reportTable">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Date</th>
                        <th>Voucher #</th>
                        <th>Account</th>
                        <th>Cost Center</th>
                        <th>Description</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end pe-3">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totDr = 0;
                        $totCr = 0;
                    @endphp
                    @forelse($data as $line)
                    @php
                        $totDr += $line->debit;
                        $totCr += $line->credit;
                    @endphp
                    <tr>
                        <td class="ps-3 text-muted">{{ $line->journal->entry_date->format('Y-m-d') }}</td>
                        <td class="fw-bold font-monospace text-danger">
                            <a href="{{ route('erp.journal-entries.show', $line->journal->id) }}" class="text-danger text-decoration-none">{{ $line->journal->voucher_no }}</a>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $line->account->name }}</div>
                            <span class="text-muted small font-monospace">{{ $line->account->code }} ({{ $line->account->account_type }})</span>
                        </td>
                        <td>
                            @if($line->costCenter)
                            <span class="badge bg-info text-dark">{{ $line->costCenter->code }} - {{ $line->costCenter->name }}</span>
                            @else
                            <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $line->description }}</td>
                        <td class="text-end fw-semibold text-success">${{ number_format($line->debit, 2) }}</td>
                        <td class="text-end fw-semibold text-primary pe-3">${{ number_format($line->credit, 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No journal entry lines match the selected filters.</td>
                    </tr>
                    @endforelse
                </tbody>
                @if($data->count() > 0)
                <tfoot class="table-light border-top-2">
                    <tr class="fw-bold">
                        <td colspan="5" class="text-end ps-3">Total Lines Debit & Credit:</td>
                        <td class="text-end text-success">${{ number_format($totDr, 2) }}</td>
                        <td class="text-end text-primary pe-3">${{ number_format($totCr, 2) }}</td>
                    </tr>
                </tfoot>
                @endif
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

<script>
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll("#reportTable tr");
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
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
