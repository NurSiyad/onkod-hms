@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.reports.index') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    Account Ledger Inspector
                </h2>
                <p class="text-muted mb-0">Trace all debit and credit movements for a single account over any period.</p>
            </div>
            <div class="mt-2 mt-md-0">
                @if($account)
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('account_ledger_{{ $account->code }}_{{ $from }}_{{ $to }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.reports.account_ledger') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">Select Account</label>
                    <select name="account_id" class="form-select bg-light" required>
                        <option value="">-- Choose Account --</option>
                        @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $accountId == $acc->id ? 'selected' : '' }}>
                            {{ $acc->code }} — {{ $acc->name }} ({{ $acc->account_type }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ (!empty($is_all) || $from === '1970-01-01') ? '' : $from }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ (!empty($is_all) || $to === '2099-12-31') ? '' : $to }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-danger flex-grow-1"><i class="fa-solid fa-magnifying-glass me-1"></i> Inspect</button>
                    <a href="{{ route('finance.reports.account_ledger', array_filter(['account_id' => $accountId, 'all' => 1])) }}" class="btn btn-outline-dark text-nowrap {{ !empty($is_all) ? 'active bg-dark text-white' : '' }}"><i class="fa-solid fa-infinity me-1"></i> ALL</a>
                    <a href="{{ route('finance.reports.account_ledger', array_filter(['account_id' => $accountId])) }}" class="btn btn-light border text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Fiscal Year</a>
                </div>
            </form>
        </div>
    </div>

    @if($account)
    <!-- Report Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            <div class="text-center">
                <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
                <h5 class="text-muted mb-2">Financial Reporting Division</h5>
                <h4 class="fw-bold text-dark mt-3 mb-1">ACCOUNT LEDGER STATEMENT</h4>
                <p class="text-muted small">
                    Account: <strong>{{ $account->code }} — {{ $account->name }}</strong><br>
                    Period: <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong>
                </p>
                <hr style="border-top: 2px solid #333;">
            </div>
        </div>

        <!-- Account Info Banner -->
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 p-3 rounded-3" style="background:rgba(124,58,237,0.05); border:1px solid rgba(124,58,237,0.15)">
            <div>
                <h5 class="fw-bold mb-1 text-dark">
                    <span class="font-monospace text-purple" style="color:#7c3aed">{{ $account->code }}</span>
                    — {{ $account->name }}
                </h5>
                <div class="d-flex gap-3 flex-wrap">
                    <span class="badge bg-light text-dark border text-capitalize">Type: {{ $account->account_type }}</span>
                    <span class="badge bg-light text-dark border">Group: {{ optional($account->group)->name ?? 'None' }}</span>
                    <span class="badge bg-{{ $account->is_active ? 'success' : 'danger' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            </div>
            <div class="text-end mt-2 mt-md-0">
                @php
                    $totalDr = $lines->sum('debit');
                    $totalCr = $lines->sum('credit');
                    $netBalance = $totalDr - $totalCr;
                @endphp
                <div class="row g-2">
                    <div class="col text-center">
                        <div class="small text-muted">Total Debit</div>
                        <div class="fw-bold text-success fs-6">${{ number_format($totalDr, 2) }}</div>
                    </div>
                    <div class="col text-center">
                        <div class="small text-muted">Total Credit</div>
                        <div class="fw-bold text-primary fs-6">${{ number_format($totalCr, 2) }}</div>
                    </div>
                    <div class="col text-center">
                        <div class="small text-muted">Net Balance</div>
                        <div class="fw-bold {{ $netBalance >= 0 ? 'text-dark' : 'text-danger' }} fs-6">${{ number_format(abs($netBalance), 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lines Table -->
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="reportTable">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Date</th>
                        <th>Voucher #</th>
                        <th>Source</th>
                        <th>Cost Center</th>
                        <th>Description</th>
                        <th class="text-end">Debit</th>
                        <th class="text-end">Credit</th>
                        <th class="text-end pe-3">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $openingBal = (float)($openingBalance ?? 0);
                    @endphp

                    @forelse($lines as $i => $line)
                    @php
                        $entryUrl = $line->entry ? route('erp.journal-entries.show', $line->entry->id) : '#';
                        $displayBalance = $line->running_balance ?? 0;
                    @endphp
                    <tr class="clickable-row"
                        ondblclick="if('{{ $entryUrl }}' !== '#') window.location.href='{{ $entryUrl }}';"
                        title="Double-click to view journal entry voucher"
                        style="cursor: pointer;">
                        <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                        <td>{{ $line->entry ? $line->entry->entry_date->format('Y-m-d') : '' }}</td>
                        <td class="fw-bold font-monospace text-danger">
                            @if($line->entry)
                            <a href="{{ route('erp.journal-entries.show', $line->entry->id) }}" class="text-danger text-decoration-none" target="_blank">
                                {{ $line->entry->voucher_no }}
                            </a>
                            @else
                            —
                            @endif
                        </td>
                        <td><span class="badge bg-light text-dark border small text-capitalize">{{ str_replace('_', ' ', $line->entry->source_module ?? 'manual') }}</span></td>
                        <td>
                            @if($line->costCenter)
                                <span class="badge bg-info text-dark">{{ $line->costCenter->code }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $line->description ?? $line->entry->narration ?? '' }}</td>
                        <td class="text-end fw-semibold text-success">
                            {{ $line->debit > 0 ? '$'.number_format($line->debit, 2) : '—' }}
                        </td>
                        <td class="text-end fw-semibold text-primary">
                            {{ $line->credit > 0 ? '$'.number_format($line->credit, 2) : '—' }}
                        </td>
                        <td class="text-end pe-3 fw-bold text-dark">
                            ${{ number_format($displayBalance, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-inbox fa-2x d-block mb-2 opacity-50"></i>
                            No additional transactions found for this account in the selected period.
                        </td>
                    </tr>
                    @endforelse

                    <!-- Opening Balance Row — shown at bottom as chronological baseline (latest transactions are at top) -->
                    <tr class="table-secondary bg-opacity-25 fw-semibold">
                        <td class="ps-3 text-muted">—</td>
                        <td>{{ date('Y-m-d', strtotime($from)) }}</td>
                        <td class="font-monospace text-muted">—</td>
                        <td><span class="badge bg-secondary text-white small">Opening</span></td>
                        <td><span class="text-muted">—</span></td>
                        <td><em>Opening Balance as of {{ date('d M Y', strtotime($from)) }}</em></td>
                        <td class="text-end text-muted">—</td>
                        <td class="text-end text-muted">—</td>
                        <td class="text-end pe-3 fw-bold">${{ number_format($openingBal, 2) }}</td>
                    </tr>
                </tbody>
                <tfoot class="table-light">
                    <tr class="fw-bold border-top">
                        <td colspan="6" class="text-end ps-3">Totals ({{ $lines->count() }} entries):</td>
                        <td class="text-end text-success">${{ number_format($totalDr, 2) }}</td>
                        <td class="text-end text-primary">${{ number_format($totalCr, 2) }}</td>
                        <td class="text-end pe-3 text-dark fs-6">${{ number_format($lines->first()?->running_balance ?? $openingBal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Print Footer -->
        <div class="d-none d-print-block mt-5 pt-4">
            <div class="row text-center small text-muted">
                <div class="col-4"><hr class="mx-4"><p class="mb-0">Prepared By</p><p class="fw-bold">{{ auth()->user()->name }}</p></div>
                <div class="col-4"><p class="mt-3">Report Date: {{ date('d M Y H:i') }}</p></div>
                <div class="col-4"><hr class="mx-4"><p class="mb-0">Authorized Signature</p><p class="fw-bold">Chief Financial Officer</p></div>
            </div>
        </div>
    </div>
    @else
    <!-- Prompt to select account -->
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-body text-center py-5">
            <i class="fa-solid fa-magnifying-glass-chart fa-3x text-muted mb-3 d-block opacity-50"></i>
            <h5 class="text-muted">Select an account above to inspect its transaction history.</h5>
            <p class="text-muted small">Choose any chart of accounts entry and a date range, then click <strong>Inspect</strong>.</p>
        </div>
    </div>
    @endif
</div>

<style>
@media print {
    body { background: #fff !important; color: #000 !important; }
    .no-print { display: none !important; }
    .card { box-shadow: none !important; border: none !important; }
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
    var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
    var downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
}
</script>
@endsection
