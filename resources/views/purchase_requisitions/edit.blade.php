@extends('layouts.app')
@section('content')
<div class="container-fluid py-4">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('purchase-requisitions.show', $purchaseRequisition->id) }}" class="btn btn-outline-secondary btn-sm me-3">
            <i class="fa-solid fa-arrow-left"></i> Back
        </a>
        <h2 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-circle-question text-danger me-2"></i>Edit Purchase Requisition: {{ $purchaseRequisition->pr_number }}</h2>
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

    <form action="{{ route('purchase-requisitions.update', $purchaseRequisition->id) }}" method="POST" id="pr-form">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <!-- Left Side Meta Details -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="fw-semibold mb-0">Requisition Info</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                            <select name="department_id" class="form-select" required>
                                <option value="">— Select Department —</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $purchaseRequisition->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Request Date <span class="text-danger">*</span></label>
                            <input type="date" name="request_date" class="form-control" value="{{ old('request_date', $purchaseRequisition->request_date ? $purchaseRequisition->request_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Required By</label>
                            <input type="date" name="required_by" class="form-control" value="{{ old('required_by', $purchaseRequisition->required_by ? $purchaseRequisition->required_by->format('Y-m-d') : '') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select" required>
                                <option value="low" {{ old('priority', $purchaseRequisition->priority) == 'low' ? 'selected' : '' }}>Low</option>
                                <option value="normal" {{ old('priority', $purchaseRequisition->priority) == 'normal' ? 'selected' : '' }}>Normal</option>
                                <option value="high" {{ old('priority', $purchaseRequisition->priority) == 'high' ? 'selected' : '' }}>High</option>
                                <option value="urgent" {{ old('priority', $purchaseRequisition->priority) == 'urgent' ? 'selected' : '' }}>Urgent</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Reason for Purchase</label>
                            <textarea name="reason" class="form-control" rows="3" placeholder="Explain why these items are required...">{{ old('reason', $purchaseRequisition->reason) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes...">{{ old('notes', $purchaseRequisition->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side Line Items -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3">
                        <h5 class="fw-semibold mb-0">Requested Items</h5>
                        <button type="button" class="btn btn-sm btn-danger-custom" id="add-item-btn">
                            <i class="fa-solid fa-plus me-1"></i> Add Item
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="items-table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item Name <span class="text-danger">*</span></th>
                                        <th>Linked Medicine (Optional)</th>
                                        <th>Qty <span class="text-danger">*</span></th>
                                        <th>Unit</th>
                                        <th>Estimated Unit Price</th>
                                        <th class="text-center" style="width: 50px;">Remove</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(old('items', $purchaseRequisition->items) as $index => $item)
                                        @php
                                            $itemName = is_array($item) ? ($item['item_name'] ?? '') : $item->item_name;
                                            $medId = is_array($item) ? ($item['medicine_id'] ?? '') : $item->medicine_id;
                                            $qty = is_array($item) ? ($item['quantity'] ?? 1) : $item->quantity;
                                            $unit = is_array($item) ? ($item['unit'] ?? 'pcs') : $item->unit;
                                            $price = is_array($item) ? ($item['estimated_unit_price'] ?? 0) : $item->estimated_unit_price;
                                            $description = is_array($item) ? ($item['description'] ?? '') : ($item->description ?? '');
                                        @endphp
                                        <tr class="item-row">
                                            <td>
                                                <input type="text" name="items[{{ $index }}][item_name]" class="form-control form-control-sm item-name-input" required placeholder="e.g. Paracetamol 500mg" value="{{ $itemName }}">
                                                <input type="hidden" name="items[{{ $index }}][description]" value="{{ $description }}">
                                            </td>
                                            <td>
                                                <select name="items[{{ $index }}][medicine_id]" class="form-select form-select-sm select-medicine">
                                                    <option value="">— Select Medicine —</option>
                                                    @foreach($medicines as $med)
                                                        <option value="{{ $med->id }}" {{ $medId == $med->id ? 'selected' : '' }}>{{ $med->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" name="items[{{ $index }}][quantity]" class="form-control form-control-sm" required min="0.01" step="0.01" value="{{ $qty }}">
                                            </td>
                                            <td>
                                                <input type="text" name="items[{{ $index }}][unit]" class="form-control form-control-sm" placeholder="e.g. box" value="{{ $unit }}">
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">$</span>
                                                    <input type="number" name="items[{{ $index }}][estimated_unit_price]" class="form-control" min="0" step="0.01" placeholder="0.00" value="{{ $price }}">
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr class="item-row">
                                            <td>
                                                <input type="text" name="items[0][item_name]" class="form-control form-control-sm item-name-input" required placeholder="e.g. Paracetamol 500mg">
                                            </td>
                                            <td>
                                                <select name="items[0][medicine_id]" class="form-select form-select-sm select-medicine">
                                                    <option value="">— Select Medicine —</option>
                                                    @foreach($medicines as $med)
                                                        <option value="{{ $med->id }}">{{ $med->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" name="items[0][quantity]" class="form-control form-control-sm" required min="0.01" step="0.01" value="1.00">
                                            </td>
                                            <td>
                                                <input type="text" name="items[0][unit]" class="form-control form-control-sm" placeholder="e.g. box" value="pcs">
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">$</span>
                                                    <input type="number" name="items[0][estimated_unit_price]" class="form-control" min="0" step="0.01" placeholder="0.00">
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn" disabled>
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0 py-3 text-end">
                        <button type="submit" class="btn btn-danger-custom px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                        </button>
                        <a href="{{ route('purchase-requisitions.show', $purchaseRequisition->id) }}" class="btn btn-outline-secondary px-4 ms-2">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tableBody = document.querySelector('#items-table tbody');
    const addItemBtn = document.getElementById('add-item-btn');
    let rowIndex = {{ max(1, count(old('items', $purchaseRequisition->items))) }};

    // Helper to update remove buttons status
    function updateRemoveButtons() {
        const rows = tableBody.querySelectorAll('.item-row');
        rows.forEach(row => {
            const btn = row.querySelector('.remove-item-btn');
            btn.disabled = rows.length <= 1;
        });
    }

    // Dynamic Select Syncing Item Name
    function setupRowEvents(row) {
        const selectMed = row.querySelector('.select-medicine');
        const itemName = row.querySelector('.item-name-input');
        
        selectMed.addEventListener('change', function () {
            if (this.value) {
                const selectedText = this.options[this.selectedIndex].text;
                itemName.value = selectedText;
            }
        });
    }

    // Setup initial row events
    tableBody.querySelectorAll('.item-row').forEach(row => {
        setupRowEvents(row);
        row.querySelector('.remove-item-btn').addEventListener('click', function () {
            row.remove();
            updateRemoveButtons();
        });
    });

    // Add item handler
    addItemBtn.addEventListener('click', function () {
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <input type="text" name="items[${rowIndex}][item_name]" class="form-control form-control-sm item-name-input" required placeholder="e.g. Paracetamol 500mg">
            </td>
            <td>
                <select name="items[${rowIndex}][medicine_id]" class="form-select form-select-sm select-medicine">
                    <option value="">— Select Medicine —</option>
                    @foreach($medicines as $med)
                        <option value="{{ $med->id }}">{{ $med->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][quantity]" class="form-control form-control-sm" required min="0.01" step="0.01" value="1.00">
            </td>
            <td>
                <input type="text" name="items[${rowIndex}][unit]" class="form-control form-control-sm" placeholder="e.g. box" value="pcs">
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number" name="items[${rowIndex}][estimated_unit_price]" class="form-control" min="0" step="0.01" placeholder="0.00">
                </div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        `;
        tableBody.appendChild(newRow);
        setupRowEvents(newRow);
        
        // Setup remove handler
        newRow.querySelector('.remove-item-btn').addEventListener('click', function () {
            newRow.remove();
            updateRemoveButtons();
        });

        rowIndex++;
        updateRemoveButtons();
    });

    // Remove buttons update initial
    updateRemoveButtons();
});
</script>
@endsection
