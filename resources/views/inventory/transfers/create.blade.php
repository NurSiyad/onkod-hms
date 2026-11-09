@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-truck-ramp-box text-primary me-2"></i>New Stock Transfer</h2>
        <a href="{{ route('inv.transfers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('inv.transfers.store') }}" id="transferForm">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Serial Number <span class="text-muted small fw-normal">(Optional)</span></label>
                        <input type="text" name="serial_number" class="form-control @error('serial_number') is-invalid @enderror" value="{{ old('serial_number', $nextSerial ?? '') }}" placeholder="e.g. 1001 or TRF/2026/001">
                        @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">From Warehouse (Source) *</label>
                        <select name="from_warehouse_id" class="form-select @error('from_warehouse_id') is-invalid @enderror" required>
                            <option value="">— Select Source —</option>
                            @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ old('from_warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                            @endforeach
                        </select>
                        @error('from_warehouse_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">To Warehouse (Destination) *</label>
                        <select name="to_warehouse_id" class="form-select @error('to_warehouse_id') is-invalid @enderror" required>
                            <option value="">— Select Destination —</option>
                            @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ old('to_warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                            @endforeach
                        </select>
                        @error('to_warehouse_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Transfer Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Describe the reason for this warehouse-to-warehouse stock transfer...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                {{-- Line Items --}}
                <div class="border-top pt-4">
                    <h5 class="fw-bold mb-3">Transfer Line Items</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle" id="itemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:50%;">Item Name *</th>
                                    <th style="width:25%;">Batch Number (Optional)</th>
                                    <th style="width:20%;">Quantity *</th>
                                    <th style="width:5%;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="item-row">
                                    <td>
                                        <select name="items[0][item_id]" class="form-select form-select-sm" required>
                                            <option value="">— Select Item —</option>
                                            @foreach($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->item_code }} - {{ $item->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][batch_number]" class="form-control form-control-sm" placeholder="Specify if batch tracked">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="items[0][quantity]" class="form-control form-control-sm text-end" min="0.01" required>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" disabled><i class="fa-solid fa-trash"></i></button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-success mt-2" id="addRowBtn">
                        <i class="fa-solid fa-plus me-1"></i> Add Line Item
                    </button>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('inv.transfers.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save me-1"></i> Create Transfer Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    let rowIndex = 1;
    const tableBody = document.querySelector('#itemsTable tbody');
    const addRowBtn = document.getElementById('addRowBtn');

    // Add row
    addRowBtn.addEventListener('click', function () {
        const firstRow = document.querySelector('.item-row');
        const newRow = firstRow.cloneNode(true);
        
        newRow.querySelectorAll('input, select').forEach(function (input) {
            input.value = '';
            const oldName = input.getAttribute('name');
            const newName = oldName.replace(/\[\d+\]/, '[' + rowIndex + ']');
            input.setAttribute('name', newName);
        });

        const removeBtn = newRow.querySelector('.remove-row-btn');
        removeBtn.removeAttribute('disabled');
        removeBtn.addEventListener('click', function () {
            newRow.remove();
            updateRemoveButtons();
        });

        tableBody.appendChild(newRow);
        rowIndex++;
        updateRemoveButtons();
    });

    function updateRemoveButtons() {
        const rows = document.querySelectorAll('.item-row');
        rows.forEach(function (row) {
            const btn = row.querySelector('.remove-row-btn');
            if (rows.length === 1) {
                btn.setAttribute('disabled', 'disabled');
            } else {
                btn.removeAttribute('disabled');
            }
        });
    }

    document.querySelector('.remove-row-btn').addEventListener('click', function () {
        this.closest('.item-row').remove();
        updateRemoveButtons();
    });
});
</script>
@endpush
@endsection
