@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark">
                    <a href="{{ route('finance.custom_report.builder') }}" class="btn btn-outline-secondary btn-sm me-2"><i class="fa-solid fa-arrow-left"></i></a>
                    {{ $reportTypeLabel }}
                </h2>
                <p class="text-muted mb-0 small">
                    Custom Report &bull;
                    @if(isset($filters['as_of']) && $filters['report_type'] === 'balance_sheet')
                        As of: <strong>{{ date('d M Y', strtotime($filters['as_of'])) }}</strong>
                    @else
                        Period: <strong>{{ date('d M Y', strtotime($filters['from'])) }}</strong> to <strong>{{ date('d M Y', strtotime($filters['to'])) }}</strong>
                    @endif
                </p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                <button onclick="exportTableToCSV('custom_report_{{ $reportType }}_{{ date('Y-m-d') }}.csv')" class="btn btn-success text-white">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                </button>
            </div>
        </div>
    </div>

    <!-- Report Card -->
    <div class="card shadow-sm border-0 rounded-3 bg-white p-4">
        <!-- Print Header -->
        <div class="d-none d-print-block mb-4">
            @include('partials.print_header', [
                'title'      => $reportTypeLabel,
                'subtitle'   => ($filters['report_type'] === 'balance_sheet')
                    ? 'As of: ' . date('d M Y', strtotime($filters['as_of']))
                    : 'Period: ' . date('d M Y', strtotime($filters['from'])) . ' to ' . date('d M Y', strtotime($filters['to'])),
                'reportDate' => date('d M Y, h:i A')
            ])
        </div>

        <!-- Applied Filters Summary -->
        <div class="d-flex flex-wrap gap-2 mb-4 no-print">
            <span class="badge bg-light text-dark border px-3 py-2"><i class="fa-solid fa-file-chart-column me-1"></i> {{ $reportTypeLabel }}</span>
            @if($filters['report_type'] === 'balance_sheet')
                <span class="badge bg-light text-dark border px-3 py-2"><i class="fa-regular fa-calendar me-1"></i> As of: {{ $filters['as_of'] }}</span>
            @else
                <span class="badge bg-light text-dark border px-3 py-2"><i class="fa-regular fa-calendar me-1"></i> {{ $filters['from'] }} → {{ $filters['to'] }}</span>
            @endif
            @if($filters['account_id'])
                <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-2"><i class="fa-solid fa-bookmark me-1"></i> Account Filtered</span>
            @endif
            @if($filters['cost_center_id'])
                <span class="badge bg-success bg-opacity-10 text-success border px-3 py-2"><i class="fa-solid fa-landmark me-1"></i> Cost Center Filtered</span>
            @endif
        </div>

        <!-- Dynamic Content Based on Report Type -->
        @if(in_array($reportType, ['trial_balance']))
            {{-- Trial Balance --}}

            {{-- Client-Side Search (no-print) --}}
            <div class="row mb-3 no-print">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fa-solid fa-search text-muted"></i>
                        </span>
                        <input type="text" id="customReportTBSearch"
                               class="form-control border-start-0"
                               placeholder="Search account code, name, or type...">
                        <button class="btn btn-outline-secondary" type="button"
                                id="customReportTBClearBtn" title="Clear search"
                                style="display:none;">
                            <i class="fa-solid fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-7 d-flex align-items-center justify-content-end">
                    <small class="text-muted fw-semibold" id="customReportTBCount"></small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0" id="customReportTable">
                    <thead class="table-light">
                        <tr><th class="ps-3">Code</th><th>Account</th><th>Type</th><th class="text-end">Debit</th><th class="text-end pe-3">Credit</th></tr>
                    </thead>
                    <tbody>
                        @forelse($data['rows'] ?? [] as $row)
                        @php
                            $rowLedgerUrl = !empty($row['id']) ? route('finance.reports.account_ledger', ['account_id' => $row['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($row['id']))
                            ondblclick="window.location.href='{{ $rowLedgerUrl }}';"
                            title="Double-click to view ledger details for {{ $row['name'] }}"
                            style="cursor: pointer;"
                            @endif>
                            <td class="ps-3 fw-bold font-monospace text-primary">
                                @if(!empty($row['id']))
                                    <a href="{{ $rowLedgerUrl }}" class="text-decoration-none text-primary">{{ $row['code'] }}</a>
                                @else
                                    {{ $row['code'] }}
                                @endif
                            </td>
                            <td>
                                @if(!empty($row['id']))
                                    <a href="{{ $rowLedgerUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $row['name'] }}</a>
                                @else
                                    {{ $row['name'] }}
                                @endif
                            </td>
                            <td><span class="badge bg-light text-dark border small">{{ ucfirst($row['type']) }}</span></td>
                            <td class="text-end text-success fw-semibold">{{ ($row['debit'] !== null && (float)$row['debit'] != 0) ? '$'.number_format($row['debit'], 2) : '-' }}</td>
                            <td class="text-end text-primary pe-3 fw-semibold">{{ ($row['credit'] !== null && (float)$row['credit'] != 0) ? '$'.number_format($row['credit'], 2) : '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">No data found.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="text-end ps-3">Totals:</td>
                            <td class="text-end text-success">${{ number_format(collect($data['rows'] ?? [])->sum('debit'), 2) }}</td>
                            <td class="text-end text-primary pe-3">${{ number_format(collect($data['rows'] ?? [])->sum('credit'), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        @elseif(in_array($reportType, ['profit_loss']))
            {{-- P&L --}}
            <div class="alert alert-{{ $data['net_income'] >= 0 ? 'success' : 'danger' }} mb-3">
                Net {{ $data['net_income'] >= 0 ? 'Profit' : 'Loss' }}: <strong>${{ number_format(abs($data['net_income']), 2) }}</strong>
            </div>
            <table class="table table-hover align-middle small mb-4">
                <tbody>
                    <tr class="table-light fw-bold text-primary"><td colspan="2" class="ps-3">REVENUE</td></tr>
                    @foreach($data['revenue'] ?? [] as $r)
                    @php
                        $revUrl = !empty($r['id']) ? route('finance.reports.account_ledger', ['account_id' => $r['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($r['id']))
                        ondblclick="window.location.href='{{ $revUrl }}';"
                        title="Double-click to view ledger details for {{ $r['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            @if(!empty($r['id']))
                                <a href="{{ $revUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $r['name'] }}</a>
                            @else
                                <span class="fw-semibold">{{ $r['name'] }}</span>
                            @endif
                            <span class="text-muted small">({{ $r['code'] }})</span>
                        </td>
                        <td class="text-end fw-bold text-dark">${{ number_format($r['balance'], 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="fw-bold text-primary border-top"><td class="ps-3">Total Revenue:</td><td class="text-end">${{ number_format($data['total_revenue'] ?? 0, 2) }}</td></tr>
                    <tr class="table-light fw-bold text-danger"><td colspan="2" class="ps-3 pt-3">EXPENSES</td></tr>
                    @foreach($data['expense'] ?? [] as $r)
                    @php
                        $expUrl = !empty($r['id']) ? route('finance.reports.account_ledger', ['account_id' => $r['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($r['id']))
                        ondblclick="window.location.href='{{ $expUrl }}';"
                        title="Double-click to view ledger details for {{ $r['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            @if(!empty($r['id']))
                                <a href="{{ $expUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $r['name'] }}</a>
                            @else
                                <span class="fw-semibold">{{ $r['name'] }}</span>
                            @endif
                            <span class="text-muted small">({{ $r['code'] }})</span>
                        </td>
                        <td class="text-end fw-bold text-dark">${{ number_format($r['balance'], 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="fw-bold text-danger border-top"><td class="ps-3">Total Expenses:</td><td class="text-end">${{ number_format($data['total_expense'] ?? 0, 2) }}</td></tr>
                    <tr class="fw-bold fs-5 bg-{{ ($data['net_income'] ?? 0) >= 0 ? 'success' : 'danger' }} text-white border-top-2">
                        <td class="ps-3 py-3">NET INCOME / (LOSS):</td>
                        <td class="text-end pe-3">${{ number_format($data['net_income'] ?? 0, 2) }}</td>
                    </tr>
                </tbody>
            </table>

        @elseif($reportType === 'balance_sheet')
            {{-- Balance Sheet --}}
            <div class="row">
                <div class="col-md-6 border-end">
                    <h6 class="fw-bold text-primary mb-2">ASSETS</h6>
                    <table class="table table-sm small mb-3 table-hover">
                        <tbody>
                        @foreach($data['assets'] ?? [] as $r)
                        @php
                            $assetUrl = !empty($r['id']) ? route('finance.reports.account_ledger', ['account_id' => $r['id'], 'from' => '1970-01-01', 'to' => $filters['as_of']]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($r['id']))
                            ondblclick="window.location.href='{{ $assetUrl }}';"
                            title="Double-click to view ledger details for {{ $r['name'] }}"
                            style="cursor: pointer;"
                            @endif>
                            <td>
                                @if(!empty($r['id']))
                                    <a href="{{ $assetUrl }}" class="text-decoration-none text-dark">
                                        <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                    </a>
                                @else
                                    <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                @endif
                            </td>
                            <td class="text-end fw-bold">${{ number_format($r['balance'], 2) }}</td>
                        </tr>
                        @endforeach
                        </tbody>
                        <tfoot class="fw-bold table-light"><tr><td>TOTAL ASSETS</td><td class="text-end">${{ number_format($data['total_assets'] ?? 0, 2) }}</td></tr></tfoot>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold text-danger mb-2">LIABILITIES</h6>
                    <table class="table table-sm small mb-3 table-hover">
                        <tbody>
                        @foreach($data['liabilities'] ?? [] as $r)
                        @php
                            $liabUrl = !empty($r['id']) ? route('finance.reports.account_ledger', ['account_id' => $r['id'], 'from' => '1970-01-01', 'to' => $filters['as_of']]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($r['id']))
                            ondblclick="window.location.href='{{ $liabUrl }}';"
                            title="Double-click to view ledger details for {{ $r['name'] }}"
                            style="cursor: pointer;"
                            @endif>
                            <td>
                                @if(!empty($r['id']))
                                    <a href="{{ $liabUrl }}" class="text-decoration-none text-dark">
                                        <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                    </a>
                                @else
                                    <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                @endif
                            </td>
                            <td class="text-end fw-bold">${{ number_format($r['balance'], 2) }}</td>
                        </tr>
                        @endforeach
                        </tbody>
                        <tfoot class="fw-bold table-light"><tr><td>TOTAL LIABILITIES</td><td class="text-end">${{ number_format($data['total_liabilities'] ?? 0, 2) }}</td></tr></tfoot>
                    </table>
                    <h6 class="fw-bold text-success mb-2">EQUITY</h6>
                    <table class="table table-sm small mb-3 table-hover">
                        <tbody>
                        @foreach($data['equity'] ?? [] as $r)
                        @php
                            $eqUrl = !empty($r['id']) ? route('finance.reports.account_ledger', ['account_id' => $r['id'], 'from' => '1970-01-01', 'to' => $filters['as_of']]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(!empty($r['id']))
                            ondblclick="window.location.href='{{ $eqUrl }}';"
                            title="Double-click to view ledger details for {{ $r['name'] }}"
                            style="cursor: pointer;"
                            @endif>
                            <td>
                                @if(!empty($r['id']))
                                    <a href="{{ $eqUrl }}" class="text-decoration-none text-dark">
                                        <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                    </a>
                                @else
                                    <span class="font-monospace text-primary small">{{ $r['code'] }}</span> &mdash; {{ $r['name'] }}
                                @endif
                            </td>
                            <td class="text-end">${{ number_format($r['balance'], 2) }}</td>
                        </tr>
                        @endforeach
                        <tr><td>Retained Earnings</td><td class="text-end text-success">${{ number_format($data['retained_earnings'] ?? 0, 2) }}</td></tr>
                        </tbody>
                        <tfoot class="fw-bold table-light"><tr><td>TOTAL EQUITY</td><td class="text-end">${{ number_format(($data['total_equity'] ?? 0) + ($data['retained_earnings'] ?? 0), 2) }}</td></tr></tfoot>
                    </table>
                </div>
            </div>

        @elseif($reportType === 'cash_flow')
            {{-- Cash Flow --}}
            <table class="table table-hover align-middle small mb-0">
                <tbody>
                    <tr class="table-light fw-bold text-primary"><td colspan="2" class="ps-3">OPERATING ACTIVITIES</td></tr>
                    @foreach($data['operating'] ?? [] as $l)
                    @php
                        $opUrl = !empty($l['id']) ? route('finance.reports.account_ledger', ['account_id' => $l['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($l['id']))
                        ondblclick="window.location.href='{{ $opUrl }}';"
                        title="Double-click to view ledger details for {{ $l['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            @if(!empty($l['id']))
                                <a href="{{ $opUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $l['name'] }}</a>
                            @else
                                {{ $l['name'] }}
                            @endif
                            @if(!empty($l['code'])) <span class="text-muted small">({{ $l['code'] }})</span> @endif
                        </td>
                        <td class="text-end fw-bold">${{ number_format($l['balance'], 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="fw-bold border-top text-primary"><td class="ps-3">Net Operating:</td><td class="text-end">${{ number_format($data['net_operating'] ?? 0, 2) }}</td></tr>
                    <tr class="table-light fw-bold text-success"><td colspan="2" class="ps-3 pt-3">INVESTING ACTIVITIES</td></tr>
                    @foreach($data['investing'] ?? [] as $l)
                    @php
                        $invUrl = !empty($l['id']) ? route('finance.reports.account_ledger', ['account_id' => $l['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($l['id']))
                        ondblclick="window.location.href='{{ $invUrl }}';"
                        title="Double-click to view ledger details for {{ $l['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            @if(!empty($l['id']))
                                <a href="{{ $invUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $l['name'] }}</a>
                            @else
                                {{ $l['name'] }}
                            @endif
                            @if(!empty($l['code'])) <span class="text-muted small">({{ $l['code'] }})</span> @endif
                        </td>
                        <td class="text-end fw-bold">${{ number_format($l['balance'], 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="fw-bold border-top text-success"><td class="ps-3">Net Investing:</td><td class="text-end">${{ number_format($data['net_investing'] ?? 0, 2) }}</td></tr>
                    <tr class="table-light fw-bold"><td colspan="2" class="ps-3 pt-3">FINANCING ACTIVITIES</td></tr>
                    @foreach($data['financing'] ?? [] as $l)
                    @php
                        $finUrl = !empty($l['id']) ? route('finance.reports.account_ledger', ['account_id' => $l['id'], 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                    @endphp
                    <tr class="clickable-row"
                        @if(!empty($l['id']))
                        ondblclick="window.location.href='{{ $finUrl }}';"
                        title="Double-click to view ledger details for {{ $l['name'] }}"
                        style="cursor: pointer;"
                        @endif>
                        <td class="ps-4">
                            @if(!empty($l['id']))
                                <a href="{{ $finUrl }}" class="text-decoration-none text-dark fw-semibold">{{ $l['name'] }}</a>
                            @else
                                {{ $l['name'] }}
                            @endif
                            @if(!empty($l['code'])) <span class="text-muted small">({{ $l['code'] }})</span> @endif
                        </td>
                        <td class="text-end fw-bold">${{ number_format($l['balance'], 2) }}</td>
                    </tr>
                    @endforeach
                    <tr class="fw-bold border-top"><td class="ps-3">Net Financing:</td><td class="text-end">${{ number_format($data['net_financing'] ?? 0, 2) }}</td></tr>
                    <tr class="fw-bold fs-5 bg-dark text-white border-top-2"><td class="ps-3 py-3">CLOSING CASH:</td><td class="text-end pe-3">${{ number_format($data['closing_cash'] ?? 0, 2) }}</td></tr>
                </tbody>
            </table>

        @elseif(in_array($reportType, ['general_ledger', 'account_ledger']))
            {{-- General / Account Ledger --}}
            @forelse($data as $ledger)
            @php
                $glAccountUrl = route('finance.reports.account_ledger', ['account_id' => $ledger['account']->id, 'from' => $filters['from'], 'to' => $filters['to']]);
            @endphp
            <div class="mb-4 border rounded p-3">
                <div class="bg-light p-2 rounded mb-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <a href="{{ $glAccountUrl }}" class="text-decoration-none">
                            <span class="font-monospace text-primary">{{ $ledger['account']->code }}</span> &mdash; {{ $ledger['account']->name }}
                        </a>
                    </h6>
                    <span class="small text-muted">Closing: ${{ number_format($ledger['closing_balance'], 2) }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0 table-hover">
                        <thead class="table-light"><tr><th>Date</th><th>Voucher</th><th>Description</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
                        <tbody>
                            @forelse($ledger['lines'] as $line)
                            @php
                                $lineVoucherUrl = $line->entry?->id ? route('erp.journal-entries.show', $line->entry->id) : '#';
                            @endphp
                            <tr class="clickable-row"
                                @if($line->entry?->id)
                                ondblclick="window.location.href='{{ $lineVoucherUrl }}';"
                                title="Double-click to view journal voucher {{ $line->voucher_no }}"
                                style="cursor: pointer;"
                                @endif>
                                <td>{{ $line->date }}</td>
                                <td class="font-monospace fw-bold">
                                    @if($line->entry?->id)
                                        <a href="{{ $lineVoucherUrl }}" class="text-decoration-none text-danger">{{ $line->voucher_no }}</a>
                                    @else
                                        {{ $line->voucher_no }}
                                    @endif
                                </td>
                                <td>{{ $line->description }}</td>
                                <td class="text-end text-success fw-semibold">${{ number_format($line->debit, 2) }}</td>
                                <td class="text-end text-primary fw-semibold">${{ number_format($line->credit, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-2">No transactions in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @empty
            <div class="alert alert-info">No ledger data found for the selected period.</div>
            @endforelse

        @elseif($reportType === 'journal_report')
            {{-- Journal Report --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Voucher</th><th>Account</th><th>Description</th><th class="text-end">Debit</th><th class="text-end">Credit</th></tr></thead>
                    <tbody>
                        @forelse($data as $line)
                        @php
                            $jVoucherUrl = optional($line->entry)->id ? route('erp.journal-entries.show', $line->entry->id) : '#';
                            $jAccountUrl = $line->account ? route('finance.reports.account_ledger', ['account_id' => $line->account->id, 'from' => $filters['from'], 'to' => $filters['to']]) : '#';
                        @endphp
                        <tr class="clickable-row"
                            @if(optional($line->entry)->id)
                            ondblclick="window.location.href='{{ $jVoucherUrl }}';"
                            title="Double-click to view journal entry voucher"
                            style="cursor: pointer;"
                            @endif>
                            <td>{{ optional($line->entry)->entry_date?->format('Y-m-d') }}</td>
                            <td class="font-monospace fw-bold">
                                @if(optional($line->entry)->id)
                                    <a href="{{ $jVoucherUrl }}" class="text-decoration-none text-danger">
                                        {{ $line->entry->entry_number ?? $line->entry->voucher_no }}
                                    </a>
                                @else
                                    {{ optional($line->entry)->voucher_no }}
                                @endif
                            </td>
                            <td>
                                @if($line->account)
                                    <a href="{{ $jAccountUrl }}" class="text-decoration-none text-dark">
                                        <span class="font-monospace text-primary small">{{ $line->account->code }}</span> {{ $line->account->name }}
                                    </a>
                                @else
                                    &mdash;
                                @endif
                            </td>
                            <td>{{ $line->description }}</td>
                            <td class="text-end text-success fw-semibold">${{ number_format($line->debit, 2) }}</td>
                            <td class="text-end text-primary fw-semibold">${{ number_format($line->credit, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No journal lines found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @elseif($reportType === 'cost_center_pl')
            {{-- Cost Center P&L --}}
            @if(empty($data['rows']))
                <div class="alert alert-info">No cost center data found for the selected period.</div>
            @else
                @foreach($data['rows'] as $cc)
                @php
                    $ccName   = optional($cc['cost_center'] ?? null)->name ?? $cc['name'] ?? 'Cost Center';
                    $ccCode   = optional($cc['cost_center'] ?? null)->code ?? '';
                    $ccRev    = (float)($cc['revenue'] ?? $cc['total_credit'] ?? 0);
                    $ccExp    = (float)($cc['expense']  ?? $cc['total_debit']  ?? 0);
                    $ccNet    = (float)($cc['profit']   ?? ($ccRev - $ccExp));
                @endphp
                <div class="card border-0 shadow-none mb-3 rounded-3 overflow-hidden">
                    <div class="card-header bg-light border-0 d-flex justify-content-between align-items-center py-2 px-3">
                        <h6 class="fw-bold mb-0">
                            @if($ccCode)<span class="font-monospace text-primary small me-2">{{ $ccCode }}</span>@endif
                            {{ $ccName }}
                        </h6>
                        <span class="badge bg-{{ $ccNet >= 0 ? 'success' : 'danger' }} bg-opacity-10 text-{{ $ccNet >= 0 ? 'success' : 'danger' }} border border-{{ $ccNet >= 0 ? 'success' : 'danger' }}">
                            Net: ${{ number_format($ccNet, 2) }}
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="row g-0 text-center">
                            <div class="col border-end py-3">
                                <div class="text-muted small fw-semibold mb-1">Revenue</div>
                                <div class="fw-bold text-primary fs-6">${{ number_format($ccRev, 2) }}</div>
                            </div>
                            <div class="col border-end py-3">
                                <div class="text-muted small fw-semibold mb-1">Expenses</div>
                                <div class="fw-bold text-danger fs-6">${{ number_format($ccExp, 2) }}</div>
                            </div>
                            <div class="col py-3">
                                <div class="text-muted small fw-semibold mb-1">Net Profit / Loss</div>
                                <div class="fw-bold {{ $ccNet >= 0 ? 'text-success' : 'text-danger' }} fs-6">${{ number_format($ccNet, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            @endif

        @elseif($reportType === 'financial_summary')
            {{-- Financial Summary --}}
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="card border-0 bg-primary text-white"><div class="card-body text-center"><p class="small mb-1">Revenue</p><h4 class="fw-bold">${{ number_format($data['revenue'] ?? 0, 2) }}</h4></div></div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-danger text-white"><div class="card-body text-center"><p class="small mb-1">Expenses</p><h4 class="fw-bold">${{ number_format($data['expense'] ?? 0, 2) }}</h4></div></div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-{{ ($data['net_income'] ?? 0) >= 0 ? 'success' : 'danger' }} text-white"><div class="card-body text-center"><p class="small mb-1">Net Income</p><h4 class="fw-bold">${{ number_format($data['net_income'] ?? 0, 2) }}</h4></div></div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 bg-info text-white"><div class="card-body text-center"><p class="small mb-1">Profit Margin</p><h4 class="fw-bold">{{ number_format($data['profit_margin'] ?? 0, 1) }}%</h4></div></div>
                </div>
            </div>
            @if(!empty($data['kpis']))
            <div class="table-responsive mt-4">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light"><tr><th class="ps-3">KPI Name</th><th>Description</th><th class="text-end pe-3">Value</th></tr></thead>
                    <tbody>
                        @foreach($data['kpis'] as $kpi)
                        <tr><td class="ps-3 fw-bold">{{ $kpi['name'] }}</td><td class="text-muted">{{ $kpi['description'] }}</td><td class="text-end pe-3 fw-bold">{{ is_numeric($kpi['value']) ? (strpos($kpi['name'], 'Margin') !== false || strpos($kpi['name'], 'Rate') !== false ? number_format($kpi['value'], 2).'%' : '$'.number_format($kpi['value'], 2)) : $kpi['value'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

        @else
            <div class="alert alert-warning">Unknown report type: {{ $reportType }}</div>
        @endif

        <!-- Print Footer -->
        <div class="d-none d-print-block mt-5 pt-4">
            <div class="row text-center small text-muted">
                <div class="col-4"><hr class="mx-4"><p class="mb-0">Prepared By</p><p class="fw-bold">{{ auth()->user()->name }}</p></div>
                <div class="col-4"><p class="mt-3">Report Date: {{ date('d M Y H:i') }}</p></div>
                <div class="col-4"><hr class="mx-4"><p class="mb-0">Authorized Signature</p><p class="fw-bold">Chief Financial Officer</p></div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    body { background: #fff !important; color: #000 !important; }
    .no-print { display: none !important; }
    /* Enable true multi-page print flow (General Ledger, Journal Entries, Account Ledger)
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

    /* Fix 2 — Financial Summary 4 cards horizontal in A4 Portrait (PRESERVED UNCHANGED)
       Bootstrap .col-md-3 (25% width) only activates at min-width:768px.
       A4 Portrait print width (~643px CSS pixels) falls below that breakpoint, causing
       the four summary cards to stack. A4 Landscape (~934px) already works correctly.
       This print-only override keeps the four cards in a single horizontal row for Portrait.
       Screen/UI and Landscape layout are completely unaffected. */
    .row.g-3 > .col-md-3 {
        flex: 0 0 25% !important;
        width: 25% !important;
        max-width: 25% !important;
    }
}
</style>

<script>
function exportTableToCSV(filename) {
    var csv = [];
    var rows = document.querySelectorAll("table tr");
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
        if (cols.length === 0) continue;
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

// Trial Balance client-side search — active only when customReportTable exists (trial_balance result)
(function () {
    'use strict';

    var searchInput    = document.getElementById('customReportTBSearch');
    var clearBtn       = document.getElementById('customReportTBClearBtn');
    var countIndicator = document.getElementById('customReportTBCount');
    var table          = document.getElementById('customReportTable');

    // Guard: exit immediately for all non-trial-balance report types
    if (!searchInput || !table) { return; }

    var tableBody = table.querySelector('tbody');
    if (!tableBody) { return; }

    // Capture only data rows (excludes tfoot total row)
    var rows = tableBody.querySelectorAll('tr.clickable-row');

    function filterTable() {
        var query   = searchInput.value.trim().toLowerCase();
        var visible = 0;

        if (clearBtn) {
            clearBtn.style.display = query ? 'inline-block' : 'none';
        }

        rows.forEach(function (row) {
            var match = !query || row.textContent.toLowerCase().indexOf(query) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) { visible++; }
        });

        if (countIndicator) {
            countIndicator.textContent = query
                ? 'Showing ' + visible + ' of ' + rows.length +
                  ' accounts (Totals below remain complete)'
                : '';
        }
    }

    searchInput.addEventListener('input', filterTable);

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            filterTable();
            searchInput.focus();
        });
    }

    // Print: show all rows before printing so the printed output is complete,
    // then re-apply the active filter after printing completes.
    // This avoids any broad @media print CSS change — all logic stays in JS.
    window.addEventListener('beforeprint', function () {
        rows.forEach(function (row) { row.style.display = ''; });
    });
    window.addEventListener('afterprint', function () {
        filterTable();
    });
}());
</script>
@endsection
