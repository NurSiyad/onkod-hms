@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-none d-print-block">
        @include('partials.print_header', [
            'title' => 'PURCHASE INVOICE',
            'subtitle' => 'Invoice No: ' . $purchaseInvoice->invoice_number . "\nDate: " . $purchaseInvoice->created_at->format('F d, Y')
        ])
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('purchase_invoices.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Invoices
            </a>
            <h2 class="fw-bold text-dark mb-0">
                <i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i>Invoice Details: {{ $purchaseInvoice->invoice_number }}
            </h2>
        </div>
        <div class="d-flex gap-2">
            @if($purchaseInvoice->status === 'pending')
                <form action="{{ route('purchase_invoices.approve', $purchaseInvoice) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success shadow-sm">
                        <i class="fa-solid fa-check-double me-1"></i> Approve Invoice
                    </button>
                </form>
            @endif

            @if($purchaseInvoice->payment_status !== 'paid' && $purchaseInvoice->status === 'approved')
                <a href="{{ route('vendor_payments.create', ['vendor_id' => $purchaseInvoice->vendor_id, 'purchase_invoice_id' => $purchaseInvoice->id]) }}" class="btn btn-danger-custom shadow-sm">
                    <i class="fa-solid fa-credit-card me-1"></i> Record Payment
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main details -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold text-dark mb-0">Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Vendor / Supplier</p>
                            <h6 class="fw-bold text-dark mb-0">{{ $purchaseInvoice->vendor->name ?? 'N/A' }}</h6>
                            @if($purchaseInvoice->vendor->company_name)
                                <span class="text-muted small">{{ $purchaseInvoice->vendor->company_name }}</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Linked Purchase Order</p>
                            @if($purchaseInvoice->purchaseOrder)
                                <a href="{{ route('purchase_orders.show', $purchaseInvoice->purchaseOrder) }}" class="fw-bold text-primary">
                                    {{ $purchaseInvoice->purchaseOrder->po_number }}
                                </a>
                                @if($purchaseInvoice->purchaseOrder->items->count() > 0)
                                    <div class="mt-2 small text-dark border-top pt-2">
                                        <div class="fw-bold mb-1">PO Items:</div>
                                        @foreach($purchaseInvoice->purchaseOrder->items as $item)
                                            <div class="mb-1">• {{ $item->item_name }} ({{ number_format($item->quantity, 2) }} &times; ${{ number_format($item->unit_price, 2) }} = ${{ number_format($item->quantity * $item->unit_price, 2) }})</div>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Invoice Date</p>
                            <h6 class="fw-bold text-dark mb-0">{{ $purchaseInvoice->invoice_date }}</h6>
                        </div>
                        <div class="col-md-3">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Due Date</p>
                            <h6 class="fw-bold text-dark mb-0">{{ $purchaseInvoice->due_date ?? 'N/A' }}</h6>
                        </div>
                        <div class="col-md-3">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Workflow Status</p>
                            <div>
                                @if($purchaseInvoice->status === 'approved')
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Approved</span>
                                @elseif($purchaseInvoice->status === 'rejected')
                                    <span class="badge bg-danger">Rejected</span>
                                @else
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending Approval</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <p class="mb-1 text-muted small text-uppercase fw-semibold">Payment Status</p>
                            <div>
                                @php $iColor = ['unpaid'=>'danger','partial'=>'warning text-dark','paid'=>'success'][$purchaseInvoice->payment_status] ?? 'secondary' @endphp
                                <span class="badge bg-{{ $iColor }} text-capitalize">{{ $purchaseInvoice->payment_status }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Invoice Items -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold text-dark mb-0">Invoice Items</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Item Name / Medicine</th>
                                    <th class="text-end">Quantity</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-end pe-4">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($purchaseInvoice->purchaseOrder && $purchaseInvoice->purchaseOrder->items->count() > 0)
                                    @foreach($purchaseInvoice->purchaseOrder->items as $item)
                                        <tr>
                                            <td class="ps-4 fw-semibold text-dark">{{ $item->item_name }}</td>
                                            <td class="text-end">{{ number_format($item->quantity, 2) }} {{ $item->unit }}</td>
                                            <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                            <td class="text-end pe-4 fw-bold text-dark">${{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                                        </tr>
                                    @endforeach
                                @elseif($purchaseInvoice->items->count() > 0)
                                    @foreach($purchaseInvoice->items as $item)
                                        <tr>
                                            <td class="ps-4 fw-semibold text-dark">
                                                {{ $item->item_name }}
                                                @if($item->medicine)
                                                    <span class="badge bg-danger bg-opacity-10 text-danger ms-1">Medicine</span>
                                                @endif
                                            </td>
                                            <td class="text-end">{{ number_format($item->quantity, 2) }} {{ $item->unit }}</td>
                                            <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                            <td class="text-end pe-4 fw-bold text-dark">${{ number_format($item->total_price, 2) }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-list-ul fa-lg mb-2 d-block text-light"></i> No items found.
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payments Made List -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold text-dark mb-0">Payments Ledger</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Date</th>
                                    <th>Ref # / Method</th>
                                    <th>Account Used</th>
                                    <th>Amount Paid</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($purchaseInvoice->vendorPayments as $payment)
                                    <tr>
                                        <td class="ps-4">{{ $payment->payment_date }}</td>
                                        <td>
                                            <div class="fw-semibold text-capitalize">{{ str_replace('_', ' ', $payment->payment_method) }}</div>
                                            @if($payment->reference_number)
                                                <small class="text-muted">Ref: {{ $payment->reference_number }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $payment->account->name ?? 'None' }}</td>
                                        <td class="text-success fw-bold">${{ number_format($payment->amount, 2) }}</td>
                                        <td class="text-end pe-4">
                                            <form action="{{ route('vendor_payments.destroy', $payment) }}" method="POST" class="d-inline" onsubmit="return confirm('Reverse this payment? This will update vendor and account balances.')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Reverse Payment">
                                                    <i class="fa-solid fa-rotate-left"></i> Reverse
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <i class="fa-solid fa-credit-card fa-lg mb-2 d-block text-light"></i> No payments recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <!-- Amounts breakdown card -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold text-dark mb-0">Invoice Totals</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold">${{ number_format($purchaseInvoice->subtotal, 2) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Discount</span>
                            <span class="text-success">-${{ number_format($purchaseInvoice->discount, 2) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Tax</span>
                            <span class="fw-semibold">+${{ number_format($purchaseInvoice->tax, 2) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom bg-light p-2 my-2 rounded">
                            <span class="fw-bold text-dark">Grand Total</span>
                            <span class="fw-bold text-dark">${{ number_format($purchaseInvoice->total, 2) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Paid Amount</span>
                            <span class="text-success fw-semibold">${{ number_format($purchaseInvoice->paid_amount, 2) }}</span>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="fw-bold text-danger">Outstanding</span>
                            <span class="fw-bold text-danger">${{ number_format(max(0, $purchaseInvoice->total - $purchaseInvoice->paid_amount), 2) }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Metadata Card -->
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold text-dark mb-0">System Info</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0" style="font-size:0.9rem;">
                        <li class="py-2 border-bottom d-flex justify-content-between">
                            <span class="text-muted">Created By</span>
                            <span class="fw-semibold">{{ $purchaseInvoice->creator->name ?? 'System' }}</span>
                        </li>
                        @if($purchaseInvoice->approver)
                            <li class="py-2 border-bottom d-flex justify-content-between">
                                <span class="text-muted">Approved By</span>
                                <span class="fw-semibold">{{ $purchaseInvoice->approver->name }}</span>
                            </li>
                            <li class="py-2 border-bottom d-flex justify-content-between">
                                <span class="text-muted">Approved At</span>
                                <span class="fw-semibold">{{ $purchaseInvoice->approved_at }}</span>
                            </li>
                        @endif
                        @if($purchaseInvoice->notes)
                            <li class="py-2">
                                <span class="text-muted d-block mb-1">Remarks / Notes</span>
                                <div class="bg-light p-2 rounded small text-dark">{{ $purchaseInvoice->notes }}</div>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="d-none d-print-block">
        @include('partials.print_footer')
    </div>
</div>
@endsection
