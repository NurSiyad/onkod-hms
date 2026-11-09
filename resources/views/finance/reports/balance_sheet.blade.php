@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Balance Sheet
                </h2>
                <p class="text-muted mb-0">Statement of financial position showing assets, liabilities, and equity at a specific point in time.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('balance_sheet_{{ $asOf }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.balance_sheet') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold text-muted">As Of Date</label>
                    <input type="date" name="as_of" class="form-control bg-light" value="{{ (!empty($is_all) || $asOf === '2099-12-31') ? '' : $asOf }}">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-danger w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('finance.reports.balance_sheet', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.balance_sheet') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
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
                <h4 class="fw-bold text-dark mt-3 mb-1">BALANCE SHEET</h4>
                <p class="text-muted small">As of <strong>{{ date('d M Y', strtotime($asOf)) }}</strong></p>
                <hr style="border-top: 2px solid #333;">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold mb-0">Statement of Financial Position</h5>
            <span class="badge bg-{{ $data['is_balanced'] ? 'success' : 'danger' }} px-3 py-2 fs-6">
                @if($data['is_balanced'])
                    <i class="fa-solid fa-circle-check me-1"></i> Balanced: Assets = Liabilities + Equity
                @else
                    <i class="fa-solid fa-circle-xmark me-1"></i> Balance Discrepancy Detected
                @endif
            </span>
        </div>

        <div class="row" id="reportTable">
            <!-- ASSETS COLUMN -->
            <div class="col-md-6 border-end">
                <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. ASSETS</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-4">
                        <thead>
                            <tr class="table-light small">
                                <th>Account Details</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['assets'] as $row)
                            @php
                                $assetUrl = !empty($row['id']) ? route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => '1970-01-01', 'to' => $asOf]) : '#';
                            @endphp
                            <tr class="clickable-row"
                                @if(!empty($row['id']))
                                ondblclick="window.location.href='{{ $assetUrl }}';"
                                title="Double-click to view ledger details for {{ $row['name'] }}"
                                style="cursor: pointer;"
                                @endif>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        @if(!empty($row['id']))
                                            <a href="{{ $assetUrl }}" class="text-decoration-none text-dark">
                                                <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                            </a>
                                        @else
                                            <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                        @endif
                                    </div>
                                    <div class="text-muted small">Group: {{ $row['group'] }}</div>
                                </td>
                                <td class="text-end fw-bold text-dark">${{ number_format($row['balance'], 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-3">No Asset Accounts Active.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="border-top-2">
                            <tr class="fw-bold text-primary">
                                <td>TOTAL ASSETS:</td>
                                <td class="text-end">${{ number_format($data['total_assets'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- LIABILITIES & EQUITY COLUMN -->
            <div class="col-md-6">
                <h5 class="fw-bold text-danger border-bottom pb-2 mb-3">2. LIABILITIES & EQUITY</h5>
                
                {{-- Liabilities section --}}
                <h6 class="fw-bold text-muted mt-2 mb-2">Liabilities</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-4">
                        <thead>
                            <tr class="table-light small">
                                <th>Account Details</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['liabilities'] as $row)
                            @php
                                $liabUrl = !empty($row['id']) ? route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => '1970-01-01', 'to' => $asOf]) : '#';
                            @endphp
                            <tr class="clickable-row"
                                @if(!empty($row['id']))
                                ondblclick="window.location.href='{{ $liabUrl }}';"
                                title="Double-click to view ledger details for {{ $row['name'] }}"
                                style="cursor: pointer;"
                                @endif>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        @if(!empty($row['id']))
                                            <a href="{{ $liabUrl }}" class="text-decoration-none text-dark">
                                                <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                            </a>
                                        @else
                                            <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                        @endif
                                    </div>
                                    <div class="text-muted small">Group: {{ $row['group'] }}</div>
                                </td>
                                <td class="text-end fw-bold text-dark">${{ number_format($row['balance'], 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-3">No Liability Accounts Active.</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="border-top-2">
                            <tr class="fw-bold text-danger">
                                <td>TOTAL LIABILITIES:</td>
                                <td class="text-end">${{ number_format($data['total_liabilities'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Equity section --}}
                <h6 class="fw-bold text-muted mt-2 mb-2">Equity</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-3">
                        <thead>
                            <tr class="table-light small">
                                <th>Account Details</th>
                                <th class="text-end">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['equity'] as $row)
                            @php
                                $eqUrl = !empty($row['id']) ? route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => '1970-01-01', 'to' => $asOf]) : '#';
                            @endphp
                            <tr class="clickable-row"
                                @if(!empty($row['id']))
                                ondblclick="window.location.href='{{ $eqUrl }}';"
                                title="Double-click to view ledger details for {{ $row['name'] }}"
                                style="cursor: pointer;"
                                @endif>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        @if(!empty($row['id']))
                                            <a href="{{ $eqUrl }}" class="text-decoration-none text-dark">
                                                <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                            </a>
                                        @else
                                            <span class="font-monospace text-primary small">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                        @endif
                                    </div>
                                    <div class="text-muted small">Group: {{ $row['group'] }}</div>
                                </td>
                                <td class="text-end fw-bold text-dark">${{ number_format($row['balance'], 2) }}</td>
                            </tr>
                            @empty
                            @endforelse
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">Retained Earnings (P&L Current Period)</div>
                                    <div class="text-muted small">Net Income / Profit Statement accumulation</div>
                                </td>
                                <td class="text-end fw-bold text-success">${{ number_format($data['retained_earnings'], 2) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="border-top-2">
                            <tr class="fw-bold text-success">
                                <td>TOTAL EQUITY:</td>
                                <td class="text-end">${{ number_format($data['total_equity'] + $data['retained_earnings'], 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Liabilities + Equity Total --}}
                <div class="card bg-light border-0 shadow-none mb-3">
                    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center fw-bold">
                        <span class="text-dark">TOTAL LIABILITIES & EQUITY:</span>
                        <span class="text-dark fs-5">${{ number_format($data['total_liabilities'] + $data['total_equity'] + $data['retained_earnings'], 2) }}</span>
                    </div>
                </div>
            </div>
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
    .border-end {
        border-right: 1px solid #333 !important;
    }
}
</style>

<script>
function exportTableToCSV(filename) {
    var csv = [];
    var report = document.getElementById("reportTable");
    var tables = report.querySelectorAll("table");
    
    // Custom export mapping for two columns side by side
    csv.push('"BALANCE SHEET REPORT"');
    csv.push('"As of: ' + '{{ $asOf }}' + '"');
    csv.push('');
    
    tables.forEach(function(table, tIdx) {
        var title = tIdx === 0 ? "ASSETS" : (tIdx === 1 ? "LIABILITIES" : "EQUITY");
        csv.push('"' + title + '"');
        var rows = table.querySelectorAll("tr");
        for (var i = 0; i < rows.length; i++) {
            var row = [], cols = rows[i].querySelectorAll("td, th");
            for (var j = 0; j < cols.length; j++) {
                var text = cols[j].innerText.replace(/[\n\r]+/g, ' ').replace(/"/g, '""');
                row.push('"' + text + '"');
            }
            csv.push(row.join(","));
        }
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
