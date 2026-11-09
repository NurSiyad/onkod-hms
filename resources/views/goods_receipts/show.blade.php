@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('goods-receipts.index') }}" class="btn btn-outline-secondary btn-sm me-3">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
            <h2 class="fw-bold text-dark mb-0">GRN Details: <span class="text-primary">{{ $goodsReceiptNote->grn_number }}</span></h2>
        </div>
        <div class="d-flex gap-2">
            <!-- Approval action if draft -->
            @if($goodsReceiptNote->status === 'draft')
                <form action="{{ route('goods-receipts.approve', $goodsReceiptNote->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success shadow-sm">
                        <i class="fa-solid fa-check me-1"></i> Approve GRN
                    </button>
                </form>
                @if(auth()->user()->canShowAction('purchase_requisitions.delete'))
                    <form action="{{ route('goods-receipts.destroy', $goodsReceiptNote->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this GRN? This will reverse any partial PO updates.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="fa-solid fa-trash me-1"></i> Delete
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-3 mb-4">
        <!-- GRN Info -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-semibold mb-0">Receipt Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Purchase Order</label>
                            @if($goodsReceiptNote->purchaseOrder)
                                <a href="{{ route('purchase_orders.show', $goodsReceiptNote->purchase_order_id) }}" class="fw-bold text-primary">
                                    {{ $goodsReceiptNote->purchaseOrder->po_number }}
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Vendor</label>
                            <span class="fw-semibold">{{ $goodsReceiptNote->vendor->name ?? '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Receipt Date</label>
                            <span class="fw-semibold">{{ $goodsReceiptNote->receipt_date ? $goodsReceiptNote->receipt_date->format('d M Y') : '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Received By</label>
                            <span class="fw-semibold">{{ $goodsReceiptNote->receiver->name ?? '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Delivery Note #</label>
                            <code class="text-dark fw-semibold">{{ $goodsReceiptNote->delivery_note_number ?: '—' }}</code>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Vehicle Number</label>
                            <span class="fw-semibold text-capitalize">{{ $goodsReceiptNote->vehicle_number ?: '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Status</label>
                            {!! $goodsReceiptNote->status_badge !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approval / History Sidebar Panel -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-semibold mb-0">System Log</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small d-block">Created By</label>
                        <span class="fw-semibold">{{ $goodsReceiptNote->creator->name ?? '—' }}</span>
                        <small class="text-muted d-block">{{ $goodsReceiptNote->created_at ? $goodsReceiptNote->created_at->format('d M Y H:i') : '—' }}</small>
                    </div>
                    @if($goodsReceiptNote->approved_by)
                        <div class="mb-3 border-top pt-3">
                            <label class="text-muted small d-block">Approved By</label>
                            <span class="fw-semibold text-success">{{ $goodsReceiptNote->approver->name ?? '—' }}</span>
                            <small class="text-muted d-block">{{ $goodsReceiptNote->approved_at ? $goodsReceiptNote->approved_at->format('d M Y H:i') : '—' }}</small>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Items Grid -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="fw-semibold mb-0">Received Line Items</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Item Name</th>
                            <th class="text-end">Ordered Qty</th>
                            <th class="text-end text-primary">Received Qty</th>
                            <th class="text-end text-success">Accepted Qty</th>
                            <th class="text-end text-danger">Damaged Qty</th>
                            <th>Unit</th>
                            <th class="text-end">Unit Price</th>
                            <th>Remarks</th>
                            @if(auth()->user()->canShowAction('assets.view'))
                            <th>Fixed Asset</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($goodsReceiptNote->items as $index => $item)
                            <tr>
                                <td class="text-muted small">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $item->item_name }}</td>
                                <td class="text-end">{{ number_format($item->ordered_quantity, 2) }}</td>
                                <td class="text-end text-primary fw-semibold">{{ number_format($item->received_quantity, 2) }}</td>
                                <td class="text-end text-success fw-semibold">{{ number_format($item->accepted_quantity, 2) }}</td>
                                <td class="text-end text-danger fw-semibold">{{ number_format($item->damaged_quantity, 2) }}</td>
                                <td>{{ $item->unit ?: 'pcs' }}</td>
                                <td class="text-end">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-muted small">{{ $item->remarks ?: '—' }}</td>
                                @if(auth()->user()->canShowAction('assets.view'))
                                <td>
                                    <a href="{{ route('assets.items.create') }}?prefill_grn_item_id={{ $item->id }}" class="btn btn-sm btn-outline-danger py-0 px-2">
                                        <i class="fa-solid fa-plus me-1"></i> Register Asset
                                    </a>
                                </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if($goodsReceiptNote->remarks)
        <!-- Remarks Display -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="fw-semibold mb-0">GRN Remarks / Description</h5>
            </div>
            <div class="card-body">
                <div class="bg-light p-3 rounded text-dark fs-6">{{ $goodsReceiptNote->remarks }}</div>
            </div>
        </div>
    @endif
</div>
@endsection
