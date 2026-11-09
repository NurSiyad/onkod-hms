@extends('layouts.app')

@section('title', 'Cost Center Performance')

@section('styles')
<style>
    @media print {
        body { background: #fff !important; color: #000 !important; }
        .no-print { display: none !important; }
        .card { box-shadow: none !important; border: none !important; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">

    {{-- Page Header --}}
    <div class="row mb-4 no-print">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="fw-bold text-dark mb-1">
                    <a href="{{ route('finance.cost_centers.index') }}" class="btn btn-outline-secondary btn-sm me-2">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    Cost Center Performance: {{ $costCenter->code }}
                </h2>
                <p class="text-muted mb-0 small">Performance tracking, ledger analysis, and cost/revenue breakdown.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <button onclick="window.print()" class="btn btn-outline-secondary me-2">
                    <i class="fa-solid fa-print me-1"></i> Print / PDF
                </button>
                @if(!$costCenter->is_system)
                <a href="{{ route('finance.cost_centers.edit', $costCenter) }}" class="btn btn-danger">
                    <i class="fa-solid fa-edit me-1"></i> Edit Details
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Info Cards Block --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small">Cost Center Name</div>
                    <h5 class="fw-bold text-dark mt-1">{{ $costCenter->name }}</h5>
                    <span class="badge bg-light text-dark border text-capitalize">Type: {{ $costCenter->type }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small">Department Associated</div>
                    <h5 class="fw-bold text-dark mt-1">{{ optional($costCenter->department)->name ?? 'None' }}</h5>
                    <span class="badge bg-light text-dark border">Code: {{ $costCenter->code }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small">Parent Cost Center</div>
                    <h5 class="fw-bold text-dark mt-1">{{ optional($costCenter->parent)->name ?? 'None (Top Level)' }}</h5>
                    <span class="badge bg-{{ $costCenter->is_active ? 'success' : 'danger' }}">{{ $costCenter->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <div class="text-muted small">System Locked</div>
                    <h5 class="fw-bold text-dark mt-1">{{ $costCenter->is_system ? 'Yes' : 'No' }}</h5>
                    <span class="text-muted small">Created: {{ $costCenter->created_at->format('Y-m-d') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Date Range Form (No Print) --}}
    <div class="card shadow-sm border-0 rounded-3 bg-white mb-4 no-print">
        <div class="card-body">
            <form action="{{ route('finance.cost_centers.show', $costCenter) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">From Date</label>
                    <input type="date" name="from" class="form-control bg-light" value="{{ $from }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted">To Date</label>
                    <input type="date" name="to" class="form-control bg-light" value="{{ $to }}">
                </div>
                <div class="col-md-4 d-flex">
                    <button type="submit" class="btn btn-danger w-100 me-2">Apply Period</button>
                    <a href="{{ route('finance.cost_centers.show', $costCenter) }}" class="btn btn-light border w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Print Header --}}
    <div class="d-none d-print-block mb-4">
        <div class="text-center">
            <h3 class="fw-bold mb-1">{{ env('APP_NAME', 'Hospital Management System') }}</h3>
            <h5 class="text-muted mb-2">Cost Center Performance Report</h5>
            <h4 class="fw-bold text-dark mt-3 mb-1">COST CENTER: {{ $costCenter->code }} — {{ $costCenter->name }}</h4>
            <p class="text-muted small">Report Period: <strong>{{ date('d M Y', strtotime($from)) }}</strong> to <strong>{{ date('d M Y', strtotime($to)) }}</strong></p>
            <hr style="border-top: 2px solid #333;">
        </div>
    </div>

    {{-- Financial Metrics Row --}}
    <div class="row g-3 mb-4">
        @php
            $totDebits = collect($analysis)->sum('total_debit');
            $totCredits = collect($analysis)->sum('total_credit');
            $netAmount = $totDebits - $totCredits;
        @endphp
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Operating Debits (Expenses/Assets)</p>
                    <h3 class="fw-bold mb-0">${{ number_format($totDebits, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body py-3">
                    <p class="mb-1 small">Total Operating Credits (Revenues/Liabilities)</p>
                    <h3 class="fw-bold mb-0">${{ number_format($totCredits, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-{{ $netAmount >= 0 ? 'dark text-white' : 'danger text-white' }}">
                <div class="card-body py-3">
                    <p class="mb-1 small">Net Accounting Balance</p>
                    <h3 class="fw-bold mb-0">${{ number_format($netAmount, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Transaction Lines Log --}}
    <div class="card shadow-sm border-0 rounded-3 bg-white">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Ledger Posting Entries</h5>
            <span class="badge bg-light text-dark border">{{ $lines->total() }} Records Found</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Date</th>
                            <th>Voucher #</th>
                            <th>Account</th>
                            <th>Description</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end pe-3">Credit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lines as $line)
                        <tr>
                            <td class="ps-3 text-muted">{{ $line->entry->entry_date->format('Y-m-d') }}</td>
                            <td class="fw-bold font-monospace text-danger">
                                <a href="{{ route('erp.journal-entries.show', $line->entry->id) }}" class="text-danger text-decoration-none">
                                    {{ $line->entry->voucher_no }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $line->account->name }}</div>
                                <span class="text-muted small font-monospace">{{ $line->account->code }}</span>
                            </td>
                            <td>{{ $line->description ?? 'No narrative' }}</td>
                            <td class="text-end text-success fw-semibold">
                                {{ $line->debit > 0 ? '$'.number_format($line->debit, 2) : '—' }}
                            </td>
                            <td class="text-end text-primary fw-semibold pe-3">
                                {{ $line->credit > 0 ? '$'.number_format($line->credit, 2) : '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fa-2x d-block mb-2 opacity-50"></i>
                                No ledger lines posted to this cost center within selected dates.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($lines->hasPages())
            <div class="card-footer bg-white border-0 py-3 no-print">
                {{ $lines->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Print Footer -->
    <div class="d-none d-print-block mt-5 pt-4">
        <div class="row text-center small text-muted">
            <div class="col-4"><hr class="mx-4"><p class="mb-0">Prepared By</p><p class="fw-bold">{{ auth()->user()->name }}</p></div>
            <div class="col-4"><p class="mt-3">Print Date: {{ date('d M Y H:i:s') }}</p></div>
            <div class="col-4"><hr class="mx-4"><p class="mb-0">Authorized Signature</p><p class="fw-bold">Chief Financial Officer</p></div>
        </div>
    </div>

</div>
@endsection
