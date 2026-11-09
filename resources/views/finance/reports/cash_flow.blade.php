@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Cash Flow Statement
                </h2>
                <p class="text-muted mb-0">Analysis of cash inflows and outflows categorized by Operating, Investing, and Financing activities.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('cash_flow_{{ $from }}_to_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.cash_flow') }}" method="GET" class="row g-3 align-items-end">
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
                    <a href="{{ route('finance.reports.cash_flow', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.cash_flow') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Frame for Printing -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            @include('partials.print_header', [
                'title'      => 'Cash Flow Statement',
                'subtitle'   => !empty($is_all)
                    ? 'All Recorded Transactions'
                    : 'Period: ' . date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)),
                'reportDate' => date('d M Y, h:i A')
            ])
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Statement of Cash Inflows & Outflows</h5>
            <span class="badge bg-{{ $data['net_change'] >= 0 ? 'success' : 'danger' }} px-3 py-2 fs-6">
                Net Cash Flow: ${{ number_format($data['net_change'], 2) }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="reportTable">
                <tbody>
                    <!-- OPERATING ACTIVITIES -->
                    <tr class="table-light fw-bold text-primary">
                        <td colspan="2" class="ps-3 fs-5">1. CASH FLOWS FROM OPERATING ACTIVITIES</td>
                    </tr>
                    @forelse($data['operating'] as $line)
                    @php
                        $opUrl = !empty($line['id']) ? route('finance.reports.account_ledger', ['account_id' => $line['id'], 'from' => $from, 'to' => $to]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($line['id']))
                        ondblclick="window.location.href='{{ $opUrl }}';"
                        title="Double-click to view ledger for {{ $line['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            <span class="fw-semibold text-dark">
                                @if(!empty($line['id']))
                                    <a href="{{ $opUrl }}" class="text-decoration-none text-dark">{{ $line['name'] }}</a>
                                @else
                                    {{ $line['name'] }}
                                @endif
                            </span>
                            <span class="text-muted small d-block">Code: {{ $line['code'] }}</span>
                        </td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($line['balance'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-2">No Operating Cash movements recorded.</td>
                    </tr>
                    @endforelse
                    <tr class="fw-bold border-top" style="background-color: rgba(59,130,246,0.05)">
                        <td class="ps-3 text-primary">Net Cash from Operating Activities:</td>
                        <td class="text-end text-primary pe-3">${{ number_format($data['net_operating'], 2) }}</td>
                    </tr>

                    <!-- INVESTING ACTIVITIES -->
                    <tr class="table-light fw-bold text-success">
                        <td colspan="2" class="ps-3 fs-5 mt-4">2. CASH FLOWS FROM INVESTING ACTIVITIES</td>
                    </tr>
                    @forelse($data['investing'] as $line)
                    @php
                        $invUrl = !empty($line['id']) ? route('finance.reports.account_ledger', ['account_id' => $line['id'], 'from' => $from, 'to' => $to]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($line['id']))
                        ondblclick="window.location.href='{{ $invUrl }}';"
                        title="Double-click to view ledger for {{ $line['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            <span class="fw-semibold text-dark">
                                @if(!empty($line['id']))
                                    <a href="{{ $invUrl }}" class="text-decoration-none text-dark">{{ $line['name'] }}</a>
                                @else
                                    {{ $line['name'] }}
                                @endif
                            </span>
                            <span class="text-muted small d-block">Code: {{ $line['code'] }}</span>
                        </td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($line['balance'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-2">No Investing Cash movements recorded.</td>
                    </tr>
                    @endforelse
                    <tr class="fw-bold border-top" style="background-color: rgba(16,185,129,0.05)">
                        <td class="ps-3 text-success">Net Cash from Investing Activities:</td>
                        <td class="text-end text-success pe-3">${{ number_format($data['net_investing'], 2) }}</td>
                    </tr>

                    <!-- FINANCING ACTIVITIES -->
                    <tr class="table-light fw-bold text-warning text-dark">
                        <td colspan="2" class="ps-3 fs-5 mt-4">3. CASH FLOWS FROM FINANCING ACTIVITIES</td>
                    </tr>
                    @forelse($data['financing'] as $line)
                    @php
                        $finUrl = !empty($line['id']) ? route('finance.reports.account_ledger', ['account_id' => $line['id'], 'from' => $from, 'to' => $to]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($line['id']))
                        ondblclick="window.location.href='{{ $finUrl }}';"
                        title="Double-click to view ledger for {{ $line['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            <span class="fw-semibold text-dark">
                                @if(!empty($line['id']))
                                    <a href="{{ $finUrl }}" class="text-decoration-none text-dark">{{ $line['name'] }}</a>
                                @else
                                    {{ $line['name'] }}
                                @endif
                            </span>
                            <span class="text-muted small d-block">Code: {{ $line['code'] }}</span>
                        </td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($line['balance'], 2) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-2">No Financing Cash movements recorded.</td>
                    </tr>
                    @endforelse
                    <tr class="fw-bold border-top" style="background-color: rgba(245,158,11,0.05)">
                        <td class="ps-3 text-warning text-dark">Net Cash from Financing Activities:</td>
                        <td class="text-end text-warning text-dark pe-3">${{ number_format($data['net_financing'], 2) }}</td>
                    </tr>

                    <!-- SPACING -->
                    <tr><td colspan="2" class="border-0 py-3"></td></tr>

                    <!-- RECONCILIATION SUMMARY -->
                    <tr class="table-light fw-bold text-muted">
                        <td colspan="2" class="ps-3">CASH AND CASH EQUIVALENTS SUMMARY</td>
                    </tr>
                    <tr>
                        <td class="ps-4">Net Increase / (Decrease) in Cash (A + B + C):</td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($data['net_change'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="ps-4">Cash at Beginning of Period:</td>
                        <td class="text-end fw-bold text-dark pe-3">${{ number_format($data['opening_cash'], 2) }}</td>
                    </tr>
                    <tr class="fw-bold text-white bg-dark border-top-2">
                        <td class="ps-3 py-3 fs-5">CASH AT END OF PERIOD:</td>
                        <td class="text-end pe-3 py-3 fs-4">${{ number_format($data['closing_cash'], 2) }}</td>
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
