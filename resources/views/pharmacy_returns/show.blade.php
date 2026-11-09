@extends('layouts.app')

@section('title', 'Pharmacy Return: ' . $pharmacyReturn->return_number)

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="fw-bold text-dark mb-0">
                    <i class="fa-solid fa-rotate-left text-warning me-2"></i>{{ $pharmacyReturn->return_number }}
                </h2>
                @if($pharmacyReturn->status === 'completed')
                    <span class="badge bg-success">Completed</span>
                @elseif($pharmacyReturn->status === 'pending')
                    <span class="badge bg-warning text-dark">Pending</span>
                @else
                    <span class="badge bg-secondary">{{ ucfirst($pharmacyReturn->status) }}</span>
                @endif
                @if($pharmacyReturn->serial_number)
                    <span class="badge bg-light text-dark border">Serial #{{ $pharmacyReturn->serial_number }}</span>
                @endif
            </div>
            <small class="text-muted">Pharmacy Customer Return &bull; Processed on {{ $pharmacyReturn->return_date->format('F d, Y') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('pharmacy_returns.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Returns
            </a>
            @if(auth()->user()->canShowAction('pharmacy_sales.print'))
            <a href="{{ route('pharmacy_returns.print', $pharmacyReturn) }}" target="_blank" class="btn btn-dark shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Return Voucher
            </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-4">
        <!-- Left: Summary and Items -->
        <div class="col-lg-8">
            <!-- Details Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-circle-info text-primary me-2"></i>Return Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <span class="text-muted d-block small">Original Pharmacy Sale:</span>
                            @if($pharmacyReturn->sale)
                                <a href="{{ route('pharmacy_sales.show', $pharmacyReturn->sale) }}" class="fw-bold text-primary">
                                    <i class="fa-solid fa-receipt me-1"></i> {{ $pharmacyReturn->sale->invoice_number }}
                                </a>
                            @else
                                <span class="fw-bold text-muted">—</span>
                            @endif
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block small">Customer / Patient:</span>
                            @if($pharmacyReturn->patient)
                                <span class="fw-bold text-dark">{{ $pharmacyReturn->patient->first_name }} {{ $pharmacyReturn->patient->last_name }}</span>
                            @else
                                <span class="fw-bold text-muted">Walk-in Customer</span>
                            @endif
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block small">Processed By:</span>
                            <span class="fw-bold text-dark">{{ $pharmacyReturn->creator?->name ?? 'System' }}</span>
                        </div>
                        <div class="col-12">
                            <span class="text-muted d-block small">Return Reason:</span>
                            <div class="p-2 bg-light rounded text-dark mt-1">{{ $pharmacyReturn->return_reason ?: 'No return reason specified' }}</div>
                        </div>
                        @if($pharmacyReturn->notes)
                        <div class="col-12">
                            <span class="text-muted d-block small">Internal Notes:</span>
                            <div class="p-2 bg-light rounded text-muted mt-1">{{ $pharmacyReturn->notes }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-pills text-warning me-2"></i>Returned Items</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Medicine Name</th>
                                    <th>Condition</th>
                                    <th>Batch Number</th>
                                    <th>Expiry Date</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pharmacyReturn->items as $idx => $item)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item->medicine?->name ?? 'Unknown Medicine' }}</div>
                                    </td>
                                    <td>
                                        @if($item->condition === 'sellable')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-circle-check me-1"></i> Sellable (Restocked)
                                            </span>
                                        @elseif($item->condition === 'damaged')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                <i class="fa-solid fa-triangle-exclamation me-1"></i> Damaged (Quarantined)
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                <i class="fa-solid fa-calendar-xmark me-1"></i> Expired (Quarantined)
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->batch_number)
                                            <span class="badge bg-light text-dark border">{{ $item->batch_number }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $item->expiry_date ? \Carbon\Carbon::parse($item->expiry_date)->format('M d, Y') : '—' }}
                                    </td>
                                    <td class="text-end fw-bold">{{ number_format($item->quantity, 0) }}</td>
                                    <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end fw-bold text-dark">${{ number_format($item->subtotal, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No return items found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="7" class="text-end">Gross Subtotal:</th>
                                    <th class="text-end fw-bold">${{ number_format($pharmacyReturn->subtotal, 2) }}</th>
                                </tr>
                                @if($pharmacyReturn->discount_amount > 0)
                                <tr>
                                    <th colspan="7" class="text-end text-success">Proportional Discount Reversal:</th>
                                    <th class="text-end text-success fw-bold">-${{ number_format($pharmacyReturn->discount_amount, 2) }}</th>
                                </tr>
                                @endif
                                @if($pharmacyReturn->tax_amount > 0)
                                <tr>
                                    <th colspan="7" class="text-end">Proportional Tax Reversal:</th>
                                    <th class="text-end fw-bold">+${{ number_format($pharmacyReturn->tax_amount, 2) }}</th>
                                </tr>
                                @endif
                                <tr class="table-warning">
                                    <th colspan="7" class="text-end fs-6">Net Return Total Value:</th>
                                    <th class="text-end text-primary fw-bold fs-6">${{ number_format($pharmacyReturn->total_amount, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Double-Entry General Ledger Journal Entries -->
            @if($pharmacyReturn->journalEntry)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 pt-3 pb-2 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-book-journal-whills text-primary me-2"></i>Posted General Ledger Journal
                    </h5>
                    <span class="badge bg-light text-dark border">
                        Entry #{{ $pharmacyReturn->journalEntry->entry_number }}
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 small">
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
                                @foreach($pharmacyReturn->journalEntry->lines as $line)
                                <tr>
                                    <td class="fw-bold text-muted">{{ $line->account?->code ?? '—' }}</td>
                                    <td class="fw-semibold text-dark">{{ $line->account?->name ?? 'Account #' . $line->account_id }}</td>
                                    <td>{{ $line->description }}</td>
                                    <td class="text-end fw-bold {{ $line->debit > 0 ? 'text-primary' : 'text-muted' }}">
                                        {{ $line->debit > 0 ? '$' . number_format($line->debit, 2) : '—' }}
                                    </td>
                                    <td class="text-end fw-bold {{ $line->credit > 0 ? 'text-success' : 'text-muted' }}">
                                        {{ $line->credit > 0 ? '$' . number_format($line->credit, 2) : '—' }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <th colspan="3" class="text-end">Total:</th>
                                    <th class="text-end text-primary">${{ number_format($pharmacyReturn->journalEntry->lines->sum('debit'), 2) }}</th>
                                    <th class="text-end text-success">${{ number_format($pharmacyReturn->journalEntry->lines->sum('credit'), 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right Column: Financial & Refund Summary -->
        <div class="col-lg-4">
            <!-- Refund Details Card -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-hand-holding-dollar text-success me-2"></i>Refund Disbursement</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Refund Type:</span>
                        <span class="badge bg-secondary text-uppercase">{{ $pharmacyReturn->refund_type }}</span>
                    </div>

                    <div class="p-3 bg-light rounded-3 text-center mb-3">
                        <span class="text-muted small d-block">Amount Disbursed</span>
                        <h3 class="fw-bold text-danger mb-0">${{ number_format($pharmacyReturn->refund_amount, 2) }}</h3>
                    </div>

                    @if($pharmacyReturn->refundAccount)
                    <div class="mb-3">
                        <span class="text-muted small d-block">Paid From Account:</span>
                        <span class="fw-bold text-dark">{{ $pharmacyReturn->refundAccount->name }}</span>
                        <small class="text-muted d-block">Current Balance: ${{ number_format($pharmacyReturn->refundAccount->balance, 2) }}</small>
                    </div>
                    @endif

                    @if($pharmacyReturn->paymentTransaction)
                    <div class="mb-2 pt-2 border-top">
                        <span class="text-muted small d-block">Account Transaction Reference:</span>
                        <span class="badge bg-light text-dark border">
                            TX #{{ $pharmacyReturn->paymentTransaction->id }} &bull; {{ ucfirst($pharmacyReturn->paymentTransaction->type) }}
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Original Sale Financial Summary -->
            @if($pharmacyReturn->sale)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt text-secondary me-2"></i>Original Sale Overview</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Invoice #:</span>
                        <span class="fw-bold">{{ $pharmacyReturn->sale->invoice_number }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Sale Date:</span>
                        <span>{{ \Carbon\Carbon::parse($pharmacyReturn->sale->sale_date)->format('M d, Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Original Total:</span>
                        <span class="fw-bold">${{ number_format($pharmacyReturn->sale->total_amount, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Original Paid:</span>
                        <span class="fw-bold text-success">${{ number_format($pharmacyReturn->sale->paid_amount, 2) }}</span>
                    </div>
                    <div class="mt-3 pt-3 border-top">
                        <a href="{{ route('pharmacy_sales.show', $pharmacyReturn->sale) }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fa-solid fa-eye me-1"></i> View Full Sale Receipt
                        </a>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
