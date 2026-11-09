@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Trial Balance
                </h2>
                <p class="text-muted mb-0">Summarized list of all ledger balances to verify double-entry status.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('trial_balance_{{ $from }}_to_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Filters (No Print) -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.trial_balance') }}" method="GET" class="row g-3 align-items-end">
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
                    <a href="{{ route('finance.reports.trial_balance', ['all' => 1]) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.trial_balance') }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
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
                <h4 class="fw-bold text-dark mt-3 mb-1">TRIAL BALANCE</h4>
                <p class="text-muted small">For the period from <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
                <hr style="border-top: 2px solid #333;">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Report Output</h5>
            <span class="badge bg-{{ $data['is_balanced'] ? 'success' : 'danger' }} px-3 py-2 fs-6">
                @if($data['is_balanced'])
                    <i class="fa-solid fa-circle-check me-1"></i> Balanced
                @else
                    <i class="fa-solid fa-circle-exorder me-1"></i> Out of Balance
                @endif
            </span>
        </div>

        <!-- Client-Side Search Filter (No Print) -->
        <div class="row mb-3 no-print">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
                    <input type="text" id="trialBalanceSearch" class="form-control border-start-0" placeholder="Search account code, name, or type...">
                    <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" title="Clear search" style="display:none;">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-7 d-flex align-items-center justify-content-end">
                <small class="text-muted fw-semibold" id="searchCountIndicator"></small>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="reportTable">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Account Code</th>
                        <th>Account Name</th>
                        <th>Account Type</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end pe-3">Credit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['rows'] as $row)
                        @php
                            $typeLabel = match(strtolower($row['type'])) {
                                'asset' => 'Asset',
                                'liability' => 'Liability',
                                'equity' => 'Equity',
                                'revenue' => 'Income',
                                'expense' => 'Expense',
                                default => ucfirst($row['type'])
                            };
                        @endphp
                        @php
                            $ledgerUrl = !empty($row['id']) ? route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => $from, 'to' => $to]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($row['id']))
                            ondblclick="window.location.href='{{ $ledgerUrl }}';"
                            title="Double-click to view ledger details for {{ $row['name'] }}"
                            style="cursor: pointer;"
                            @endif>
                            <td class="ps-3 fw-bold text-dark font-monospace">
                                @if(!empty($row['id']))
                                    <a href="{{ $ledgerUrl }}" class="text-decoration-none text-dark">{{ $row['code'] }}</a>
                                @else
                                    {{ $row['code'] }}
                                @endif
                            </td>
                            <td>
                                @if(!empty($row['id']))
                                    <a href="{{ $ledgerUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $row['name'] }}</a>
                                @else
                                    {{ $row['name'] }}
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $typeLabel }}</span>
                            </td>
                            <td class="text-end fw-semibold text-success">
                                {{ ($row['debit'] !== null && (float)$row['debit'] != 0) ? '$' . number_format($row['debit'], 2) : '-' }}
                            </td>
                            <td class="text-end fw-semibold text-primary pe-3">
                                {{ ($row['credit'] !== null && (float)$row['credit'] != 0) ? '$' . number_format($row['credit'], 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No journal movements found within this period.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($data['rows']) > 0)
                <tfoot class="table-light border-top-2">
                    <tr class="fw-bold">
                        <td class="ps-3">TOTAL</td>
                        <td></td>
                        <td></td>
                        <td class="text-end text-success">${{ number_format($data['total_debit'], 2) }}</td>
                        <td class="text-end text-primary pe-3">${{ number_format($data['total_credit'], 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        @if($data['is_balanced'])
        <div class="d-flex justify-content-end mt-3 me-3">
            <span class="text-success fw-bold fs-5">
                <i class="fa-solid fa-circle-check me-1"></i> ✓ Balanced
            </span>
        </div>
        @endif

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
    .table th, .table td {
        border-color: #333 !important;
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
            // Clean up cell text
            var text = cols[j].innerText.replace(/[\n\r]+/g, ' ').replace(/"/g, '""');
            row.push('"' + text + '"');
        }
        
        csv.push(row.join(","));        
    }

    // Download CSV file
    downloadCSV(csv.join("\n"), filename);
}

function downloadCSV(csv, filename) {
    var csvFile;
    var downloadLink;

    // CSV file
    csvFile = new Blob([csv], {type: "text/csv"});

    // Download link
    downloadLink = document.createElement("a");

    // File name
    downloadLink.download = filename;

    // Create a link to the file
    downloadLink.href = window.URL.createObjectURL(csvFile);

    // Hide link
    downloadLink.style.display = "none";

    // Add the link to DOM
    document.body.appendChild(downloadLink);

    // Click link
    downloadLink.click();
}

// Client-side instant search without altering tfoot totals
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('trialBalanceSearch');
    const clearBtn = document.getElementById('clearSearchBtn');
    const countIndicator = document.getElementById('searchCountIndicator');
    const tableBody = document.querySelector('#reportTable tbody');

    if (!searchInput || !tableBody) return;

    const rows = tableBody.querySelectorAll('tr.clickable-row');

    function filterTable() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        if (clearBtn) {
            clearBtn.style.display = query ? 'inline-block' : 'none';
        }

        rows.forEach(function(row) {
            const text = row.textContent.toLowerCase();
            const match = !query || text.includes(query);
            row.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });

        if (countIndicator) {
            if (query) {
                countIndicator.textContent = 'Showing ' + visibleCount + ' of ' + rows.length + ' accounts (Totals below remain complete)';
            } else {
                countIndicator.textContent = '';
            }
        }
    }

    searchInput.addEventListener('input', filterTable);

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            filterTable();
            searchInput.focus();
        });
    }
});
</script>
@endsection
