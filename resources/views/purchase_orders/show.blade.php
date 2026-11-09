@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-none d-print-block">
        @include('partials.print_header', [
            'title' => 'PURCHASE ORDER',
            'subtitle' => 'PO Number: ' . $purchaseOrder->po_number . "\nDate: " . $purchaseOrder->order_date->format('F d, Y') . "\nStatus: " . strtoupper($purchaseOrder->status)
        ])
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="{{ route('purchase_orders.index') }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
            <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-cart-shopping text-danger me-2"></i>Purchase Order</h2>
            <span class="badge bg-secondary fs-6">{{ $purchaseOrder->po_number }}</span>
        </div>
        <div class="d-flex gap-2">
            @php $sColor = ['draft'=>'secondary','sent'=>'primary','received'=>'success','partial'=>'warning','cancelled'=>'danger'][$purchaseOrder->status] ?? 'secondary' @endphp
            <span class="badge bg-{{ $sColor }} fs-6 text-capitalize">{{ $purchaseOrder->status }}</span>
            @if($purchaseOrder->status !== 'cancelled' && $purchaseOrder->status !== 'received')
            <form action="{{ route('purchase_orders.updateStatus', $purchaseOrder) }}" method="POST" class="d-flex gap-2">
                @csrf
                <select name="status" class="form-select form-select-sm" style="width:auto">
                    <option value="draft" {{ $purchaseOrder->status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="approved" {{ $purchaseOrder->status === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="sent" {{ $purchaseOrder->status === 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="received" {{ $purchaseOrder->status === 'received' ? 'selected' : '' }}>Received</option>
                    <option value="partial" {{ $purchaseOrder->status === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="cancelled" {{ $purchaseOrder->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Update</button>
            </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-4">
        <!-- Order Info -->
        <div class="col-md-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-info-circle text-danger me-2"></i>Order Information</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-sm">
                        <tr><th class="text-muted fw-normal">Vendor</th><td class="fw-semibold">{{ $purchaseOrder->vendor->name ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Order Date</th><td>{{ $purchaseOrder->order_date }}</td></tr>
                        <tr><th class="text-muted fw-normal">Expected Delivery</th><td>{{ $purchaseOrder->expected_delivery_date ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Created By</th><td>{{ $purchaseOrder->creator->name ?? 'N/A' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Notes</th><td>{{ $purchaseOrder->notes ?? 'N/A' }}</td></tr>
                    </table>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><span>${{ number_format($purchaseOrder->subtotal, 2) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Discount</span><span class="text-success">-${{ number_format($purchaseOrder->discount, 2) }}</span></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Tax</span><span>${{ number_format($purchaseOrder->tax, 2) }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5 text-danger mt-2"><span>Total</span><span>${{ number_format($purchaseOrder->total, 2) }}</span></div>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-list text-primary me-2"></i>Order Items ({{ $purchaseOrder->items->count() }})</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Item Name</th>
                                    <th>Medicine</th>
                                    <th>Qty</th>
                                    <th>Unit</th>
                                    <th>Unit Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($purchaseOrder->items as $i => $item)
                                <tr>
                                    <td class="ps-3">{{ $i + 1 }}</td>
                                    <td class="fw-semibold">{{ $item->item_name }}</td>
                                    <td>{{ $item->medicine->name ?? '-' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ $item->unit ?? '-' }}</td>
                                    <td>${{ number_format($item->unit_price, 2) }}</td>
                                    <td class="fw-semibold">${{ number_format($item->total_price, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Linked Invoices -->
            @if($purchaseOrder->invoices->count() > 0)
            <div class="card shadow-sm border-0 rounded-3 mt-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-semibold"><i class="fa-solid fa-file-invoice-dollar text-warning me-2"></i>Linked Invoices</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Invoice #</th><th>Total</th><th>Paid</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @foreach($purchaseOrder->invoices as $inv)
                        <tr>
                            <td class="ps-3"><span class="badge bg-light text-dark border">{{ $inv->invoice_number }}</span></td>
                            <td>${{ number_format($inv->total, 2) }}</td>
                            <td>${{ number_format($inv->paid_amount, 2) }}</td>
                            <td><span class="badge bg-{{ ['unpaid'=>'danger','partial'=>'warning','paid'=>'success'][$inv->payment_status] ?? 'secondary' }} text-capitalize">{{ $inv->payment_status }}</span></td>
                            <td><a href="{{ route('purchase_invoices.show', $inv) }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-eye"></i></a></td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="d-none d-print-block">
        @include('partials.print_footer')
    </div>
</div>
@endsection
