@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-book-open text-purple me-2" style="color:#7c3aed"></i>Journal Entries</h2>
            <p class="text-muted small mb-0">General Ledger transaction history</p>
        </div>
        @if(auth()->user()->isRootAdmin() || auth()->user()->canShowAction('accounts.create'))
        <a href="{{ route('erp.journal-entries.create') }}" class="btn shadow-sm" style="background:#7c3aed;color:#fff">
            <i class="fa-solid fa-plus me-1"></i> New Journal Entry
        </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:rgba(124,58,237,0.1);color:#7c3aed;flex-shrink:0">
                        <i class="fa-solid fa-receipt fs-6"></i>
                    </div>
                    <div><p class="mb-0 text-muted small">Total Entries</p><h5 class="fw-bold mb-0">{{ $stats['total'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0">
                        <i class="fa-solid fa-hand-point-up fs-6"></i>
                    </div>
                    <div><p class="mb-0 text-muted small">Manual Entries</p><h5 class="fw-bold mb-0">{{ $stats['manual'] }}</h5></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0">
                        <i class="fa-solid fa-robot fs-6"></i>
                    </div>
                    <div><p class="mb-0 text-muted small">System-Posted</p><h5 class="fw-bold mb-0">{{ $stats['auto'] }}</h5></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('erp.journal-entries.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Voucher #, description...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Source</label>
                    <select name="source_module" class="form-select form-select-sm">
                        <option value="">All Sources</option>
                        <option value="manual" {{ request('source_module')==='manual'?'selected':'' }}>Manual</option>
                        <option value="billing" {{ request('source_module')==='billing'?'selected':'' }}>Billing</option>
                        <option value="billing_payment" {{ request('source_module')==='billing_payment'?'selected':'' }}>Billing Payment</option>
                        <option value="discount_adjustment" {{ request('source_module')==='discount_adjustment'?'selected':'' }}>Discount Adjustment</option>
                        <option value="discount_adjustment_reversal" {{ request('source_module')==='discount_adjustment_reversal'?'selected':'' }}>Discount Adjustment Reversal</option>
                        <option value="insurance_bad_debt_writeoff" {{ request('source_module')==='insurance_bad_debt_writeoff'?'selected':'' }}>Insurance Bad-Debt Write-Off</option>
                        <option value="pharmacy" {{ request('source_module')==='pharmacy'?'selected':'' }}>Pharmacy</option>
                        <option value="procurement" {{ request('source_module')==='procurement'?'selected':'' }}>Procurement (Invoices / OPB)</option>
                        <option value="vendor_payment" {{ request('source_module')==='vendor_payment'?'selected':'' }}>Vendor Payments</option>
                        <option value="payroll" {{ request('source_module')==='payroll'?'selected':'' }}>Payroll</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
                    <a href="{{ route('erp.journal-entries.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    @php
        $canShowActionsColumn = auth()->user()->isRootAdmin() 
            || auth()->user()->canShowAnyAction('systematic_journals.view', 'systematic_journals.edit', 'systematic_journals.delete') 
            || auth()->user()->hasAnyPermission('erp.view', 'erp.edit', 'erp.delete');
    @endphp

    {{-- Table --}}
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Voucher #</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Period</th>
                            <th>Source</th>
                            <th class="text-end">Total Debit</th>
                            <th>Posted By</th>
                            @if($canShowActionsColumn)
                            <th class="text-center">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                        <tr>
                            <td>
                                <a href="{{ route('erp.journal-entries.show', $entry->id) }}" class="fw-semibold text-decoration-none" style="color:#7c3aed">
                                    {{ $entry->entry_number }}
                                </a>
                            </td>
                            <td>{{ $entry->entry_date->format('M d, Y') }}</td>
                            <td>
                                @php
                                    $mainDesc  = $entry->formatted_description;
                                    $rawPerson = $entry->related_person;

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
                                <div class="fw-semibold">{{ $mainDesc }}</div>
                                @if($rawPerson)
                                    <div class="text-muted small fw-normal mt-1"><i class="fa-solid fa-user me-1 text-primary" style="font-size:0.75rem;"></i>{{ $rawPerson }}</div>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $entry->period->name ?? '—' }}</td>
                            <td>
                                @if($entry->is_manual)
                                    <span class="badge bg-primary bg-opacity-10 text-primary">Manual</span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success text-capitalize">{{ str_replace('_', ' ', $entry->source_module) }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-medium">{{ number_format($entry->lines->sum('debit'), 2) }}</td>
                            <td class="small">{{ $entry->creator->name ?? 'System' }}</td>
                            @if($canShowActionsColumn)
                            <td class="text-center">
                                <div class="d-flex gap-1 justify-content-center">
                                    @if($entry->is_manual)
                                        <!-- Manual View -->
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('erp.view'))
                                        <a href="{{ route('erp.journal-entries.show', $entry->id) }}" class="btn btn-sm btn-outline-secondary" title="View" data-bs-toggle="tooltip">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        @endif

                                        <!-- Manual Edit -->
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('erp.edit'))
                                        <a href="{{ route('erp.journal-entries.edit', $entry->id) }}" class="btn btn-sm btn-outline-primary" title="Edit" data-bs-toggle="tooltip">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        @endif

                                        <!-- Manual Delete -->
                                        @if(auth()->user()->isRootAdmin() || auth()->user()->hasPermission('erp.delete'))
                                        <form action="{{ route('erp.journal-entries.destroy', $entry->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this manual journal entry?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete" data-bs-toggle="tooltip">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    @else
                                        <!-- Systematic View -->
                                        @if(auth()->user()->canShowAction('systematic_journals.view'))
                                        <a href="{{ route('erp.journal-entries.show', $entry->id) }}" class="btn btn-sm btn-outline-secondary" title="View" data-bs-toggle="tooltip">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        @endif

                                        <!-- Systematic Edit (Protected UI Indicator) -->
                                        @if(auth()->user()->canShowAction('systematic_journals.edit'))
                                        <button class="btn btn-sm btn-outline-secondary" disabled title="Edit" data-bs-toggle="tooltip" style="opacity: 0.5; cursor: not-allowed;">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        @endif

                                        <!-- Systematic Delete (Protected UI Indicator) -->
                                        @if(auth()->user()->canShowAction('systematic_journals.delete'))
                                        <button class="btn btn-sm btn-outline-secondary" disabled title="Delete" data-bs-toggle="tooltip" style="opacity: 0.5; cursor: not-allowed;">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $canShowActionsColumn ? 8 : 7 }}" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-book-open fs-3 d-block mb-2"></i>
                                No journal entries found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($entries->hasPages())
        <div class="card-footer bg-white border-0">
            {{ $entries->links() }}
        </div>
        @endif
    </div>
</div>

<script>
$(document).ready(function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
});
</script>
@endsection
