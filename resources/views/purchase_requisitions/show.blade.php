@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('purchase-requisitions.index') }}" class="btn btn-outline-secondary btn-sm me-3">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
            <h2 class="fw-bold text-dark mb-0">Requisition: <span class="text-primary">{{ $purchaseRequisition->pr_number }}</span></h2>
        </div>
        <div class="d-flex gap-2">
            <!-- Submit for review if draft -->
            @if($purchaseRequisition->status === 'draft')
                @if(auth()->user()->canShowAction('purchase_requisitions.edit'))
                    <a href="{{ route('purchase-requisitions.edit', $purchaseRequisition->id) }}" class="btn btn-outline-primary shadow-sm">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                    </a>
                @endif
                <form action="{{ route('purchase-requisitions.submit', $purchaseRequisition->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-warning text-dark shadow-sm">
                        <i class="fa-solid fa-paper-plane me-1"></i> Submit for Review
                    </button>
                </form>
                @if(auth()->user()->canShowAction('purchase_requisitions.delete'))
                    <form action="{{ route('purchase-requisitions.destroy', $purchaseRequisition->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this requisition?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="fa-solid fa-trash me-1"></i> Delete
                        </button>
                    </form>
                @endif
            @endif

            <!-- Approve/Reject if submitted and has permission -->
            @if($purchaseRequisition->status === 'submitted')
                @if(auth()->user()->canShowAction('purchase_requisitions.edit'))
                    <a href="{{ route('purchase-requisitions.edit', $purchaseRequisition->id) }}" class="btn btn-outline-primary shadow-sm">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                    </a>
                @endif
                @if(auth()->user()->canShowAction('purchase_requisitions.approve'))
                    <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#approveModal">
                        <i class="fa-solid fa-check me-1"></i> Approve
                    </button>
                    <button type="button" class="btn btn-danger shadow-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fa-solid fa-xmark me-1"></i> Reject
                    </button>
                @endif
            @endif

            <!-- Convert to PO if approved -->
            @if($purchaseRequisition->status === 'approved' && auth()->user()->canShowAction('purchase_requisitions.create'))
                <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#convertToPoModal">
                    <i class="fa-solid fa-file-invoice me-1"></i> Convert to Purchase Order
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    @if($purchaseRequisition->status === 'rejected')
        <div class="alert alert-danger shadow-sm mb-4">
            <h5 class="fw-bold"><i class="fa-solid fa-circle-xmark me-2"></i>Requisition Rejected</h5>
            <p class="mb-0"><strong>Reason:</strong> {{ $purchaseRequisition->rejection_reason }}</p>
        </div>
    @endif

    @php
        $hasInvalidPrices = $purchaseRequisition->items->contains(function($it) {
            return empty($it->estimated_unit_price) || (float)$it->estimated_unit_price <= 0;
        });
    @endphp

    @if($hasInvalidPrices && $purchaseRequisition->status === 'submitted')
        <div class="alert alert-warning border-warning shadow-sm mb-4">
            <h5 class="fw-bold text-dark mb-1"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i> Action Required Before Approval</h5>
            <p class="mb-0">One or more requested line items have an <strong>Estimated Unit Price of $0.00</strong> or missing price. All items must have an Estimated Unit Price greater than zero before this requisition can be approved. Please click <strong>Edit</strong> to specify the estimated unit prices.</p>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <!-- Requisition Details -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-semibold mb-0">Requisition details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Department</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->department->name ?? '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Requested By</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->requester->name ?? '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Request Date</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->request_date->format('d M Y') }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Required By</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->required_by ? $purchaseRequisition->required_by->format('d M Y') : '—' }}</span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Priority</label>
                            @php
                                $pColors = ['urgent'=>'danger','high'=>'warning','normal'=>'primary','low'=>'secondary'];
                                $pc = $pColors[$purchaseRequisition->priority] ?? 'secondary';
                            @endphp
                            <span class="badge bg-{{ $pc }} bg-opacity-10 text-{{ $pc }} border border-{{ $pc }} border-opacity-25 text-capitalize">
                                {{ $purchaseRequisition->priority }}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small d-block">Status</label>
                            {!! $purchaseRequisition->status_badge !!}
                        </div>
                        @if($purchaseRequisition->reason)
                            <div class="col-12">
                                <label class="text-muted small d-block">Reason for Purchase</label>
                                <div class="bg-light p-3 rounded text-dark fs-6">{{ $purchaseRequisition->reason }}</div>
                            </div>
                        @endif
                        @if($purchaseRequisition->notes)
                            <div class="col-12">
                                <label class="text-muted small d-block">Additional Notes</label>
                                <div class="bg-light p-3 rounded text-dark fs-6">{{ $purchaseRequisition->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side Panel metadata -->
        <div class="col-lg-4">
            <!-- Review Information -->
            @if($purchaseRequisition->reviewed_by)
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="fw-semibold mb-0">Review Info</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="text-muted small d-block">Reviewed By</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->reviewer->name ?? '—' }}</span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Reviewed At</label>
                            <span class="fw-semibold">{{ $purchaseRequisition->reviewed_at ? $purchaseRequisition->reviewed_at->format('d M Y H:i') : '—' }}</span>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Converted PO Info -->
            @if($purchaseRequisition->converted_to_po_id && $purchaseRequisition->purchaseOrder)
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="fw-semibold mb-0">Linked Purchase Order</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="text-muted small d-block">PO Number</label>
                            <a href="{{ route('purchase_orders.show', $purchaseRequisition->converted_to_po_id) }}" class="fw-bold text-primary">
                                {{ $purchaseRequisition->purchaseOrder->po_number }}
                            </a>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">PO Total</label>
                            <span class="fw-bold text-success">${{ number_format($purchaseRequisition->purchaseOrder->total, 2) }}</span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">PO Status</label>
                            {!! $purchaseRequisition->purchaseOrder->status_badge !!}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Items Table -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="fw-semibold mb-0">Requested Line Items</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Item Name</th>
                            <th>Medicine Linked</th>
                            <th>Description</th>
                            <th class="text-end">Qty</th>
                            <th>Unit</th>
                            <th class="text-end">Estimated Unit Price</th>
                            <th class="text-end">Estimated Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $grandTotal = 0; @endphp
                        @foreach($purchaseRequisition->items as $index => $item)
                            @php 
                                $subtotal = $item->quantity * ($item->estimated_unit_price ?? 0);
                                $grandTotal += $subtotal;
                            @endphp
                            <tr>
                                <td class="text-muted small">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $item->item_name }}</td>
                                <td>
                                    @if($item->medicine)
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">{{ $item->medicine->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $item->description ?: '—' }}</td>
                                <td class="text-end fw-semibold">{{ number_format($item->quantity, 2) }}</td>
                                <td>{{ $item->unit ?: 'pcs' }}</td>
                                <td class="text-end">${{ number_format($item->estimated_unit_price ?? 0, 2) }}</td>
                                <td class="text-end fw-semibold">${{ number_format($subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="7" class="text-end fw-bold">Estimated Grand Total</td>
                            <td class="text-end fw-bold text-success">${{ number_format($grandTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fa-solid fa-circle-check me-2"></i>Approve Requisition</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('purchase-requisitions.approve', $purchaseRequisition->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Approval Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Enter notes to attach to approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1"></i> Approve Requisition</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Reject -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fa-solid fa-circle-xmark me-2"></i>Reject Requisition</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('purchase-requisitions.reject', $purchaseRequisition->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Provide clear reason why this is rejected..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-xmark me-1"></i> Reject Requisition</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Convert to PO -->
<div class="modal fade" id="convertToPoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa-solid fa-file-invoice me-2"></i>Convert to Purchase Order</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('purchase-requisitions.convert-to-po', $purchaseRequisition->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p class="text-muted small">This action will generate a new Draft Purchase Order using the items in this requisition. Select the vendor to issue the order to:</p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Vendor <span class="text-danger">*</span></label>
                        <select name="vendor_id" class="form-select" required>
                            <option value="">— Select Vendor —</option>
                            @foreach($vendors as $vendor)
                                <option value="{{ $vendor->id }}">{{ $vendor->name }} ({{ $vendor->company_name ?? 'Individual' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-arrow-right-arrow-left me-1"></i> Convert to PO</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
