@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-magnifying-glass-chart text-dark me-2"></i>General Ledger</h2>
            <p class="text-muted small mb-0">Account transaction history and trial balance</p>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Filter Panel --}}
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-dark text-white py-3">
            <h5 class="mb-0"><i class="fa-solid fa-filter me-2"></i>Ledger Query</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('erp.ledger.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select" id="accountSelect">
                        <option value="">— Select Account —</option>
                        @foreach($groups as $group)
                            <optgroup label="{{ $group->name }} ({{ ucfirst($group->type) }})">
                                @foreach($accounts->where('group_id', $group->id) as $acc)
                                    <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                        {{ $acc->code }} — {{ $acc->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">From Date</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold">To Date</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-4 d-flex gap-2 align-items-end">
                    <button type="submit" class="btn btn-dark">
                        <i class="fa-solid fa-search me-1"></i> Run Ledger
                    </button>
                    <a href="{{ route('erp.ledger.index') }}" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Trial Balance View --}}
    @if(request('trial_balance') && $trialBalanceData)
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-info text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa-solid fa-scale-balanced me-2"></i>Trial Balance</h5>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-{{ $trialBalanceData['is_balanced'] ? 'success' : 'danger' }} px-3 py-2">
                    {{ $trialBalanceData['is_balanced'] ? '✓ Balanced' : '✗ Out of Balance' }}
                </span>
                <button onclick="window.print()" class="btn btn-sm btn-outline-light no-print">
                    <i class="fa-solid fa-print me-1"></i> Print
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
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
                        @forelse($trialBalanceData['rows'] as $row)
                        @php
                            $typeLabel = match(strtolower($row['type'])) {
                                'asset'     => 'Asset',
                                'liability' => 'Liability',
                                'equity'    => 'Equity',
                                'revenue'   => 'Income',
                                'expense'   => 'Expense',
                                default     => ucfirst($row['type'])
                            };
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <code class="text-primary small">{{ $row['code'] }}</code>
                            </td>
                            <td class="fw-medium">{{ $row['name'] }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $typeLabel }}</span>
                            </td>
                            <td class="text-end text-success fw-semibold">
                                {{ ($row['debit'] !== null && (float)$row['debit'] != 0) ? '$' . number_format($row['debit'], 2) : '-' }}
                            </td>
                            <td class="text-end text-primary fw-semibold pe-3">
                                {{ ($row['credit'] !== null && (float)$row['credit'] != 0) ? '$' . number_format($row['credit'], 2) : '-' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No journal movements found within this period.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-dark">
                        <tr class="fw-bold">
                            <td class="ps-3">TOTAL</td>
                            <td></td>
                            <td></td>
                            <td class="text-end text-success">${{ number_format($trialBalanceData['total_debit'], 2) }}</td>
                            <td class="text-end text-primary pe-3">${{ number_format($trialBalanceData['total_credit'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif


    {{-- Account Ledger --}}
    @if($account)
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header py-3 d-flex justify-content-between align-items-center bg-dark text-white">
            <div>
                <h5 class="mb-0">Ledger: <span class="fw-bold">{{ $account->code }} — {{ $account->name }}</span></h5>
                <small class="opacity-75">{{ ucfirst($account->type) }} | {{ $account->group->name ?? '' }}</small>
            </div>
            <button onclick="window.print()" class="btn btn-sm btn-outline-light no-print">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
        </div>

        {{-- Account Summary Bar --}}
        <div class="bg-light border-bottom px-4 py-3">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Opening Balance</p>
                    <h5 class="fw-bold mb-0">{{ number_format($openingBalance, 2) }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Total Debits</p>
                    <h5 class="fw-bold text-primary mb-0">{{ number_format($totals['debit'], 2) }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Total Credits</p>
                    <h5 class="fw-bold text-success mb-0">{{ number_format($totals['credit'], 2) }}</h5>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-1">Closing Balance</p>
                    <h5 class="fw-bold mb-0 {{ $runningBalance >= 0 ? '' : 'text-danger' }}">{{ number_format($runningBalance, 2) }}</h5>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            @if($ledgerLines->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-inbox fs-3 d-block mb-2"></i>
                    No transactions found for this account in the selected period.
                </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Voucher #</th>
                            <th>Narration</th>
                            <th>Period</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-light">
                            <td colspan="6" class="fw-semibold">Opening Balance</td>
                            <td class="text-end fw-bold">{{ number_format($openingBalance, 2) }}</td>
                        </tr>
                        @foreach($ledgerLines as $line)
                        <tr>
                            <td class="small">{{ $line->entry->entry_date->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('erp.journal-entries.show', $line->entry->id) }}" class="text-decoration-none fw-semibold" style="color:#7c3aed">
                                    {{ $line->entry->entry_number }}
                                </a>
                            </td>
                            <td class="small">
                                @php
                                    $mainDesc  = $line->formatted_description;
                                    $rawPerson = $line->related_person;

                                    if ($rawPerson && str_starts_with($rawPerson, 'User:')) {
                                        $rawPerson = null;
                                    }

                                    if ($rawPerson) {
                                        $personNameOnly = str_contains($rawPerson, ':') ? trim(substr($rawPerson, strpos($rawPerson, ':') + 1)) : $rawPerson;
                                        if (!empty($personNameOnly)) {
                                            $mainDesc = preg_replace('/(\s+to)?[\s\x{2013}\x{2014}\x{2012}\-–—]+\s*' . preg_quote($personNameOnly, '/') . '\s*$/iu', '', $mainDesc);
                                            $mainDesc = preg_replace('/\s+to\s+' . preg_quote($personNameOnly, '/') . '\s*$/iu', '', $mainDesc);
                                            $mainDesc = preg_replace('/\s+to$/i', '', $mainDesc);
                                            $mainDesc = trim($mainDesc);
                                        }
                                    }
                                @endphp
                                <span class="fw-semibold text-dark">{{ $mainDesc }}</span>
                                @if($rawPerson)
                                    <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>{{ $rawPerson }}</div>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $line->entry->period->name ?? '—' }}</td>
                            <td class="text-end fw-medium {{ $line->debit > 0 ? 'text-primary' : 'text-muted' }}">
                                {{ $line->debit > 0 ? number_format($line->debit, 2) : '—' }}
                            </td>
                            <td class="text-end fw-medium {{ $line->credit > 0 ? 'text-success' : 'text-muted' }}">
                                {{ $line->credit > 0 ? number_format($line->credit, 2) : '—' }}
                            </td>
                            <td class="text-end fw-bold {{ $line->running_balance >= 0 ? '' : 'text-danger' }}">
                                {{ number_format($line->running_balance, 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-dark fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">Closing Balance</td>
                            <td class="text-end">{{ number_format($totals['debit'], 2) }}</td>
                            <td class="text-end">{{ number_format($totals['credit'], 2) }}</td>
                            <td class="text-end">{{ number_format($runningBalance, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @endif
        </div>
    </div>
    @elseif(!request('trial_balance'))
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body text-center py-5 text-muted">
            <i class="fa-solid fa-magnifying-glass fs-3 d-block mb-3"></i>
            <h5>Select an account above to view its ledger</h5>
            <p class="small">You can also view the full Trial Balance using the button above.</p>
        </div>
    </div>
    @endif
</div>
@endsection
