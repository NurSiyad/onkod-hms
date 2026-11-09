@extends('layouts.app')

@section('title', 'Account Details - ' . $account->name)

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('accounts.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-building-columns text-danger me-2"></i> {{ $account->name }}
            </h2>
            <span class="badge mt-2 bg-{{ $account->type == 'asset' ? 'success' : ($account->type == 'income' ? 'primary' : 'warning text-dark') }}">
                {{ ucfirst($account->type) }} Account
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('accounts.deposit', $account) }}" class="btn btn-outline-success shadow-sm">
                <i class="fa-solid fa-circle-plus me-1"></i> Deposit
            </a>
            <a href="{{ route('accounts.withdraw', $account) }}" class="btn btn-outline-danger shadow-sm">
                <i class="fa-solid fa-circle-minus me-1"></i> Withdraw
            </a>
            <a href="{{ route('accounts.statement', $account) }}" class="btn btn-outline-primary shadow-sm">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Statement
            </a>
            <a href="{{ route('accounts.edit', $account) }}" class="btn btn-outline-secondary shadow-sm">
                <i class="fa-solid fa-pen me-1"></i> Edit Account
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Balance Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-wallet fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Current Balance</p>
                        <h4 class="fw-bold mb-0 text-{{ $computedBalance >= 0 ? 'success' : 'danger' }}">
                            ${{ number_format($computedBalance, 2) }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Income Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-circle-arrow-down fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Incoming (Inflow)</p>
                        <h4 class="fw-bold mb-0 text-primary">
                            ${{ number_format($totalIncome, 2) }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Expenses Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px">
                        <i class="fa-solid fa-circle-arrow-up fs-5"></i>
                    </div>
                    <div>
                        <p class="mb-0 text-muted small">Total Outgoing (Outflow)</p>
                        <h4 class="fw-bold mb-0 text-danger">
                            ${{ number_format($totalExpense, 2) }}
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Ledger Card -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white border-bottom pt-4 pb-2">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check text-danger me-2"></i> Transaction Ledger</h5>
        </div>
        <div class="card-body p-0">
            @if($transactions->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fa-solid fa-receipt fs-1 text-light mb-3 d-block"></i>
                    <h5 class="fw-semibold text-dark">No Transactions Found</h5>
                    <p class="small mb-0">Transactions will be recorded here when billing or expenses are processed.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 datatable" data-ordering="false">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Date / Time</th>
                                <th>Reference Type</th>
                                <th>Description</th>
                                <th class="text-end">Debit (Inflow) ($)</th>
                                <th class="text-end">Credit (Outflow) ($)</th>
                                <th class="text-end">Running Balance ($)</th>
                                <th>Recorded By</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transactions as $tx)
                            <tr>
                                <td class="ps-4 text-muted small">{{ $tx->created_at->format('M d, Y h:i A') }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border small text-capitalize">
                                        {{ strtolower(class_basename($tx->reference_type ?: 'Manual')) }}
                                    </span>
                                </td>
                                <td class="fw-semibold">
                                    @php
                                        $mainDesc  = $tx->formatted_description;
                                        $rawPerson = $tx->related_person;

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
                                    {{ $tx->type === 'income' ? '$' . number_format($tx->amount, 2) : '—' }}
                                </td>
                                <td class="text-end text-danger fw-medium">
                                    {{ $tx->type === 'expense' ? '$' . number_format($tx->amount, 2) : '—' }}
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    ${{ number_format($tx->running_balance, 2) }}
                                </td>
                                <td class="text-muted small">{{ $tx->creator->name ?? 'System' }}</td>
                                <td class="text-center">
                                    <a href="{{ route('accounts.transactions.show', [$account, $tx]) }}" class="btn btn-sm btn-outline-info me-1" title="View">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @if(is_null($tx->reference_type))
                                        <a href="{{ route('accounts.transactions.edit', [$account, $tx]) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form action="{{ route('accounts.transactions.destroy', [$account, $tx]) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this transaction? This will reverse its effect on the balance.')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-outline-secondary me-1" disabled title="System-generated transaction (Edit disabled)">
                                            <i class="fa-solid fa-pen-to-square text-muted"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary" disabled title="System-generated transaction (Delete disabled)">
                                            <i class="fa-solid fa-trash text-muted"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if($transactions->hasPages())
        <div class="card-footer bg-white border-top pt-3 pb-3">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
