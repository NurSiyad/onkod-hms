@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('erp.coa.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Chart of Accounts
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-sitemap text-primary me-2"></i> Account Details: {{ $account->name }}
            </h2>
            <p class="text-muted small mb-0">Code: <code class="text-primary fw-semibold">{{ $account->code }}</code></p>
        </div>
        <div class="d-flex gap-2">
            @if($account->status === 'inactive' && (auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.reactivate')))
            <form action="{{ route('erp.coa.reactivate', $account->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Reactivate account {{ $account->code }} — {{ $account->name }}?')">
                @csrf
                <button type="submit" class="btn btn-success shadow-sm">
                    <i class="fa-solid fa-rotate-left me-1"></i> Re-activate Account
                </button>
            </form>
            @endif
            @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('erp_coa.edit'))
            <a href="{{ route('erp.coa.edit', $account->id) }}" class="btn btn-primary shadow-sm">
                <i class="fa-solid fa-pen me-1"></i> Edit Account
            </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Account Attributes Card -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-semibold mb-0">Account Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Account Name</span>
                                <span class="fw-semibold text-dark">{{ $account->name }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Account Code</span>
                                <code class="text-primary fw-semibold fs-6">{{ $account->code }}</code>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Account Type</span>
                                <div class="mt-1">
                                    @php
                                        $typeColors = ['asset'=>'primary','liability'=>'danger','equity'=>'success','revenue'=>'info','expense'=>'warning'];
                                        $tc = $typeColors[strtolower($account->type)] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $tc }} bg-opacity-10 text-{{ $tc }} border border-{{ $tc }} border-opacity-25 text-capitalize">{{ $account->type }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Account Group</span>
                                <span class="fw-semibold text-dark">{{ $account->group->name ?? '—' }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Parent Account</span>
                                <span class="text-dark">{{ $account->parent ? ($account->parent->name . ' (' . $account->parent->code . ')') : '—' }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Opening Balance</span>
                                <span class="fw-medium text-dark">${{ number_format($account->opening_balance, 2) }}</span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Current Balance</span>
                                <span class="fw-bold text-{{ $account->current_balance >= 0 ? 'success' : 'danger' }}">
                                    ${{ number_format($account->current_balance, 2) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-2 border rounded bg-light bg-opacity-25">
                                <span class="text-muted d-block small text-uppercase fw-semibold mb-1" style="font-size: 0.75rem;">Status / COA Type</span>
                                <div class="d-flex gap-1 mt-1 flex-wrap">
                                    @if($account->status === 'active')
                                        <span class="badge bg-success bg-opacity-10 text-success"><i class="fa-solid fa-circle-dot me-1"></i>Active</span>
                                    @elseif($account->status === 'locked')
                                        <span class="badge bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-lock me-1"></i>Locked</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                                    @endif

                                    @if($account->is_coa_only)
                                        <span class="badge bg-info bg-opacity-10 text-info">COA Only</span>
                                    @else
                                        <span class="badge bg-light text-dark border">Payment Method</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @if($account->description)
                    <div class="mt-3 pt-3 border-top">
                        <label class="form-label text-muted small uppercase fw-bold">Description</label>
                        <p class="mb-0 text-dark small bg-light p-2 rounded-2">{{ $account->description }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Ledger Postings Table -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-semibold mb-0">Ledger Postings</h5>
                    <span class="badge bg-light text-dark border">{{ $journalLines->count() }} Entry(ies)</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Date</th>
                                    <th>Journal #</th>
                                    <th>Reference</th>
                                    <th>Description</th>
                                    <th class="text-end">Debit ($)</th>
                                    <th class="text-end">Credit ($)</th>
                                    <th class="text-end pe-3">Running Balance ($)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    // journalLines is already sorted chronologically (oldest first) from the controller
                                    $hasOpeningEntry = $journalLines->contains(function ($line) {
                                        return $line->entry && $line->entry->source_module === 'opening_balance';
                                    });
                                    $isDebitIncrease = in_array(strtolower($account->type), ['asset', 'expense']);

                                    // Pre-compute running balance for every line in chronological order
                                    $runningBal = $hasOpeningEntry ? 0.00 : (float) $account->opening_balance;
                                    foreach ($journalLines as $line) {
                                        $d = (float) $line->debit;
                                        $c = (float) $line->credit;
                                        if ($isDebitIncrease) {
                                            $runningBal += $d - $c;
                                        } else {
                                            $runningBal += $c - $d;
                                        }
                                        $line->_runningBalance = $runningBal;
                                    }

                                    // Display newest-first
                                    $displayLines = $journalLines->reverse();
                                    $openingBalanceRow = $hasOpeningEntry ? null : (float) $account->opening_balance;
                                @endphp
                                @foreach($displayLines as $line)
                                @php
                                    $debit = (float) $line->debit;
                                    $credit = (float) $line->credit;
                                @endphp
                                <tr>
                                    <td class="ps-3 text-muted small">{{ $line->entry && $line->entry->entry_date ? $line->entry->entry_date->format('M d, Y') : $line->created_at->format('M d, Y') }}</td>
                                    <td>
                                        @if($line->entry)
                                        <code class="text-primary fw-semibold">{{ $line->entry->entry_number }}</code>
                                        @else
                                        —
                                        @endif
                                    </td>
                                    <td>
                                        @if($line->entry)
                                        <span class="badge bg-light text-dark border small text-capitalize">
                                            {{ str_replace('_', ' ', $line->entry->source_module) }}
                                        </span>
                                        @if($line->entry->reference_number)
                                        <div class="text-muted small">{{ $line->entry->reference_number }}</div>
                                        @endif
                                        @else
                                        —
                                        @endif
                                    </td>
                                    <td class="fw-semibold">
                                        @php
                                            $mainDesc  = $line->formatted_description;
                                            $rawPerson = $line->related_person;

                                            // Suppress "User:" entries (admin/creator fallback)
                                            if ($rawPerson && str_starts_with($rawPerson, 'User:')) {
                                                $rawPerson = null;
                                            }

                                            // If related person is present, strip trailing " – Person Name" or " to Person Name" from $mainDesc to avoid duplication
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
                                        {{ $mainDesc }}
                                        @if($rawPerson)
                                            <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>{{ $rawPerson }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-success fw-medium">
                                        {{ $debit > 0 ? '$' . number_format($debit, 2) : '—' }}
                                    </td>
                                    <td class="text-end text-danger fw-medium">
                                        {{ $credit > 0 ? '$' . number_format($credit, 2) : '—' }}
                                    </td>
                                    <td class="text-end pe-3 fw-bold text-dark">
                                        ${{ number_format($line->_runningBalance, 2) }}
                                    </td>
                                </tr>
                                @endforeach
                                @if($openingBalanceRow !== null)
                                <tr>
                                    <td class="ps-3 text-muted small">—</td>
                                    <td class="text-muted small">—</td>
                                    <td class="text-muted small">Opening Balance</td>
                                    <td class="fw-semibold">Opening Balance</td>
                                    <td class="text-end text-muted">—</td>
                                    <td class="text-end text-muted">—</td>
                                    <td class="text-end pe-3 fw-bold">${{ number_format($openingBalanceRow, 2) }}</td>
                                </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
