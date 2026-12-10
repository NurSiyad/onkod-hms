@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('erp.journal-entries.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-file-invoice me-2" style="color:#7c3aed"></i>{{ $entry->entry_number }}</h2>
            <p class="text-muted small mb-0">Journal Entry Detail</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background:rgba(124,58,237,0.08)">
                    <h5 class="mb-0 fw-semibold" style="color:#7c3aed"><i class="fa-solid fa-list-check me-2"></i>Journal Lines</h5>
                    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print">
                        <i class="fa-solid fa-print me-1"></i> Print
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Account Code</th>
                                    <th>Account Name</th>
                                    <th>Description</th>
                                    <th class="text-end">Debit</th>
                                    <th class="text-end">Credit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($entry->lines as $line)
                                <tr>
                                    <td>
                                        @if($line->account)
                                            <a href="{{ route('erp.ledger.index', ['account_id' => $line->account->id]) }}" class="text-decoration-none">
                                                <code class="text-primary">{{ $line->account->code }}</code>
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="fw-medium">
                                        @if($line->account)
                                            <a href="{{ route('erp.ledger.index', ['account_id' => $line->account->id]) }}" class="text-decoration-none text-dark">
                                                {{ $line->account->name }}
                                            </a>
                                        @else
                                            Unknown Account
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ $line->description ?? '—' }}</td>
                                    <td class="text-end fw-medium {{ $line->debit > 0 ? 'text-primary' : 'text-muted' }}">
                                        {{ $line->debit > 0 ? number_format($line->debit, 2) : '—' }}
                                    </td>
                                    <td class="text-end fw-medium {{ $line->credit > 0 ? 'text-success' : 'text-muted' }}">
                                        {{ $line->credit > 0 ? number_format($line->credit, 2) : '—' }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td colspan="3" class="text-end">TOTAL</td>
                                    <td class="text-end text-primary">{{ number_format($entry->lines->sum('debit'), 2) }}</td>
                                    <td class="text-end text-success">{{ number_format($entry->lines->sum('credit'), 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                @if($entry->isBalanced())
                <div class="card-footer bg-success bg-opacity-10 border-0 text-success text-center small">
                    <i class="fa-solid fa-circle-check me-1"></i> This entry is balanced
                </div>
                @else
                <div class="card-footer bg-danger bg-opacity-10 border-0 text-danger text-center small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> WARNING: This entry is NOT balanced!
                </div>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header py-3" style="background:rgba(124,58,237,0.08)">
                    <h5 class="mb-0 fw-semibold" style="color:#7c3aed"><i class="fa-solid fa-circle-info me-2"></i>Entry Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tbody>
                            <tr>
                                <td class="text-muted fw-semibold">Voucher #</td>
                                <td class="fw-bold" style="color:#7c3aed">{{ $entry->entry_number }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Date</td>
                                <td>{{ $entry->entry_date->format('F j, Y') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Period</td>
                                <td>{{ $entry->period->name ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Fiscal Year</td>
                                <td>{{ $entry->period->fiscalYear->name ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Type</td>
                                <td>
                                    @if($entry->is_manual)
                                        <span class="badge bg-primary bg-opacity-10 text-primary">Manual Entry</span>
                                    @else
                                        <span class="badge bg-success bg-opacity-10 text-success text-capitalize">{{ str_replace('_', ' ', $entry->source_module) }}</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Reference</td>
                                <td>{{ $entry->reference_number ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Description</td>
                                <td>{{ $entry->description }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Posted By</td>
                                <td>{{ $entry->creator->name ?? 'System' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted fw-semibold">Posted At</td>
                                <td class="small">{{ $entry->created_at->format('M d, Y H:i') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
