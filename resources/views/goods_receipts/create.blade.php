@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('goods-receipts.index') }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-boxes-packing text-danger me-2"></i>Receive Goods</h2>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <!-- Select Purchase Order Card -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <form id="select-po-form" method="GET" action="{{ route('goods-receipts.create') }}">
                        <div class="row align-items-end">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Select Purchase Order <span class="text-danger">*</span></label>
                                <select name="purchase_order_id" id="purchase_order_id" class="form-select select2">
                                    <option value="">— Select Open Purchase Order —</option>
                                    @foreach($pos as $po)
                                        <option value="{{ $po->id }}" {{ $purchase_order_id == $po->id ? 'selected' : '' }}>
                                            {{ $po->po_number }} — {{ $po->vendor->name }} (Total: ${{ number_format($po->total, 2) }}) [Status: {{ ucfirst($po->status) }}]
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mt-2 mt-md-0">
                                @if($purchaseOrder)
                                    <div class="alert alert-info py-2 px-3 mb-0">
                                        Selected PO date: <strong>{{ $purchaseOrder->order_date->format('d M Y') }}</strong>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if($purchaseOrder)
            <!-- Receipt Entry Form -->
            <div class="col-12">
                <form action="{{ route('goods-receipts.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="purchase_order_id" value="{{ $purchaseOrder->id }}">

                    <div class="row g-3">
                        <!-- Receipt Info -->
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-header bg-white border-0 py-3">
                                    <h5 class="fw-semibold mb-0">Receipt Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Serial Number <span class="text-muted small fw-normal">(Optional)</span></label>
                                        <input type="text" name="serial_number" class="form-control @error('serial_number') is-invalid @enderror" value="{{ old('serial_number', $nextSerial ?? '') }}" placeholder="e.g. 1001 or GRN/2026/001">
                                        @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Receipt Date <span class="text-danger">*</span></label>
                                        <input type="date" name="receipt_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Delivery Note Number</label>
                                        <input type="text" name="delivery_note_number" class="form-control" placeholder="e.g. DN-90182">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Vehicle Number</label>
                                        <input type="text" name="vehicle_number" class="form-control" placeholder="e.g. KAB 890J">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Remarks</label>
                                        <textarea name="remarks" class="form-control" rows="3" placeholder="Add remarks about shipment condition, etc..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Received Items -->
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-header bg-white border-0 py-3">
                                    <h5 class="fw-semibold mb-0">Line Items</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Item Description</th>
                                                    <th class="text-end" style="width: 100px;">Ordered Qty</th>
                                                    <th class="text-end" style="width: 110px;">Received Qty</th>
                                                    <th class="text-end" style="width: 110px;">Accepted Qty</th>
                                                    <th class="text-end" style="width: 110px;">Damaged Qty</th>
                                                    <th>Unit</th>
                                                    <th>Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($purchaseOrder->items as $index => $item)
                                                    <tr>
                                                        <td>
                                                            <input type="hidden" name="items[{{ $index }}][purchase_order_item_id]" value="{{ $item->id }}">
                                                            <div class="fw-semibold">{{ $item->item_name }}</div>
                                                            <small class="text-muted">Price: ${{ number_format($item->unit_price, 2) }}</small>
                                                        </td>
                                                        <td class="text-end fw-semibold">{{ number_format($item->quantity, 2) }}</td>
                                                        <td>
                                                            <input type="number" name="items[{{ $index }}][received_quantity]" class="form-control form-control-sm text-end received-qty" required min="0" step="0.01" value="{{ $item->quantity }}" data-row="{{ $index }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" name="items[{{ $index }}][accepted_quantity]" class="form-control form-control-sm text-end accepted-qty" required min="0" step="0.01" value="{{ $item->quantity }}" data-row="{{ $index }}">
                                                        </td>
                                                        <td>
                                                            <input type="number" name="items[{{ $index }}][damaged_quantity]" class="form-control form-control-sm text-end damaged-qty" required min="0" step="0.01" value="0.00" data-row="{{ $index }}">
                                                        </td>
                                                        <td>{{ $item->unit ?: 'pcs' }}</td>
                                                        <td>
                                                            <input type="text" name="items[{{ $index }}][remarks]" class="form-control form-control-sm" placeholder="e.g. Good state">
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-0 py-3 text-end">
                                    <button type="submit" class="btn btn-danger-custom px-4">
                                        <i class="fa-solid fa-circle-check me-1"></i> Confirm Receipt (Draft)
                                    </button>
                                    <a href="{{ route('goods-receipts.index') }}" class="btn btn-outline-secondary px-4 ms-2">Cancel</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Basic automatic balancing helper for received = accepted + damaged
    const table = document.querySelector('table');
    if (table) {
        table.addEventListener('input', function (e) {
            if (e.target.classList.contains('received-qty') || e.target.classList.contains('damaged-qty')) {
                const rowId = e.target.dataset.row;
                const recInput = document.querySelector(`.received-qty[data-row="${rowId}"]`);
                const dmgInput = document.querySelector(`.damaged-qty[data-row="${rowId}"]`);
                const accInput = document.querySelector(`.accepted-qty[data-row="${rowId}"]`);
                
                const rec = parseFloat(recInput.value) || 0;
                const dmg = parseFloat(dmgInput.value) || 0;
                
                accInput.value = Math.max(0, rec - dmg).toFixed(2);
            }
        });
    }
});
</script>
@endsection
@push('scripts')
<script>
$(document).ready(function() {
    $('#purchase_order_id').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: '— Select Open Purchase Order —',
        allowClear: true
    }).on('change', function() {
        // Submit the PO selector form whenever an option is chosen
        if ($(this).val()) {
            document.getElementById('select-po-form').submit();
        }
    });
});
</script>
@endpush
